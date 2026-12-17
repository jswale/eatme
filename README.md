# eatme

Recipe website, Symfony 7.4.

## Requirements

PHP 8.4 or later (extensions: fileinfo, intl, mbstring, pdo_mysql), Composer 2, MySQL or MariaDB.

## Installation

    composer install
    # .env.local: APP_SECRET and DATABASE_URL (see .env)
    php bin/console doctrine:schema:create
    php bin/console app:load-categories
    php bin/console app:create-admin
    php -S localhost:8000 -t public

## Tests

    php vendor/bin/phpunit

They use a SQLite database (extension pdo_sqlite).

## Moving from the former Silex site

The existing data is used as is. Back it up first: passwords are rehashed at each login, after which the former site no longer accepts them.

1. In `.env.local` set `APP_ENV=prod`, a random `APP_SECRET`, `DATABASE_URL` (with the right `serverVersion`) and `DATABASE_TABLE_PREFIX` (`eatme_`).
2. `php bin/console doctrine:migrations:migrate` creates `eatme_favorite` and adds `eatme_recipie.duration`. Existing data is not touched.
3. Copy `web/upload/` to `public/upload/`.
4. `composer install --no-dev --optimize-autoloader`, then `php bin/console asset-map:compile`.
5. Point the web server at `public/`. Where only the project folder can be served (OVH shared hosting), the `.htaccess` at its root sends every request there.

## Deployment

Every push to `master` sends the changed files by SFTP, then asks the site to run the pending migrations (`.github/workflows/deploy.yml`). It needs the repository secrets `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`, `FTP_DIR` and `APP_SECRET` (the value of the server's `.env.local`).

To change the database: change the entities, run `php bin/console doctrine:migrations:diff` against a copy of the production database, read the SQL, then commit the new file. Back the database up before a migration that removes something.
