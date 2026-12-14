# Database files

`init.sql` creates the initial schema and fictional records when MySQL starts with a **new** data volume. It does not run again on an existing volume.

`migrations/` holds ordered changes for existing installations. The web container runs `scripts/migrate.php` before Apache starts. That command applies files in filename order and records each completed filename in `schema_migrations`.

For a schema change, add a new `.sql` file whose name sorts after existing migrations. Keep a migration that has already been applied unchanged; a Git pull does not rerun it. Verify the change on a disposable stack and check `scripts/doctor.php` after startup. MySQL DDL can commit outside a surrounding transaction, so inspect a failed migration before retrying it.

The database volume contains accounts and activity; the separate `identity_keys` volume contains the registration fingerprint key. Preserve those volumes together when moving or restoring an installation. `docker compose down` keeps them; `docker compose down -v` deletes them.
