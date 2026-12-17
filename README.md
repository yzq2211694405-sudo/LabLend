# LabLend

CCS3402 group project for lab reservations, equipment loans and maintenance. Each booking covers one lab. Each loan can contain multiple registered devices, with separate checkout and return records.

## Current scope

The Laravel 13 project includes eight business models, migrations, factories, a local demo seeder and database tests. The web route still displays the Laravel welcome page. Controllers, authorization and booking conflict checks remain open.

See the [schema](database/LabLend.dbml) and [direct write checks](database-evidence/probes.txt). In the latter, ACCEPTED identifies an invalid write that still needs a safeguard.

## Local setup

Install PHP 8.3 or compatible with PDO MySQL and SQLite, Composer and MySQL 8.4. Start with an empty local database and a dedicated user.

1. Run `composer install`.
2. Copy `.env.example` to `.env` on a new checkout. Set the MySQL host, port, database, username and password. The example uses port 3307. Change this to 3306 if needed.
3. Run `php artisan key:generate` and `php artisan migrate`.
4. Optionally run `php artisan db:seed` locally. The seeder generates private passwords in `storage/app/private/demo-accounts.txt`. Keep this file and the environment file private.
5. Run `php artisan serve` and visit http://127.0.0.1:8000.

## Tests

Use `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test` in a POSIX shell with no cached database configuration. The suite uses RefreshDatabase. Always use an isolated test database.

The separate MySQL evidence runner requires the original local MySQL setup. See `database-evidence/run.py` for prerequisites.

## Contributing

Work on a feature branch and open a pull request against main. Commit your own changes using your GitHub account. Share database changes through migrations.
