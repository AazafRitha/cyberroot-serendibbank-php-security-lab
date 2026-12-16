# SerendibBank: project and file guide

This guide describes the tracked project files. It covers the PHP application, browser assets, database, Docker setup, documentation, and checks. Private `.env` values, user exports, passwords, and report evidence are deliberately excluded.

## 1. What the project does

SerendibBank is a PHP 8.3 and MySQL 8.4 application presented as a banking website. Guests see product, offer, location, document, calculator, and support pages. Customers can register, receive an email verification code, sign in, see accounts and activity, transfer funds, manage settings and sessions, apply for products, and raise support requests. Staff have service queues. Admin and super admin roles have a separate management workspace for users, accounts, transactions, cases, and audit records. A lightweight PHP assistant handles chat.

The repository also contains authorized assessment scope, scenario validation guidance, and report templates. Those materials are for operators and testers; the live site uses its normal banking presentation.

### Request path

```text
Browser
  -> Apache in the web container
  -> public/.htaccess
  -> public/index.php (hostname and route selection)
  -> app/Controllers/* (request handling)
  -> app/Models/* and app/Core/Database.php (MySQL)
  -> app/Views/* through app/Core/View.php or ManagementView.php
  -> public/assets/* (CSS, JavaScript, images)
```

The management hostname is selected in `public/index.php` from `MANAGEMENT_HOST`; it is not a separate codebase. Customer and management sign-in use separate views and routes. Docker Compose starts the `web` and `db` services. The Windows Compose file mounts source files for editing; the VM Compose file builds them into the web image, so a VM code update requires a rebuild.

### Roles and storage

| Role | Main area |
| --- | --- |
| Guest | Public pages, registration, contact form, and product information. |
| Customer | Online banking dashboard, account activity, transfers, settings, sessions, applications, and support. |
| Staff | Service workspace and operational case handling. |
| Admin | Management workspace, including people and account operations. |
| Super admin | Management workspace with the highest team administration role. |

MySQL stores customers, users, accounts, transactions, applications, support, contact requests, preferences, and session records. Docker volumes hold MySQL data, a local OTP outbox, the identity fingerprint key, and uploaded support files. Each machine has its own ignored `.env`. With `MAIL_TRANSPORT=smtp`, codes go to the account email; with `outbox`, they remain in a local Docker volume.

## 2. Repository root and deployment files

| File | Purpose |
| --- | --- |
| `.dockerignore` | Excludes local configuration, reports, tests, and generated files from the Docker build context. |
| `.editorconfig` | Common editor formatting rules. |
| `.env.example` | Safe configuration template for port, database, hostname, and mail settings; it is not the live secret file. |
| `.gitattributes` | Git file and line-ending handling. |
| `.github/workflows/ci.yml` | GitHub Actions checks: build, PHP and JS syntax, health, page, workflow, and local mail tests. |
| `.gitignore` | Keeps `.env`, private data, uploads, generated dependencies, and working evidence out of Git. |
| `CLAUDE.md` | Quick project context and working guidance for Claude Code. |
| `CONTRIBUTING.md` | Contributor setup, change, and review guidance. |
| `Dockerfile` | Builds the PHP/Apache image, installs Composer dependencies and `pdo_mysql`, and configures Apache. |
| `README.md` | Project entry point, quick start, feature overview, and links to detailed guides. |
| `compose.yaml` | Windows/local Compose stack; binds web to localhost and mounts source folders for live edits. Includes optional Mailpit profile. |
| `compose.vm.yaml` | Ubuntu VM Compose stack; builds code into the image and restarts services automatically. |
| `composer.json` | PHP package manifest; currently requires PHPMailer. |
| `composer.lock` | Exact Composer package versions used by the build. |
| `docker/apache.conf` | Apache virtual host with `public/` as the only document root. |

## 3. PHP application: content and bootstrapping

