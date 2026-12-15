# SerendibBank project handoff for Claude Code

Read this file, `README.md`, `docs/file-by-file-guide.md`, `docs/architecture.md`, and `CONTRIBUTING.md` before making changes. The file guide explains every tracked file. Check `git status --short` and the current branch before editing. Do not assume that the Ubuntu VM already has the latest GitHub commit.

## Project purpose and presentation

SerendibBank is a CyberRoot PHP/MySQL banking website built with fictional people, accounts, and transactions for authorized web and API security assessment. The live customer-facing UI should look and read like a professional banking site. Assessment and exercise descriptions belong in `docs/` and `validation/`, not in customer-facing page copy. The repository's `docs/assessment-scope.md` defines assessment boundaries; `docs/security-testing-guide.md` is the inventory of existing intentional weaknesses. A documented scenario is not automatically a confirmed VAPT finding on a particular deployment.

Use fictional records for development and testing. Never place real credentials, OTPs, session cookies, raw assessment captures, or real identity details in code, logs, Git commits, or chat output. A previous chat contained credentials; do not reuse or repeat them. `.env`, `private/`, `reports/private/`, runtime OTP files, and uploads are ignored and must stay outside Git.

## Stack and architecture

- PHP 8.3 with Apache, MySQL 8.4, PDO, and PHPMailer; Composer dependencies are locked in `composer.lock`.
- `public/` is Apache's document root. `public/.htaccess` sends application paths to `public/index.php`.
- `public/index.php` is the front controller and route map. It selects customer/public or management routes by `MANAGEMENT_HOST`.
- `app/Controllers/` handles requests; `app/Models/` holds database queries; `app/Core/` holds auth, mail, OTP, identity, routing, and rendering; `app/Views/` holds PHP/HTML pages.
- `public/assets/` holds CSS, JavaScript, logos, icons, and images. `design/` contains offline static previews and is not the live site.
- `database/init.sql` creates a fresh database and fictional seed data. New changes to an existing database require a new ordered SQL file in `database/migrations/`; `scripts/migrate.php` runs at web startup.
- The management workspace is the same application on a separate configured hostname, not a separate repository.

## Current user journeys

- Public pages: home, personal banking, cards, offers, digital banking, branches/ATMs, product documents, savings calculator, support/contact, and a site assistant.
- Customer: registration with identity/address details, immediate email code, sign-in and resend, account dashboard, statement and activity, transfers, account/card applications, settings, signed-in devices, and support requests with uploads.
- Operations: staff, admin, and super admin sign-in on the management hostname, with customer, account, transaction, ledger, case, team, and audit workflows.
- `MAIL_TRANSPORT=outbox` stores codes in a local Docker volume. `MAIL_TRANSPORT=smtp` sends to the account's registered email. Windows and Ubuntu each have their own ignored `.env` and database volumes. Do not print SMTP passwords or database passwords.

## Development and deployment workflow

1. The primary working copy is on Windows. `compose.yaml` mounts application source for local editing. The site commonly uses port 8082 on this laptop because Burp may use 8080; read `APP_PORT` from `.env` rather than assuming a port.
2. Run `scripts/check-windows.ps1` to check a running local stack. Use its `-Start` or `-Rebuild` switches only when needed. Read `docs/docker-on-windows.md` for details.
3. Review exact diffs, run relevant syntax/health checks, and use `git diff --check`. GitHub Actions in `.github/workflows/ci.yml` runs the full disposable Compose suite with `MAIL_TRANSPORT=outbox` after a push.
4. Do not run the Python workflow tests against a shared VM or the Windows stack configured for real SMTP. They create and remove test records and expect the local outbox.
5. The Ubuntu VM uses `compose.vm.yaml`; code is baked into the image. Updating it requires `git pull` and `sudo docker compose -f compose.vm.yaml up -d --build`. The VM's private `.env` is not changed by Git. Its web port is bound to localhost for a proxy/tunnel. Temporary Cloudflare URLs may change; do not hardcode one.
6. The user has generally wanted reviewed Windows changes pushed to the existing GitHub repository, then updated on Ubuntu separately. Do not overwrite local changes or alter the VM database volume during routine updates. The old repository is separate and should not be modified.

## Project references

| Question | Read |
| --- | --- |
| Every folder and tracked file | `docs/file-by-file-guide.md` |
| Architecture and route flow | `docs/architecture.md`, `public/index.php` |
| How to contribute | `CONTRIBUTING.md` |
| Windows development | `docs/docker-on-windows.md` |
| Ubuntu deployment | `docs/setup/README.md`, `docs/ubuntu-vm-deployment.md` |
| Email code setup | `docs/otp-email/README.md` |
| Existing intentional scenarios | `docs/security-testing-guide.md` |
| Approved assessment boundaries | `docs/assessment-scope.md` |
| Report preparation | `docs/reporting/README.md` |
| Test coverage | `tests/README.md`, `.github/workflows/ci.yml` |

When a request concerns a feature, trace its route in `public/index.php` through the controller, model/core service, view, browser asset, and relevant test. Explain what changed, why, how it was checked, and whether the Ubuntu VM was actually updated. Do not claim a finding is confirmed solely because it is listed in the security guide.
