# Contributing to SerendibBank

This repository contains a realistic banking interface and intentional security scenarios for authorized assessment. Keep the public website's banking language consistent. Record the scenario design and validation in repository documents, not in customer-facing copy.

## Find the right place to change

| Change | Location |
| --- | --- |
| URL or HTTP method | `public/index.php` |
| Request handling | `app/Controllers/` |
| Database queries and records | `app/Models/` and `app/Core/Database.php` |
| Shared authentication, mail, or rendering | `app/Core/` |
| Page content | `app/Views/` |
| Browser styling and behavior | `public/assets/` |
| Schema changes for an existing installation | A new ordered file in `database/migrations/` |
| Initial records for a fresh database only | `database/init.sql` |
| Local Docker and Ubuntu deployment | `compose.yaml`, `compose.vm.yaml`, `Dockerfile`, `docker/` |
| Scenario description and evidence method | `docs/security-testing-guide.md` and `validation/` |

The [architecture notes](docs/architecture.md) explain how these pieces connect. The [database guide](database/README.md) explains initialization and migrations. The [document index](docs/README.md) links to setup and operator guides.

## Make a change

1. Start Docker Desktop and run `powershell -ExecutionPolicy Bypass -File .\scripts\check-windows.ps1 -Start` from the project root. Use `-Rebuild` when changing the image or Composer dependencies.
2. Make one coherent change. For a new page or workflow, update the route, controller, view/model, and the relevant guide. For a schema change, add a forward migration; editing `init.sql` alone does not update an existing database volume.
3. Keep intentional scenario behavior deliberate and documented. Do not silently introduce or remove a scenario as a side effect of unrelated work. Use fictional accounts and records in development and assessment.
4. Run the nonmutating readiness check again without `-Start`. GitHub Actions runs the full disposable test stack after a push. See [test guidance](tests/README.md) before running the Python suite against a local database.
5. Review `git status --short`, `git diff --check`, and the exact staged diff. Commit only the intended files, then push. Follow the [Git workflow](docs/git-workflow.md) for the VM update when scheduled.

## Keep local data local

`.env`, `private/`, runtime OTP files, uploads, and `reports/private/` are ignored by Git. Do not commit passwords, SMTP App Passwords, OTPs, real identity details, session cookies, or raw assessment evidence. The private fictional-user CSV is delivered to each operator separately. The repository's [assessment scope](docs/assessment-scope.md) defines who may test an exposed instance.
