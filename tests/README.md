# Application checks

GitHub Actions runs these checks on a fresh Docker Compose database with `MAIL_TRANSPORT=outbox`. Use the [workflow](../.github/workflows/ci.yml) as the full baseline. The Windows [readiness command](../scripts/README.md#daily-windows-check) checks a running installation without creating users.

| File | Main coverage |
| --- | --- |
| `public-pages.py` | Public pages and referenced assets; read-only. |
| `smoke.py` | Basic customer and staff sign-in and account activity. |
| `new-features.py` | Calculator, map, enquiry, and staff inbox. |
| `settings-workflows.py` | Customer settings and password workflows. |
| `registration.py` | Registration, duplicate handling, and first sign-in. |
| `management.py` | Employee roles and management actions. |
| `session-management.py` | Device and session behavior. |
| `mail-delivery.py` | SMTP submission to the local Mailpit test service; it does not use Gmail. |

The workflow tests create temporary records and attempt cleanup, so run them on a disposable local database or in CI, not on a shared assessment VM. They also expect to read verification codes from the local outbox. A Windows installation configured for real SMTP should use the readiness check and the [real-inbox email check](../docs/otp-email/README.md#windows-laptop-configure-and-test-first); GitHub CI continues to run the full outbox suite.

For a separate disposable local stack with Python available, set `APP_BASE_URL` to its actual URL before running the Python scripts. The default is `http://127.0.0.1:8080`; the Windows laptop may use port 8082. Do not change the public VM's mail mode or database just to run these checks.
