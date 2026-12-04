# PharmaNet

Application Laravel 12 / PHP 8.2+, avec des interfaces Blade et Bootstrap,
une recherche de médicaments et des réservations auprès des pharmacies.

## Installation locale

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Configurer la connexion dans `.env`. SQLite est proposé par défaut ; créer le
fichier `database/database.sqlite` s’il n’existe pas. MySQL reste utilisable via
`DB_CONNECTION=mysql` et ses paramètres habituels. Puis lancer :

```sh
php artisan migrate
npm ci
npm run build
php artisan serve
```

Les migrations de la phase 1 utilisent le Schema Builder Laravel pour SQLite
et MySQL. Sur une installation existante, sauvegarder la base avant une montée
de version ; ne pas utiliser `migrate:fresh`, qui supprime les données.
Pour le développement frontend, lancer `npm run dev` dans un second terminal.
Sous PowerShell, utiliser `npm.cmd` si la politique locale bloque `npm.ps1`.

## Tests

```sh
php artisan test
npm run build
```

PHPUnit force une base SQLite en mémoire, sans utiliser les données locales.
Les appels HTTP externes doivent être simulés dans les tests. La compilation
Vite est vérifiée séparément des tests PHP. La suite couvre notamment
l’installation et le rollback, la reprise des anciennes commandes, les
inscriptions client/pharmacie, le profil et les tableaux de bord.

## Intégrations et état de la phase 1

Sans clé Google Maps, l’inscription et le profil restent accessibles : le
géocodage est facultatif. Configurer `GOOGLE_MAPS_API_KEY` pour l’activer, avec
les restrictions adaptées à son usage. La configuration KKiaPay et les
validations nécessaires avant activation sont décrites dans la section phase 2.

Les anciennes URL `/client/commandes` et `/pharmacie/commandes` redirigent vers
les réservations. Les tableaux de bord affichent les statuts actuels, `total`
et les montants en FCFA. La navigation mobile et la recherche sont décrites dans la phase 4 ; le
traitement des ordonnances est décrit dans la phase 3.


## Sécurité de la phase 2

Exécuter `php artisan migrate` pour ajouter les états de compte, les références
de paiement et le registre des transactions vérifiées. La migration refuse les
transactions déjà payées réutilisées : les réconcilier avant de poursuivre.

Configurer les quatre clés KKiaPay de `.env.example`, dont `KKIAPAY_SECRET_KEY`
pour la vérification serveur et `KKIAPAY_WEBHOOK_SECRET` pour le secret hash du
webhook. Le callback navigateur et le webhook utilisent la même vérification
serveur, avec montant strict en XOF, référence propre à la réservation et
unicité de transaction. Le mode sandbox s’applique aussi au serveur.

Les nouveaux justificatifs et ordonnances sont stockés sur le disque
`private_documents`. Pour les fichiers existants, lancer d’abord
`php artisan documents:privatize` (inventaire), puis
`php artisan documents:privatize --apply`. La copie privée est vérifiée par
empreinte SHA-256 avant suppression de la copie publique. Les anciens liens
publics ne sont plus utilisés ; le téléchargement impose une autorisation.
La commande est relançable ; une copie différente ou un fichier manquant est
signalé sans écrasement. Sauvegarder les fichiers avant toute opération.

Une suspension utilisateur ferme sa session au prochain accès et empêche une
nouvelle connexion. Une pharmacie non acceptée ne peut pas muter son catalogue
ni ses réservations. L’administrateur peut changer un état de compte via
`PATCH /admin/utilisateurs/{user}/statut` avec `status=actif|suspendu`.
Les catégories historiques sans créateur restent administrées par les admins.

Les contrôles automatisés ne remplacent pas un paiement de recette sur le
compte sandbox réel. Un paiement reçu après expiration doit être rapproché
manuellement ; aucun remboursement automatique n’est déclenché.


## Réservations et ordonnances — phase 3

La création réserve immédiatement les unités disponibles dans une transaction,
avec verrouillage des lignes de stock. Le serveur contrôle chaque médicament,
sa pharmacie, sa quantité et son prix entier en FCFA ; les lignes absentes,
dupliquées ou sans stock sont rejetées ensemble. Une ordonnance est obligatoire
à la réservation si le médicament la nécessite. Le panier reste conservé si la
création échoue ; sa clé de demande empêche une double réservation lors d’un
nouvel envoi identique après une interruption réseau.

