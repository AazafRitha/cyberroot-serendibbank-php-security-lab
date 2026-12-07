# Git and VM update workflow

GitHub is the source of truth for the SerendibBank application, its Docker configuration, and the educational security scenarios. Develop and review changes in the repository on the laptop, push them to `main`, then pull that commit onto the Ubuntu VM. Do not edit application code separately on the VM; otherwise its running version can drift from GitHub.

## 1. Make and push a change from the laptop

Open the repository in VS Code. After changing a page, PHP workflow, or security scenario, update its relevant documentation and validation steps in the same commit. In the repository's PowerShell terminal:

```powershell
git status --short
git diff --check
git diff
git add <specific-files-you-changed>
git diff --cached --check
git diff --cached
git commit -m "Describe the completed change"
git push origin main
```

Replace `<specific-files-you-changed>` with actual paths, such as `app/Controllers/AuthController.php docs/security-testing-guide.md`. Check the staged diff before committing. If Git says there is nothing to commit, the code is already committed; do not make an empty commit just to run `git push`.

## 2. Update the Ubuntu VM from GitHub

Run these commands **on the Ubuntu VM** after the push succeeds:

```bash
cd ~/cyberroot-serendibbank-php-security-lab
git status --short
git pull --ff-only origin main
sudo docker compose -f compose.vm.yaml up -d --build
sudo docker compose -f compose.vm.yaml ps
curl -sS -o /dev/null -w 'Site HTTP %{http_code}\n' http://127.0.0.1:8082/
```

The GET check should return `200`. The application does not serve `HEAD /`, so `curl -I` returns `405` even when the site works. If `git status --short` shows local changes on the VM, inspect them before pulling; do not overwrite them blindly. Database migrations run during web startup. Docker's named database, upload, OTP, and identity-key volumes survive this rebuild.

## 3. Keep operator configuration and evidence private

The tracked `.env.example` describes available settings. Each machine has its own ignored `.env` with actual database and SMTP credentials. To deliver real sign-in codes, set `MAIL_TRANSPORT=smtp` and the company SMTP values in the VM's `.env`, following [Email delivery and management workspace](email-and-management.md). After changing only `.env`, recreate the web service with `sudo docker compose -f compose.vm.yaml up -d --no-deps --force-recreate web`; no Git commit is needed for a secret value.

Keep generated passwords, fictional account exports, raw Burp requests, cookies, OTPs, and working VAPT reports out of the public repository. Publish the scenario descriptions and reproducible checks in `docs/security-testing-guide.md`; retain assessment evidence in the approved private location. A new Cloudflare Quick Tunnel URL is an operational detail, not a code change, so record it in the current test invitation rather than committing it.

Use a branch and pull request when teammates need to review a change before it reaches `main`.
