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
les restrictions adaptées à son usage. KKiaPay utilise `KKIAPAY_PUBLIC_KEY`,
`KKIAPAY_PRIVATE_KEY` et `KKIAPAY_SANDBOX` ; ne pas effectuer de paiements réels
avant les corrections et validations de sécurité prévues en phase 2.

Les anciennes URL `/client/commandes` et `/pharmacie/commandes` redirigent vers
les réservations. Les tableaux de bord affichent les statuts actuels, `total`
et les montants en FCFA. La refonte mobile et l’achèvement du traitement des
ordonnances restent prévus dans les phases suivantes.
