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
et les montants en FCFA. La refonte mobile et l’achèvement du traitement des
ordonnances restent prévus dans les phases suivantes.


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
