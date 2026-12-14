# Operator commands

Run these from the repository root. PHP commands run inside the `web` container, for example `docker compose exec -T web php scripts/doctor.php`. On Ubuntu, use `sudo docker compose -f compose.vm.yaml` in place of `docker compose`.

## Daily Windows check

Open Docker Desktop, then run:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\check-windows.ps1 -Start
```

This starts existing images and checks dependencies, migrations, writable volumes, the public home page, and management sign-in. Omit `-Start` to check a running stack. Use `-Rebuild` for a first build or after changing the image or Composer dependencies. The check does not create accounts or erase the database.

## Command reference

| Command | Effect |
| --- | --- |
| `doctor.php` | Read-only application and database checks; add `--require-smtp` when remote users need email codes. |
| `migrate.php` | Applies pending SQL migrations. The web container runs it at startup. |
| `create-user.php` | Creates one customer or employee login and prints its one-time password. |
| `reset-password.php` | Changes one login password and invalidates its current sessions. |
| `read-otp.php` | Reads a current code from the **local outbox** only; it does not read sent email. |
| `test-email.php` | Sends a labeled SMTP delivery-check message to the specified real inbox. |
| `import-practice-users.php --validate` | Checks the private CSV without applying it. Omit `--validate` to import and update records. |
| `export-user-directory.php` | Writes customer and employee details as CSV to standard output; redirect only to a private file. |
| `seed-practice-users.php` | Older seed command. Use the private CSV importer when that dataset is present. |
| `seed-vapt-users.php` | Compatibility wrapper for the private CSV importer. |
| `build-preview.ps1` | Regenerates static `design/` previews from views. These previews are not the live site. |
| `build-assessment-scope-docx.py`, `build-vapt-report-docx.py` | Regenerate Word documents from Markdown; require Python and `python-docx`. |

The [Windows setup](../docs/docker-on-windows.md), [email guide](../docs/otp-email/README.md), and [fictional user guide](../docs/practice-users.md) provide the required arguments and order for each operation. Keep generated passwords and exports out of Git.