| File | Purpose |
| --- | --- |
| `app/bootstrap.php` | Loads Composer dependencies and the project's `CyberRoot\SerendibBank` PHP classes. |
| `app/Content/assistant-brief.txt` | Instructions and service information used by the fixed-response assistant. |
| `app/Content/documents/credit-card.php` | Credit card product information body. |
| `app/Content/documents/debit-card.php` | Debit card product information body. |
| `app/Content/documents/everyday-account.php` | Everyday account product information body. |
| `app/Content/internal/service-routing.php` | Internal service routing document body. |

### Controllers

Controllers receive routes from `public/index.php`, validate request data, call models and core services, and choose a response. Most HTML controllers render a named view; `ApiController` returns JSON.

| File | Responsibility |
| --- | --- |
| `app/Controllers/ApiController.php` | JSON endpoints for account activity, support details, application review, beneficiary and contact lookup, and quick transfers. |
| `app/Controllers/ApplicationController.php` | Account and card application forms and submissions. |
| `app/Controllers/AuthController.php` | Customer registration, email code dispatch and resend, sign-in verification, and sign-out. |
| `app/Controllers/BankingController.php` | Account details, account statement, branch search, and repeat-transfer journeys. |
| `app/Controllers/ChatController.php` | Assistant messages, transcript, and escalation. |
| `app/Controllers/ContactController.php` | Public contact form, submission, and reference tracking. |
| `app/Controllers/DashboardController.php` | Customer dashboard data assembly. |
| `app/Controllers/DocumentController.php` | Product document listing and viewing. |
| `app/Controllers/HomeController.php` | Public home page. |
| `app/Controllers/ManagementController.php` | Management sign-in and workspace operations for people, accounts, transactions, ledger requests, and cases. |
| `app/Controllers/PagesController.php` | Public marketing pages, offer search, locations, and support landing pages. |
| `app/Controllers/SavingsController.php` | Interest calculator form and result. |
| `app/Controllers/SessionController.php` | Customer and management signed-in device lists and revocation actions. |
| `app/Controllers/SettingsController.php` | Customer profile, preferences, and password changes. |
| `app/Controllers/StaffController.php` | Staff service dashboard and case actions. |
| `app/Controllers/SupportController.php` | Signed-in customer support form and upload handling. |
| `app/Controllers/TransferController.php` | Customer transfer form and submission. |

### Core services

| File | Responsibility |
| --- | --- |
| `app/Core/Auth.php` | PHP session startup, session checks, current user, CSRF token, OTP pending state, role checks, and logout. |
| `app/Core/Database.php` | Creates the PDO connection to the Compose MySQL service. |
| `app/Core/Identity.php` | Normalizes NIC/passport input and creates a keyed fingerprint; the key lives outside Git. |
| `app/Core/MailDelivery.php` | Sends sign-in, registration, and test messages through SMTP or the local outbox. |
| `app/Core/ManagementView.php` | Escapes data and renders management views in the management layout. |
| `app/Core/OtpOutbox.php` | Writes and reads verification codes in the local Docker outbox. |
| `app/Core/OtpResend.php` | Refreshes a pending code, applies a resend wait and limit, and dispatches mail. |
| `app/Core/Router.php` | Maps GET and POST paths to controller methods. |
| `app/Core/View.php` | Escapes data and renders public/customer views in the site layout. |

### Models

Models contain SQL and return database records or update results. They do not render pages.

| File | Responsibility |
| --- | --- |
| `app/Models/Account.php` | Customer accounts, recent transactions, and transfer operations. |
| `app/Models/ContactRequests.php` | General enquiries and reference-based tracking. |
| `app/Models/Management.php` | Management summaries, users, accounts, transactions, ledger requests, and audit entries. |
| `app/Models/Portal.php` | Account/card applications and support requests for customers and staff. |
| `app/Models/Settings.php` | Customer profile, communication preferences, registration details, and password updates. |
| `app/Models/User.php` | User lookup, registration, login-attempt tracking, and sign-in timestamps. |
| `app/Models/UserSession.php` | Records, lists, updates, and revokes signed-in sessions. |

