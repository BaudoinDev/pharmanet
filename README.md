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