L’annulation et l’expiration libèrent une seule fois les unités effectivement
réservées. Les réservations historiques ne sont pas supposées avoir décrémenté
le stock : leur confirmation, préparation, paiement ou retrait le réserve sous
verrou, et leur expiration ne crée pas d’unités. La migration ne peut pas
reconstituer les écarts de stock causés auparavant : rapprocher ces quantités
avec l’inventaire physique. Le stock modifiable dans le catalogue représente
les unités **disponibles**, hors réservations actives ; un médicament encore
réservé ne peut pas être détaché du catalogue.

La pharmacie examine les documents dans « Ordonnances », puis valide avec le
médecin, la date et la durée de validité vérifiés, ou refuse avec un motif.
Le client consulte la décision et peut retransmettre un document refusé pour
une réservation encore en attente ou confirmée. Une ordonnance approuvée,
non expirée et dont le fichier privé est présent est requise avant la mise à
disposition, l’ouverture du paiement et le retrait des médicaments concernés.
La décision et le retrait sont attribués au compte web authentifié, sans
sélectionner arbitrairement un membre du personnel.

Le retrait exige le code présenté par le client. Une transaction crée une seule
vente par réservation, même si la demande est répétée ; le stock n’est pas
déduit une seconde fois. Un paiement déjà acquis impose le mode `KKIAPAY` et
ne demande pas un nouvel encaissement. Une réservation impayée dépassant sa
date limite ne peut plus être préparée, payée ou retirée. Une réservation déjà
payée conserve son stock après cette date et reste retirable avec ses autres
contrôles ; les paiements acquis arrivés tardivement restent à rapprocher.

Exécuter `php artisan migrate` après sauvegarde de la base. La migration refuse
les ventes ou ordonnances multiples pour une même réservation : les rapprocher
avant de poursuivre. Le rollback est refusé si des ventes attribuées uniquement
au compte web existent, afin de conserver cette attribution. Le mode de paiement
reste une chaîne compatible avec les valeurs historiques et `KKIAPAY`.

L’expiration est planifiée chaque minute, sans chevauchement. En développement,
lancer `php artisan schedule:work` ; sur le serveur, configurer une exécution de
`php artisan schedule:run` chaque minute. Déclarer le planning dans le code ne
démarre pas ce processus. `php artisan reservations:expire` peut aussi être
exécuté manuellement ; il ignore les réservations payées.


## Interfaces et recherche — phase 4

Les espaces client, pharmacie et administration disposent d’un menu mobile
commun avec fermeture par bouton, clic extérieur ou Échap. Le focus clavier
reste dans le tiroir ouvert et revient à son bouton à la fermeture. La
navigation reste visible en version bureau et une navigation sans JavaScript
est prévue. Les tableaux gardent leurs colonnes dans une zone défilante au
clavier ; le contenu de la page ne doit pas déborder horizontalement.

Le bundle `pharmanet` regroupe les adaptations responsive, le focus visible,
les actions tactiles, le contraste des boutons principaux et la réduction des
animations. Il est séparé du bundle Tailwind existant pour les pages Bootstrap.
Exécuter `npm run build` au déploiement pour générer ces entrées Vite.

La recherche publique démarre sans demander la localisation. « Autour de moi »
l’active à la demande et signale un refus sans empêcher la recherche. Les
requêtes précédentes sont annulées et leurs réponses devenues obsolètes sont
ignorées. Une erreur réseau affiche une possibilité de réessayer, distincte
d’une recherche sans résultat. Les textes dynamiques restent échappés et le
panier est conservé en cas d’échec.

Le serveur valide les termes, traite `%` et `_` comme des caractères littéraux,
ne publie que les pharmacies acceptées dont le compte est actif, et borne la
réponse à 40 disponibilités. Un indicateur invite à affiner si cette limite est
atteinte. Le classement initial privilégie le stock disponible puis le prix ;
la distance ne trie que les résultats affichés, si le visiteur l’a activée.

Les filtres de réservation portent sur tout l’historique côté serveur. Le statut
et le texte recherché restent présents en passant à la page suivante ; les
réservations annulées et expirées sont aussi accessibles par filtre.