### Views

Views are PHP/HTML templates. `layout.php` wraps public and customer views; `management-layout.php` wraps management views. Browser behavior and visual styles come from `public/assets/`.

| File | Page or component |
| --- | --- |
| `app/Views/account-details.php` | Account details page. |
| `app/Views/application.php` | Account and card application form. |
| `app/Views/branch-results.php` | Branch search results. |
| `app/Views/cards.php` | Public cards page. |
| `app/Views/chat-transcript.php` | Customer assistant conversation history. |
| `app/Views/contact-lookup.php` | Contact form account lookup result. |
| `app/Views/contact-track.php` | Enquiry status by reference. |
| `app/Views/contact.php` | Public help/contact form. |
| `app/Views/dashboard.php` | Customer balances, activity, and action cards. |
| `app/Views/digital.php` | Digital banking product page. |
| `app/Views/document-view.php` | Product document reader. |
| `app/Views/documents.php` | Product information index. |
| `app/Views/error.php` | Public/customer error page. |
| `app/Views/home.php` | Public home page. |
| `app/Views/layout.php` | Site header, navigation, theme control, footer, assistant shell, and browser asset links. |
| `app/Views/locations.php` | Branch/ATM locations and map area. |
| `app/Views/login.php` | Customer sign-in form. |
| `app/Views/management-banking.php` | Management account, transaction, and ledger panels. |
| `app/Views/management-dashboard.php` | Management overview and case panels. |
| `app/Views/management-error.php` | Management error page. |
| `app/Views/management-layout.php` | Management header, navigation, footer, and asset links. |
| `app/Views/management-login.php` | Staff/admin sign-in form. |
| `app/Views/management-sessions.php` | Management signed-in device page. |
| `app/Views/management-team.php` | Management people and role page. |
| `app/Views/management-verify.php` | Staff/admin email code entry and resend. |
| `app/Views/offer-search.php` | Offer search result view. |
| `app/Views/offers.php` | Public card offers page. |
| `app/Views/personal.php` | Public personal banking page. |
| `app/Views/register.php` | Customer registration form and password visibility controls. |
| `app/Views/savings-calculator.php` | Interest calculator form and result. |
| `app/Views/security-research.php` | Public security research policy. |
| `app/Views/sessions.php` | Customer signed-in device page. |
| `app/Views/settings.php` | Customer profile, preferences, and password settings. |
| `app/Views/staff-dashboard.php` | Staff queues and customer service work. |
| `app/Views/statement.php` | Account statement display. |
| `app/Views/support-request.php` | Signed-in support request form and attachment. |
| `app/Views/support.php` | Public help landing page. |
| `app/Views/transfer.php` | Customer transfer form. |
| `app/Views/verify.php` | Customer registration/sign-in email code entry and resend. |

## 4. Database files

`database/init.sql` runs only when MySQL initializes an empty data volume. SQL migrations are applied in filename order by `scripts/migrate.php` when the web container starts. Already-applied migration filenames are recorded in `schema_migrations`.

| File | Purpose |
| --- | --- |
| `database/README.md` | How initial schema, migrations, and Docker volumes work. |
| `database/init.sql` | Initial tables and fictional customer/account/transaction records. |
| `database/migrations/20261026_contact_requests.sql` | General contact enquiry table. |
| `database/migrations/20261028_banking_operations.sql` | Management banking fields and transaction/ledger operations. |
| `database/migrations/20261028_customer_preferences.sql` | Customer communication preferences table. |
| `database/migrations/20261028_customer_registration_details.sql` | Identity fingerprint and address details for registration. |
| `database/migrations/20261028_management_users.sql` | Employee roles and active-status column. |
| `database/migrations/20261030_user_sessions.sql` | Signed-in session records. |
| `database/migrations/20261208_restore_super_admin_role.sql` | Restores the super admin role in the user-role constraint. |

