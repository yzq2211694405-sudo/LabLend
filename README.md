# LabLend

CCS3402 group project for lab reservations, equipment loans and maintenance. Each booking covers one lab. Each loan can contain multiple registered devices, with separate checkout and return records.

## Current scope

The Laravel 13 project includes eight business models, migrations, factories, a local demo seeder and database tests. The web route still displays the Laravel welcome page. The maintenance controller enforces active administrator access. Login screens, booking conflict checks and the remaining application screens and controllers are pending.

See the [schema](database/LabLend.dbml) and [direct write checks](database-evidence/probes.txt). In the latter, ACCEPTED identifies an invalid write that still needs a safeguard.

## Team resources

- [Workflow and responsibilities](database/Workflow.md) describes the complete target flow, including features still to be integrated.
- [Eight-table ERD](database/LabLend_8Tables_ERD.pdf) and [data dictionary](database/LabLend_8Tables_Dictionary.pdf)
- [Maintenance regression results](database-evidence/maintenance-review/results.xml) cover 24 MySQL tests. The [SQLite suite](database-evidence/maintenance-review/sqlite.txt) includes two additional framework tests.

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


## Returns and repairs

Students hand the device back and explain any problem in person. Only active lab administrators may use the session-authenticated POST endpoints below. Use a CSRF token and request JSON. Members receive HTTP 403 even if they submit an administrator ID.

| Endpoint | Input and effect |
|---|---|
| /admin/items/{item}/return | Loan item ID, condition_on_return and boolean suspected_fault. Records the physical return and places suspected damage on hold. |
| /admin/equipment/{equipment}/clear-hold | Release an inspection hold after finding no fault. An outstanding ticket prevents release. |
| /admin/equipment/{equipment}/repairs | Supply description after inspection. The server records the signed-in admin and opens one ticket. A checked-out device must be returned first. |
| /admin/repairs/{repair}/start | Move an open ticket to in_progress. |
| /admin/repairs/{repair}/inspect | Supply boolean accepted and resolution_notes. Failure keeps the ticket in progress. Acceptance records the inspecting admin and time. |

A device on hold has status maintenance. Loan selection, approval and pickup must only use active, non-deleted devices available for the entire period. A repaired device can still have a scheduling conflict. Returning one item leaves other items on the loan unchanged.
