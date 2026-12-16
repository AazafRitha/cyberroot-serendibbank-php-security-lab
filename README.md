# SerendibBank

![SerendibBank logo](public/assets/logo.svg)

SerendibBank is a PHP and MySQL website with public product pages, product information documents, a savings calculator, branch map, general enquiry form, and an online banking portal. It includes customer registration, sign in, verification, account activity, transfers, account and card applications, customer account settings, signed-in device management, support requests with attachments, a digital assistant, and a separate operations workspace for staff, administrators, and super administrators. The layout works across desktop and mobile screens.

This repository is for authorized security learning. See the [security testing guide](docs/security-testing-guide.md) for the finding inventory and validation steps. The site itself presents normal banking journeys.

## New here? Quick start

Brand new to this project? Follow these steps in order to get your own working copy running.

**1. Install what you need**

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) — runs the whole stack (web, database, mail) in containers, so you don't install PHP or MySQL yourself
- [Git](https://git-scm.com/downloads) — to clone and update the repository
- A code editor such as [VS Code](https://code.visualstudio.com/) (optional, but recommended)

**2. Get the code**

```powershell
git clone https://github.com/AazafRitha/cyberroot-serendibbank-php-security-lab.git
cd cyberroot-serendibbank-php-security-lab
```

**3. Create your local settings file**

```powershell
Copy-Item .env.example .env
```
(On macOS or Linux, use `cp .env.example .env` instead.) Never commit the `.env` file — it's already excluded by `.gitignore`.

**4. Start the stack**

```powershell
docker compose up --build -d
docker compose ps
```

The first build downloads images and installs dependencies, so it can take a few minutes. Wait until every service in `docker compose ps` shows `running` (and `healthy` for the database).

**5. Open the site**

Visit the port set as `APP_PORT` in your `.env` file — by default <http://127.0.0.1:8080>. If that port is already busy on your machine (for example because another tool is using it), edit `APP_PORT` in `.env` and run `docker compose up -d` again.

**6. Try the basics**

- Register a new customer at `/register` with any fictional name, email, and address — this is a practice environment, never use real identity details.
- Registration immediately emails (or locally stores) a verification code. If `.env` still has the default `MAIL_TRANSPORT=outbox`, read the code instead of waiting for an email:
  ```powershell
  docker compose exec web php scripts/read-otp.php 'the-email-you-registered-with@example.test'
  ```
- Enter the code at `/verify`, then explore the dashboard, transfers, settings, and support pages as that customer.
- The staff/admin side runs on a separate address, `http://manage.localhost:<APP_PORT>` (for example `http://manage.localhost:8080`). You'll need to create a staff or admin account first — see "Run locally" below for the exact command.

**7. Stop when you're done**

```powershell
docker compose down
```
This stops the containers but keeps your database data for next time. Add `-v` only if you want a completely fresh start (`docker compose down -v` deletes local database data and the identity fingerprint key).

**8. Where to go next**

| Want to… | Read |
| --- | --- |
| Set up or troubleshoot Docker on Windows in more depth | [Windows Docker guide](docs/docker-on-windows.md) |
| Create more test users (customers, staff, admin) and understand OTP delivery | "Run locally" section below |
| Understand how the application is organized before changing code | [Architecture notes](docs/architecture.md) and [full file-by-file guide](docs/file-by-file-guide.md) |
| Run the automated checks | [`tests/README.md`](tests/README.md) |
| Learn the project's security-testing scope and intentional findings | [Security testing guide](docs/security-testing-guide.md) and [assessment scope](docs/assessment-scope.md) |
| Document a finding you've tested | [VAPT reporting template and workflow](docs/reporting/README.md) |
| Make a code change and push it | [Contributor guide](CONTRIBUTING.md) and [Git workflow](docs/git-workflow.md) |

## Start here

| If you want to… | Read… |
| --- | --- |
| Start or edit the site on Windows | [Windows Docker guide](docs/docker-on-windows.md) |
| Join the project as a developer | [Contributor guide](CONTRIBUTING.md) and [project document index](docs/README.md) |
| Continue the work in Claude Code | [Claude Code project handoff](CLAUDE.md) |
| Understand every folder and file | [Full project and file guide](docs/file-by-file-guide.md) |
| Configure email codes | [OTP email guide](docs/otp-email/README.md) |
| Review the intentional scenarios | [Security testing guide](docs/security-testing-guide.md) and [validation records](validation/README.md) |
| Prepare an Ubuntu installation later | [Machine setup guide](docs/setup/README.md) |

**New operator or tester?** Start with the [machine setup, access, public URL, and troubleshooting README](docs/setup/README.md). It separates Ubuntu operator steps from the browser-only instructions for invited testers.

**Setting up email OTP?** Follow the [sender and OTP setup README](docs/otp-email/README.md) for Windows first and Ubuntu later.

Before inviting testers, complete and approve the [assessment scope and rules of engagement](docs/assessment-scope.md) ([Word copy](docs/assessment-scope.docx)). The site has a public-facing security research policy at `/security-research`; it requires each tester to receive an invitation with the exact temporary URL and private reporting channel.

Use the [VAPT reporting template and workflow](docs/reporting/README.md) to document approved tests, evidence and findings. Keep working reports and raw captures in `reports/private/`, which Git ignores.

## Run locally

Install Docker Desktop and follow the [Windows setup guide](docs/docker-on-windows.md). For the short routine to use each day, see [Start and stop the site](docs/docker-on-windows.md#4-every-day-start-work-and-stop). On the first run only, open this repository in PowerShell and run:

```powershell
Copy-Item .env.example .env # first run only; keep an existing .env
docker compose up --build -d
docker compose ps
```

After Docker Desktop starts, run `powershell -ExecutionPolicy Bypass -File .\scripts\check-windows.ps1 -Start` from the project folder. This starts the local stack and checks the database, public home page, and management sign-in using the port in `.env`. Use `-Rebuild` after changing the Dockerfile or Composer dependencies, or on a first install without a web image. Omit both switches to check containers that are already running. This check does not create accounts or change database records.

Open the site on the port in `.env`: `APP_PORT=8080` gives <http://127.0.0.1:8080>, while `APP_PORT=8082` gives <http://127.0.0.1:8082>. This laptop uses 8082 because Burp Suite is listening on 8080. Edit `.env` to set local database passwords. New customers can register at `/register` with a name, email, NIC or passport number, address, and password. Registration assigns a unique account number and creates an empty LKR everyday account, then immediately sends a verification code to the registered email and opens `/verify`. After entering the code, the customer reaches the dashboard. Use a real inbox for SMTP delivery and fictional identity and address details for this project. The initial database also includes two customer records and sample account activity, but no sign-in accounts for those records. To test the seeded account activity and two-customer scenarios, create portal users with:

```powershell
docker compose exec web php scripts/create-user.php 'customer1@example.test' 'N. Perera' customer 1
docker compose exec web php scripts/create-user.php 'customer2@example.test' 'M. Fernando' customer 2
docker compose exec web php scripts/create-user.php 'staff@example.test' 'Service Officer' staff
```

Save the generated passwords outside Git. Sign in at `/login`. When `MAIL_TRANSPORT=outbox`, verification codes are delivered to a Docker volume; read the latest code with:

```powershell
docker compose exec web php scripts/read-otp.php 'customer1@example.test'
```

When `MAIL_TRANSPORT=smtp`, codes are emailed to the address on the account. The outbox command cannot read those messages, and `@example.test` addresses cannot receive them.

For a larger fictional population with individual, predictable passwords, use the [private CSV import guide](docs/practice-users.md). The import replaces the earlier placeholder emails for mapped users; after importing, use the addresses in the operator CSV for sign-in and OTP lookup.

To reset a password, run `docker compose exec web php scripts/reset-password.php 'customer1@example.test'`. Use `docker compose down` to stop the containers while keeping MySQL data. `docker compose down -v` removes local database data and the identity fingerprint key; it rebuilds the seed data on the next start. Back up the `identity_keys` volume together with the database if you need to restore registrations.

The laptop uses a local verification-code outbox by default. To send sign-in codes to the account's email address, follow the [email and management setup guide](docs/email-and-management.md) for company SMTP or a [dedicated Gmail sender](docs/email-and-management.md#dedicated-gmail-sender-without-a-domain). The management workspace runs on a separate hostname, `manage.localhost` locally. A VM can use a management subdomain through Caddy. Bootstrap the first super administrator with `docker compose exec web php scripts/create-user.php 'superadmin@example.test' 'Operations Director' super_admin`; replace the example address with an inbox you control and save the generated password privately. That account can create staff and admin users in the management workspace.

If you use Burp Suite with the local site, follow the [Windows Burp setup](docs/burp-on-windows.md). The site and Burp need different ports. For example, keep Burp's default proxy on 8080 and set `APP_PORT=8082` in `.env`, or keep the site on 8080 and move Burp to 8081.

## Project layout

```text
app/         Controllers, models, views, and shared PHP services
public/      Apache web root and browser assets
database/    Initial records and ordered SQL migrations
docker/      Apache configuration
scripts/     Operator commands (see scripts/README.md)
tests/       Disposable application checks (see tests/README.md)
validation/  Scenario review template and evidence conventions
docs/        Setup, architecture, assessment, and reporting guides
design/      Offline visual previews; not the live application
private/     Ignored operator data; never commit this folder
```

The [architecture notes](docs/architecture.md) describe the application structure, and the [file-by-file guide](docs/file-by-file-guide.md) explains the complete tracked repository. The [Git workflow](docs/git-workflow.md) covers local changes and pushing them to GitHub. SQL files in `database/migrations/` are applied when the web container starts, including on an existing database volume. `.env`, generated passwords, and customer records belong outside Git.

The included Compose file binds the website to `127.0.0.1` for local development. A public server needs a separate deployment configuration, TLS, operational monitoring, backups, and a real verification delivery service.

For an isolated Ubuntu VM, follow the [Ubuntu VM deployment guide](docs/ubuntu-vm-deployment.md) and use `compose.vm.yaml` instead of the laptop Compose file. To add fictional customer and operations accounts, use the [practice user guide](docs/practice-users.md).

Registration stores a keyed fingerprint and last four characters of the normalized identity number rather than the full number. The address is stored in the database. The fingerprint key lives in a separate Docker volume and must remain paired with its database. This local flow does not verify a real person or document, so do not use real identity information or treat it as a public banking onboarding process.