## 5. Public web root

Only `public/` is served by Apache. PHP source outside it, `.env`, private CSV files, and reports are not directly served from the document root.

| File | Purpose |
| --- | --- |
| `public/.htaccess` | Rewrites non-file paths to the PHP front controller and disables directory listing. |
| `public/index.php` | Front controller: selects management or public routes, starts sessions, sets response headers, and handles errors. |

### CSS and JavaScript

| File | Purpose |
| --- | --- |
| `public/assets/auth.js` | Password Show/Hide controls and resend-code countdown. |
| `public/assets/chat.css` | Assistant panel and launcher styling. |
| `public/assets/chat.js` | Assistant panel, messages, input, and fetch calls. |
| `public/assets/home-preview.css` | Home page preview and device presentation details. |
| `public/assets/management.css` | Management workspace and sign-in styling. |
| `public/assets/portal.css` | Customer portal, registration, sign-in, settings, and form styling. |
| `public/assets/site.js` | Mobile menu and public-page interactions, including filters and lookups. |
| `public/assets/style.css` | Shared public site layout, typography, navigation, and page styling. |
| `public/assets/theme.css` | Dark/light theme rules. |

### Brand, photographs, and illustrations

| File | Used for |
| --- | --- |
| `public/assets/logo-mark.svg` | Compact brand mark in navigation and assistant. |
| `public/assets/logo.svg` | Full SerendibBank logo, also displayed in the README. |
| `public/assets/account-settings.webp` | Account/security settings visual. |
| `public/assets/branch-advice.webp` | Branch guidance visual. |
| `public/assets/branch-exterior.webp` | Branch/location visual. |
| `public/assets/card-credit.webp` | Credit card product visual. |
| `public/assets/card-debit.webp` | Debit card product visual. |
| `public/assets/card-dining.png` | Dining/card promotion visual. |
| `public/assets/colombo-banking.png` | Colombo banking lifestyle visual. |
| `public/assets/customer-support.png` | Customer service visual. |
| `public/assets/digital-lifestyle.webp` | Digital banking lifestyle visual. |
| `public/assets/offer-coffee.webp` | Coffee offer card. |
| `public/assets/offer-shopping.webp` | Shopping offer card. |
| `public/assets/offer-travel.webp` | Travel offer card. |
| `public/assets/offer-weekend.webp` | Weekend offer card. |
| `public/assets/offer-wellness.webp` | Wellness offer card. |
| `public/assets/personal-savings.png` | Personal savings visual. |
| `public/assets/savings-planning.webp` | Savings planning visual. |
| `public/assets/transfer-lifestyle.webp` | Transfer journey visual. |

### Icons

| File | Purpose |
| --- | --- |
| `public/assets/icons/LICENSE-lucide.txt` | License notice for the Lucide icon assets. |
| `public/assets/icons/arrow-down-left.svg` | Incoming activity icon. |
| `public/assets/icons/arrow-up-right.svg` | Outgoing or external action icon. |
| `public/assets/icons/clock-3.svg` | Time/status icon. |
| `public/assets/icons/credit-card.svg` | Card icon. |
| `public/assets/icons/eye-off.svg` | Hidden password icon asset. |
| `public/assets/icons/eye.svg` | Visible password icon asset. |
| `public/assets/icons/moon.svg` | Dark mode icon. |
| `public/assets/icons/send.svg` | Send/action icon. |
| `public/assets/icons/shield-check.svg` | Security/status icon. |
| `public/assets/icons/sun.svg` | Light mode icon. |
| `public/assets/icons/wallet-cards.svg` | Wallet/cards icon. |

## 6. Offline design previews

The files in `design/` can be opened directly without Docker. They are static visual previews and do not implement PHP sign-in, database updates, or email delivery. The live pages are in `app/Views/`.

