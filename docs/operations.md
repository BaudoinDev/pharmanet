# Exploitation et reprise — phase 6

## Configurer la sauvegarde

Les commandes `pharmanet:backup` et `pharmanet:backup-verify` fonctionnent avec
SQLite, MySQL et MariaDB. Elles ne déploient pas l’application et ne créent
aucune tâche système. Le dossier par défaut est `storage/app/backups`, ignoré
par Git. Un emplacement externe peut être choisi dans l’environnement :

```dotenv
PHARMANET_BACKUP_DIRECTORY=/srv/backups/pharmanet
PHARMANET_MYSQLDUMP=/usr/bin/mysqldump
```

Le chemin doit être absolu, hors de `public`, du stockage public et du dossier
des documents privés. Dans le projet, seul `storage/app/backups` est accepté.
Le disque `private_documents` doit être local, privé, sans diffusion publique,
avec un répertoire existant. Les liens symboliques sont refusés dans les lots
et dans les documents. Sous Unix, les nouveaux répertoires sont en `0700` et les
fichiers en `0600` ; un répertoire existant doit déjà exclure groupe et autres.
Sous Windows, restreindre les ACL du dossier au compte de service et aux
administrateurs ; PHP ne configure pas ces ACL automatiquement.

Pour MySQL/MariaDB, installer le client `mysqldump` ou `mariadb-dump` compatible
avec le serveur et autoriser le compte à lire tables, déclencheurs, routines et
événements du schéma. Le mot de passe est transmis par un fichier temporaire
privé, supprimé après l’export, jamais dans la ligne de commande. L’export
utilise une transaction ; arrêter les écritures et les changements de schéma
reste nécessaire, notamment pour les tables non transactionnelles.

Les lots contiennent des données personnelles et médicales en clair, comme la
base source. Ils ne contiennent ni `.env`, ni clé applicative, ni mots de passe
de connexion au serveur SQL. Chiffrer la copie destinée à un autre support avec l’outil de
l’hébergeur, limiter ses accès et tester son déchiffrement. Conserver les clés
de chiffrement et `APP_KEY` séparément dans le coffre prévu par l’exploitation.
Ne pas régénérer `APP_KEY` lors d’une reprise d’installation existante.

## Réaliser et vérifier un lot cohérent

1. Prévoir une fenêtre de maintenance ; suspendre les entrées externes,
   les workers et le déclencheur du planificateur, puis attendre la fin des
   traitements déjà lancés. Le mode maintenance HTTP ne stoppe pas à lui seul
   toutes les écritures. Un webhook rejeté devra être rejoué selon son fournisseur.
2. Exécuter `php artisan down --retry=60`, puis `php artisan pharmanet:backup`.
   En production, la commande refuse de partir sans mode maintenance actif.
   En local, elle accepte une copie à chaud avec un avertissement explicite.
3. Conserver le chemin et l’empreinte SHA-256 du manifeste dans un registre
   distinct du lot. Vérifier le lot, puis le copier vers le support chiffré :

   ```sh
   php artisan pharmanet:backup-verify /srv/backups/pharmanet/LOT --sha256=EMPREINTE
   ```

4. Exécuter `php artisan up`, puis réactiver workers, planificateur et entrées.
   Si la sauvegarde échoue, ne pas la traiter comme un point de reprise valide.
   Rétablir le service selon l’incident et conserver le dernier lot vérifié.

Chaque exécution crée un nouveau dossier `pharmanet-DATE-ALEATOIRE` ; aucun
ancien lot n’est écrasé ou supprimé. Un dossier `.partial-*` désigne une tentative
incomplète. La finalisation n’a lieu qu’après vérification de toutes les copies.
Une interruption brutale peut laisser un fichier client SQL dans ce dossier
privé : le traiter comme sensible lors du nettoyage manuel.

Le lot comprend `database.sqlite` ou `database.sql`, le dossier `documents` et
`manifest.json`. Le manifeste décrit taille et SHA-256 de chaque fichier. La
vérification refuse les fichiers manquants, modifiés, supplémentaires et les
chemins sortant du lot ; SQLite passe aussi les contrôles d’intégrité et de clés
étrangères en lecture seule. Pour SQL, le contrôle de hash ne prouve pas que le
dump est importable : effectuer l’essai de restauration ci-dessous.

Une empreinte stockée seulement dans le même lot détecte les erreurs
accidentelles ; l’option `--sha256` permet de la comparer au registre distinct.
Utiliser exclusivement des lots dont l’origine est maîtrisée. Un dump SQL
contient du code exécutable par le client de base de données.

Les références à des documents déjà perdus restent dans la base : leur absence
ne peut pas être corrigée par une nouvelle sauvegarde. `php artisan
pharmanet:check --json` conserve ce diagnostic. Restaurer ces documents depuis
une ancienne sauvegarde après vérification de leur correspondance aux dossiers.

