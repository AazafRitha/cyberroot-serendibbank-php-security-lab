# Project guide

Choose the path that matches the work you are doing. The repository documents the intentional security scenarios; the public website keeps its banking presentation.

| Your task | Start here |
| --- | --- |
| Run or edit the site on Windows | [Windows Docker setup](docker-on-windows.md) and the [daily readiness check](../scripts/README.md#daily-windows-check) |
| Understand where code lives | [Architecture](architecture.md) and [contributor guide](../CONTRIBUTING.md) |
| Continue in Claude Code | [Claude Code handoff](../CLAUDE.md) |
| Explain every file and folder | [Full project and file guide](file-by-file-guide.md) |
| Set up email verification | [OTP email setup](otp-email/README.md) |
| Prepare fictional accounts | [Private user dataset](practice-users.md) |
| Validate the existing security scenarios | [Scenario inventory](security-testing-guide.md) and [validation records](../validation/README.md) |
| Define an authorized assessment | [Scope and rules](assessment-scope.md) |
| Write a VAPT report | [Reporting workflow](reporting/README.md) |
| Install or troubleshoot the Ubuntu VM | [Machine setup](setup/README.md) and [VM deployment](ubuntu-vm-deployment.md) |
| Move a reviewed commit from Windows to GitHub and later the VM | [Git workflow](git-workflow.md) |

## Working rule

Change and verify code on Windows, push the reviewed commit to GitHub, then update Ubuntu from that commit when the operator is ready. Local `.env` settings, private account data, and working reports are separate on each machine and do not travel through Git.