## Performance et contrôles de livraison — phase 5

Les listes d’administration et de catégories sont paginées à 20 éléments, avec
un ordre stable, des filtres côté serveur et des totaux portant sur l’ensemble
des données. Le tableau de bord affiche les huit demandes les plus récentes,
sans limiter le compteur global. Les compteurs des catégories et les contrôles
d’affichage sont chargés en lot ; les mutations gardent leurs vérifications
d’autorisation à jour. Les réservations disposent d’index composés adaptés aux
listes par client ou pharmacie, avec ou sans filtre de statut.

Les fichiers de verrouillage Composer et npm comprennent les correctifs
compatibles avec Laravel 12, PHP 8.2 et les plages de versions déclarées.
Après récupération du code, installer les versions verrouillées :

```sh
composer install
npm ci
npm run build
php artisan migrate
```

Sauvegarder la base et les documents avant la migration ; celle de la phase 5
ajoute uniquement des index. Conserver les clés de paiement et autres secrets
dans l’environnement du serveur. Le dépôt ne crée pas de compte de production.

### Tests et intégration continue

`phpunit.xml` conserve SQLite en mémoire. La configuration opt-in
`phpunit.mysql.xml` teste MySQL sur une base dédiée nommée `pharmanet_test` ou
`pharmanet_test_` suivi de chiffres hexadécimaux. Définir `DB_HOST`, `DB_PORT`,
`DB_USERNAME`, `DB_PASSWORD` et `DB_DATABASE` pour cette base temporaire, puis :

```sh
php vendor/phpunit/phpunit/phpunit --configuration phpunit.xml
php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml
composer audit --locked
npm audit --audit-level=high
```

La suite efface et reconstruit la base de test. Une protection contrôle la
connexion réellement chargée avant toute migration de test : environnement
`testing`, SQLite en mémoire ou MySQL de test explicitement autorisé, sans URL
de connexion alternative. Une configuration de production mise en cache est
refusée. Ne jamais utiliser la base de développement ou de production comme
base de test.

Le workflow `.github/workflows/ci.yml` vérifie PHP 8.2 et 8.3 sur SQLite,
PHP 8.2 sur MySQL 8, les audits de dépendances et le build sous Node 24. Les
actions sont verrouillées sur leurs commits publiés. Les rapports JUnit sont
conservés comme artefacts GitHub Actions. La CI valide le code ; elle ne déploie
pas l’application et n’utilise aucun secret de production.

### Diagnostic en lecture seule

```sh
php artisan pharmanet:check
php artisan pharmanet:check --production --json
```

Le rapport contrôle la connexion, les migrations en attente, les références de
documents absents et les fichiers encore publics, la configuration du disque
privé, les clés applicatives et de paiement, le build et un signal récent du
planificateur. Le mode production exige notamment HTTPS, les cookies sécurisés,
le debug désactivé, le paiement hors sandbox et un transport de courrier réel.
Il retourne un code non nul si un contrôle obligatoire échoue. Aucune valeur
de clé, aucun identifiant de document et aucun mot de passe n’est affiché ;
aucun paiement, déplacement de fichier ou migration n’est exécuté.

Le planificateur écrit un signal dans le cache chaque minute. Le diagnostic
exige un signal de moins de trois minutes et un cache persistant ; ce signal
atteste d’un passage du planificateur, pas du succès de chaque réservation.
En production, configurer l’exécution de `php artisan schedule:run` chaque
minute et surveiller les journaux. Le dépôt ne crée pas de tâche système.

Les anciens documents manquants doivent être restaurés depuis une sauvegarde.
Un rapport valide ne remplace pas une recette de paiement sandbox, une
vérification de délivrabilité des courriels ni un essai de restauration.

## Sauvegarde et exploitation — phase 6

`php artisan pharmanet:backup` crée un nouveau lot privé avec la base SQLite
ou MySQL/MariaDB, les documents privés présents et un manifeste SHA-256. Le
dossier par défaut est `storage/app/backups`, ignoré par Git. Les chemins
publics, les liens et les destinations imbriquées dans les documents sont
refusés. En production, la maintenance doit être activée et les autres écritures
arrêtées. La commande ne modifie pas la base source et ne supprime aucun ancien lot.