| File | Preview |
| --- | --- |
| `design/README.md` | How the offline previews work. |
| `design/accounts.html` | Customer accounts preview. |
| `design/cards.html` | Cards preview. |
| `design/digital.html` | Digital banking preview. |
| `design/home.html` | Home preview. |
| `design/locations.html` | Branch locations preview. |
| `design/login.html` | Sign-in preview. |
| `design/offers.html` | Offers preview. |
| `design/personal.html` | Personal banking preview. |
| `design/support.html` | Support preview. |
| `design/verify.html` | Email code entry preview. |

## 7. Operator scripts

Run PHP scripts inside the `web` container from the repository root. `scripts/README.md` gives the arguments and the Windows/Ubuntu command differences.

| File | Purpose |
| --- | --- |
| `scripts/README.md` | Operator command index and daily readiness instructions. |
| `scripts/build-assessment-scope-docx.py` | Regenerates the Word scope document from Markdown. |
| `scripts/build-preview.ps1` | Regenerates static `design/` HTML previews. |
| `scripts/build-vapt-report-docx.py` | Regenerates the Word report template from Markdown. |
| `scripts/check-windows.ps1` | Starts/checks the Windows Compose stack and basic application readiness. |
| `scripts/create-user.php` | Creates a single customer, staff, admin, or super admin login. |
| `scripts/doctor.php` | Checks PHP dependencies, migrations, volumes, database access, and mail configuration. |
| `scripts/export-user-directory.php` | Exports user/account information as CSV for private operator use. |
| `scripts/import-practice-users.php` | Validates or imports the private fictional user CSV. |
| `scripts/migrate.php` | Applies SQL migrations not yet recorded in `schema_migrations`. |
| `scripts/read-otp.php` | Reads a code from the local outbox; it cannot read an SMTP inbox. |
| `scripts/reset-password.php` | Resets a user's password and invalidates current sessions. |
| `scripts/seed-practice-users.php` | Older fictional user seeding command. |
| `scripts/seed-vapt-users.php` | Compatibility wrapper around the private CSV importer. |
| `scripts/test-email.php` | Sends a labeled SMTP test message to a specified inbox. |

## 8. Application checks

The GitHub workflow runs these checks on a disposable database with the local outbox. They create and remove temporary records, so they are not meant to run against a shared assessment VM.

| File | Main check |
| --- | --- |
| `tests/README.md` | Test scope and how to use the disposable environment. |
| `tests/mail-delivery.py` | SMTP delivery to local Mailpit. |
| `tests/management.py` | Management roles, sign-in, and workspace actions. |
| `tests/new-features.py` | Calculator, map, enquiry, and staff inbox. |
| `tests/public-pages.py` | Public pages and referenced browser assets. |
| `tests/registration.py` | Registration, immediate code delivery to the outbox, duplicate checks, and first sign-in. |
| `tests/session-management.py` | Device/session listing and revocation behavior. |
| `tests/settings-workflows.py` | Profile, preference, and password workflows. |
| `tests/smoke.py` | Basic customer and staff sign-in and account activity. |

## 9. Setup, assessment, and reporting documents