## Tester une restauration sans toucher au service actif

Faire cet essai après la première sauvegarde, après une évolution du stockage
ou de la base, puis périodiquement selon les objectifs de reprise de l’équipe.
Noter la date, le commit, l’empreinte du lot, la durée et le résultat. Aucun délai
de conservation ou objectif de perte de données n’est imposé par le code.

1. Déchiffrer une copie du lot sur une machine ou instance isolée, sans accès
   aux paiements, aux courriels réels, aux webhooks entrants ni aux données actives.
   Exécuter `pharmanet:backup-verify` avec l’empreinte du registre.
2. Pour SQLite, copier `database.sqlite` vers un **nouveau fichier** dans cette
   instance, sans remplacer celui utilisé par le service actif. Contrôler
   `PRAGMA integrity_check` et `PRAGMA foreign_key_check` sur cette copie.
3. Pour MySQL/MariaDB, créer une **nouvelle base vide sur le serveur isolé** et
   importer `database.sql` avec son client SQL. Utiliser les identifiants de
   l’instance isolée ; ne jamais donner à cette recette les accès de production.
   Exemple, où `/reprise/client.cnf` ne contient que les accès du serveur isolé :

   ```sh
   mysql --defaults-extra-file=/reprise/client.cnf --database=pharmanet_restore < /reprise/LOT/database.sql
   ```

4. Copier `documents/` vers un nouveau dossier privé. Pointer une **copie de
   l’application** au même commit vers la base et le stockage restaurés. Adapter
   `filesystems.disks.private_documents.root` dans cette copie isolée ; ne pas
   exposer les documents sous `public`. Utiliser un courrier de test, KKiaPay
   sandbox ou désactivé et garder le planificateur arrêté pendant l’examen.
5. Comparer tables, effectifs et contenu des données importantes au point de
   sauvegarde. Vérifier les comptes, les statuts de réservation, les stocks,
   les paiements acquis et les droits de téléchargement des documents présents.
   Exécuter `pharmanet:check --json` dans cette copie. Les manques déjà présents
   au point de sauvegarde doivent rester distingués des erreurs de restauration.
6. Supprimer uniquement l’instance de recette après archivage du résultat,
   selon la politique de conservation. Une reprise réelle en production exige
   une procédure d’incident et une vérification des paiements intervenus depuis
   la sauvegarde ; aucun script du dépôt ne remplace automatiquement la base active.

La suite de tests restaure une copie SQLite et, dans le job MySQL, importe un
dump dans une base de test nouvellement créée. La protection des tests refuse
les bases habituelles. Sous Windows, définir `PHARMANET_MYSQLDUMP` et
`PHARMANET_MYSQL` si ces exécutables ne sont pas dans `PATH`.

## Déployer une version et surveiller son état

Préparer une nouvelle release au commit validé par la CI. Installer les versions
verrouillées avec `composer install --no-dev --prefer-dist --no-interaction`,
puis `npm ci` et `npm run build`. Le serveur web doit servir uniquement `public`.
Ne pas transporter `public/hot` ni une configuration Laravel mise en cache
sur une autre machine. Ne jamais lancer `migrate:fresh` en déploiement.

Configurer les secrets hors Git : environnement `production`, debug désactivé,
URL HTTPS, cookies sécurisés, stockage privé, courrier réel et les quatre clés
KKiaPay. Avant une mise en service réelle, effectuer la recette de paiement en
sandbox ; basculer vers les clés réelles seulement après validation. Vérifier
les paramètres TLS du client SQL et les restrictions réseau de l’hébergeur.

Pendant la fenêtre de maintenance, arrêter les traitements, prendre un lot
vérifié, puis lancer `php artisan migrate --force`. Mettre en cache la
configuration avec `php artisan config:cache` et les vues avec `php artisan
view:cache` dans l’environnement de destination. Basculer le serveur sur cette
release, redémarrer les workers et réactiver le planificateur chaque minute.
Réouvrir le service après contrôle des pages et des parcours critiques.

Utiliser `/up` pour la disponibilité HTTP et `php artisan pharmanet:check
--production --json` pour le diagnostic détaillé. Un code retour non nul demande
une intervention ; le point `/up` seul ne valide ni paiement, ni documents,
ni courriels. Superviser aussi les erreurs du serveur web, les journaux Laravel,
l’espace disque, les sauvegardes et les files d’attente utilisées. Le signal du
planificateur doit dater de moins de trois minutes ; les messages de diagnostic
ne contiennent pas de secrets ni d’identifiants de documents.

En cas d’échec, garder le service en maintenance le temps d’établir le point
de reprise. Revenir au code précédent uniquement si le schéma reste compatible.
Ne pas lancer un rollback de migration ou une restauration de base aveugle :
des réservations et paiements peuvent avoir été acquis après la sauvegarde.
Conserver la release précédente et le lot jusqu’à validation de la nouvelle.