```sh
php artisan pharmanet:backup
php artisan pharmanet:backup-verify /chemin/absolu/LOT --sha256=EMPREINTE_CONSERVEE
```

Le contrôle relit les empreintes, refuse les fichiers absents ou supplémentaires
et examine l’intégrité SQLite. Les essais automatisés restaurent SQLite et un
dump MySQL dans des bases isolées. Les lots restent des données sensibles en
clair : prévoir une copie chiffrée hors du serveur, garder `APP_KEY` séparément
et conserver l’empreinte du manifeste dans un registre distinct.

La [procédure d’exploitation](docs/operations.md) décrit les permissions, les
clients SQL, la sauvegarde cohérente, l’essai de restauration, le déploiement,
la surveillance et les précautions de retour arrière. Aucune tâche système,
purge automatique ou mise en production n’est déclenchée. Les documents déjà
absents doivent toujours être restaurés depuis une copie antérieure.

## Notifications et historique — phase 7

Après sauvegarde, exécuter `php artisan migrate` pour ajouter les deux tables
du suivi. Les réservations existantes restent intactes ; aucun ancien événement
ni aucune date de changement ne sont inventés.

Les espaces client et pharmacie disposent d’une rubrique **Notifications**, avec
compteur de non-lues, filtres Toutes / Non lues et pagination à 20 éléments.
Ouvrir une notification marque uniquement celle-ci comme lue puis dirige vers
la réservation autorisée. « Tout marquer comme lu » ne concerne que le compte
connecté. Les opérations de lecture explicites utilisent POST et la protection
CSRF ; consulter la liste ne marque rien automatiquement.

L’historique de chaque réservation affiche les créations, confirmations,
préparations, annulations, expirations, retraits, décisions et retransmissions
d’ordonnances, ainsi que les paiements confirmés. Il est paginé, du changement
le plus récent au plus ancien, et indique le fuseau horaire de l’application.
Il se déplie en bas de la fiche pour garder les actions et le code de retrait
facilement accessibles.
L’événement et les notifications sont écrits dans la même transaction que le
changement métier : une erreur annule aussi le suivi, et les reprises reconnues
par le workflow ne créent pas de doublons.

Le destinataire est l’autre participant actif et autorisé ; l’auteur de
l’action n’est pas notifié de sa propre intervention. Les événements système
ou de paiement peuvent notifier les deux participants. Les comptes suspendus,
les réservations supprimées et les pharmacies qui ont changé de propriétaire
ne permettent pas de contourner les autorisations via les notifications.

Le journal conserve le type de changement, le statut, la date et l’attribution
au compte ou au système, sans recopier médicaments, commentaires, motifs
médicaux, chemins de documents ni codes de retrait. Cette phase fournit des
notifications **dans l’application**, visibles au prochain chargement : aucun
courriel, SMS ou service de diffusion externe n’est activé. Aucun worker ni
planificateur supplémentaire n’est requis pour les notifications.

## Identité visuelle et parcours public

L’accueil et la page `/medicaments` partagent une charte pharmacie vert profond,
menthe et ivoire, une illustration SVG locale et les mêmes composants de
recherche et de panier. L’API JSON `/recherche` conserve son contrat. La page
de recherche accepte `q` dans l’URL, affiche les disponibilités et permet de
filtrer les résultats reçus par stock et garde, ou de les trier par prix et,
après localisation volontaire, par distance. La limite serveur de 40 résultats
reste signalée pour inviter à préciser le nom.

Les espaces client, pharmacie et administration, ainsi que les formulaires de
compte, utilisent la même palette, les mêmes composants de marque et des
styles communs pour les cartes, tableaux, champs et actions. Les règles
responsive et les protections clavier existantes restent dans
`pharmanet-base.css`, puis le thème est chargé depuis `pharmanet-theme.css`.

Les animations d’entrée se jouent une seule fois au défilement. Les interactions
de menu, panier et FAQ disposent de transitions ; le chargement d’une recherche
affiche des cartes temporaires. `prefers-reduced-motion` supprime ces mouvements,
y compris lors d’un changement de préférence pendant la visite. Les contenus
restent visibles sans l’animation et aucun service d’animation externe n’est requis.