| File | Purpose |
| --- | --- |
| `docs/README.md` | Documentation index. |
| `docs/architecture.md` | Short architecture overview. |
| `docs/assessment-scope.docx` | Shareable Word copy of the assessment scope. |
| `docs/assessment-scope.md` | Scope, permitted testing boundaries, and rules of engagement. |
| `docs/burp-on-windows.md` | Windows browser/proxy setup for an authorized assessment. |
| `docs/docker-on-windows.md` | Windows Docker installation and daily operation. |
| `docs/email-and-management.md` | Mail and management hostname configuration. |
| `docs/findings/README.md` | Index of the longer per-finding write-ups in this folder. |
| `docs/findings/30-dashboard-object-access.md` | Reproduction write-up for finding 30 (dashboard `?customer=`). |
| `docs/findings/31-account-details-object-access.md` | Reproduction write-up for finding 31 (`/account?id=`). |
| `docs/findings/32-transfer-source-account-object-access.md` | Reproduction write-up for finding 32 (`POST /transfer` source account). |
| `docs/findings/33-session-revoke-object-access.md` | Reproduction write-up for finding 33 (`POST /sessions/revoke`). |
| `docs/findings/34-dashboard-name-stored-xss.md` | Reproduction write-up for finding 34 (dashboard display-name stored XSS). |
| `docs/git-workflow.md` | Windows changes, GitHub push, and Ubuntu update workflow. |
| `docs/otp-email/README.md` | SMTP sender and email code setup, test, and troubleshooting. |
| `docs/practice-users.md` | Fictional private user dataset preparation and import. |
| `docs/reporting/README.md` | VAPT report workflow and evidence handling. |
| `docs/reporting/SerendibBank-VAPT-Report-Template.docx` | Editable Word report template. |
| `docs/reporting/vapt-report-template.md` | Markdown source of the VAPT report template. |
| `docs/security-testing-guide.md` | Inventory and validation notes for the intentional security scenarios. |
| `docs/setup/README.md` | Machine setup and access path for operators and invited testers. |
| `docs/ubuntu-vm-deployment.md` | Ubuntu VM deployment and update guide. |
| `docs/file-by-file-guide.md` | This full project map. |

## 10. Validation records

| File | Purpose |
| --- | --- |
| `validation/README.md` | How to record scenario checks and keep evidence private. |
| `validation/review-template.md` | Reusable review record for one scenario. |

## 11. Local files that Git does not include

| Location | Meaning |
| --- | --- |
| `.env` | This machine's database, mail, port, and hostname values. It is ignored by Git. |
| `private/` | Operator-only CSV data and other private inputs. |
| `reports/private/` | Working reports, screenshots, captures, and evidence. |
| `vendor/` | Composer-installed PHP packages, produced during the image build. |
| `var/otp/` | Local verification-code outbox. |
| `var/identity/` | Identity fingerprint key; preserve with the database backup. |
| `public/uploads/` | Customer support attachments in a Docker volume. |
| `.git/` | Local Git history and repository metadata. |

These paths are not interchangeable with GitHub. A `git pull` updates tracked source, views, assets, migrations, and documentation. It does not copy a Windows `.env`, SMTP password, MySQL volume, or private reports onto Ubuntu.

## 12. Typical workflows

### A new customer registers

1. The browser submits `app/Views/register.php` through the route in `public/index.php`.
2. `AuthController` checks form data and calls `User::registerCustomer()`; `Identity` fingerprints the document number and `Account` data is stored in MySQL.
3. `MailDelivery` sends a code to the account email through SMTP or the local outbox. `Auth` holds the pending verification in the session.
4. `app/Views/verify.php` accepts the code. After verification, the customer reaches `DashboardController` and `app/Views/dashboard.php`.

### An existing customer signs in

`login.php` → `AuthController::login()` → `MailDelivery` → `verify.php` → `AuthController::verifyOtp()` → `dashboard.php`. The resend form uses `OtpResend` and the password visibility control uses `auth.js`.

### A staff member signs in

The request hostname selects the management routes in `public/index.php`. `management-login.php` and `management-verify.php` use `ManagementController`; the workspace uses `ManagementView` and the management layout.

### A developer updates the VM

1. Edit and check the Windows working tree.
2. Commit and push reviewed tracked files to GitHub.
3. On Ubuntu, pull the commit and rebuild the VM web image with `sudo docker compose -f compose.vm.yaml up -d --build`.
4. Run `scripts/doctor.php --require-smtp` and check the relevant browser journey. Keep the VM's `.env` and database volumes intact.

For command details, use the [Windows guide](docker-on-windows.md), [VM guide](ubuntu-vm-deployment.md), and [Git workflow](git-workflow.md).
