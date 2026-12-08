# Set up and access SerendibBank

This README is for a new operator installing the project on an Ubuntu VM and for invited testers who need the current website URL. The repository contains intentional web-security scenarios. The public website keeps its banking presentation; testing instructions and answers belong in the repository and the private assessment material.

**Operator:** installs the VM, starts Docker and the tunnel, issues the current URL, and maintains fictional accounts. **Tester:** opens the issued HTTPS URL in a browser and follows the [assessment scope](../assessment-scope.md). Testers do not need SSH, Docker, Kali, or access to the VM.

The commands below run on **Ubuntu** unless a heading says Windows or Kali. The example uses port `8082`, matching `compose.vm.yaml`. Replace example usernames, IPs, addresses, and passwords with your own values. Do not commit actual credentials or working VAPT evidence.

## 1. Prepare an Ubuntu VM

An existing Ubuntu Desktop VM is sufficient; another Ubuntu Server installation is unnecessary. Give it outbound internet access and keep it isolated from other services and real data. On the VM, confirm the operating system and network:

```bash
cat /etc/os-release
ip -br -4 addr
ip -4 route
```

The VM's `192.168.x.x` address is private. A Kali VM on a different VMware subnet cannot reach it directly without a route or a shared virtual network. The public tunnel described below uses an outbound connection from Ubuntu and does not require other testers to reach this private IP.

To administer Ubuntu from a reachable Windows host, enable SSH on the VM:

```bash
sudo apt update
sudo apt install -y git curl ca-certificates openssh-server
sudo systemctl enable --now ssh
sudo systemctl is-active ssh
hostname -I
```

Then, from **Windows PowerShell**, replace the user and private IP:

```powershell
ssh ubuntu-user@VM_PRIVATE_IP
```

SSH works only if the two machines can reach each other on their local network. Public website visitors never need this connection. See [Ubuntu's OpenSSH instructions](https://ubuntu.com/server/docs/service-openssh/) for SSH setup details.

## 2. Install Docker Engine and Compose on Ubuntu

If `sudo docker compose version` already works, continue to step 3. Otherwise, use Docker's [official Ubuntu installation instructions](https://docs.docker.com/engine/install/ubuntu/). The repository's [detailed VM guide](../ubuntu-vm-deployment.md#2-install-docker-engine-and-compose) includes the current repository setup and package commands. Verify the completed install:

```bash
sudo systemctl enable --now docker
sudo systemctl is-active docker
sudo docker compose version
sudo docker run hello-world
```

Use `sudo docker` on this VM. Docker Desktop on Windows is not needed for the Ubuntu deployment.

## 3. Clone GitHub and configure the VM

```bash
cd ~
git clone https://github.com/AazafRitha/cyberroot-serendibbank-php-security-lab.git
cd cyberroot-serendibbank-php-security-lab
mkdir -p private reports/private
cp .env.example .env
chmod 600 .env
nano .env
```

Set `APP_PORT=8082`. Replace `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` with **different** long random values; `openssl rand -hex 24` can generate one value at a time. Keep `MAIL_TRANSPORT=outbox` for an operator-only first check. The actual `.env` is ignored by Git. Save the file, then validate the Compose configuration:

```bash
sudo docker compose -f compose.vm.yaml config --quiet
```

For independent remote sign-in, arrange an approved sending-only SMTP identity and later set `MAIL_TRANSPORT=smtp` in this VM's `.env`. The [email setup guide](../email-and-management.md) lists the required values. Registration itself creates an account; a six-digit code is generated after the correct password is entered at sign-in. In outbox mode, only the operator can read that code, so remote users cannot complete normal email verification on their own.

## 4. Start the site and check it locally

```bash
sudo docker compose -f compose.vm.yaml up -d --build
sudo docker compose -f compose.vm.yaml ps
sudo docker compose -f compose.vm.yaml exec --user www-data web php scripts/doctor.php
curl -sS -o /dev/null -w 'Local HTTP %{http_code}\n' --max-time 10 http://127.0.0.1:8082/
```

Expect `web` to be **Up**, `db` to be **healthy**, and the local GET request to return `200`. MySQL has no public host port. The web service runs database migrations during startup. Use a **GET**, as above: this application returns `405` to `curl -I` because that sends a HEAD request.

The doctor command checks PHP dependencies, database migrations, writable application volumes as the web-server user, and mail mode without printing credentials. Before inviting remote users, run `sudo docker compose -f compose.vm.yaml exec --user www-data web php scripts/doctor.php --require-smtp` and then follow the [email OTP guide](../otp-email/README.md) to confirm an actual message reaches an inbox.

The VM can now open `http://127.0.0.1:8082/` in its own browser. From Windows, an optional private SSH viewing tunnel is:

```powershell
ssh -L 8090:127.0.0.1:8082 ubuntu-user@VM_PRIVATE_IP
```

Keep that PowerShell window open and visit `http://127.0.0.1:8090/` on Windows. This is private viewing, not the public tester URL.

## 5. Create a temporary public URL

Install `cloudflared` on **Ubuntu** using [Cloudflare's Linux download instructions](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/downloads/). On the current x86-64/amd64 VM, the `.deb` installation is:

```bash
dpkg --print-architecture
curl -fL --retry 3 -o /tmp/cloudflared-linux-amd64.deb https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb
sudo apt install -y /tmp/cloudflared-linux-amd64.deb
cloudflared --version
```

If `dpkg --print-architecture` is not `amd64`, choose the matching Linux download from Cloudflare rather than using that `.deb` file. If `cloudflared --version` already succeeds, installation is complete.

Open a **second Ubuntu terminal** and keep it open:

```bash
cloudflared tunnel --protocol http2 --url http://127.0.0.1:8082
```

Copy the `https://...trycloudflare.com` URL printed after **Your quick Tunnel has been created**. Wait for **Registered tunnel connection**. Do not use an address from an earlier tunnel run. Check the new address from Kali, a phone on mobile data, or another network using a normal GET:

```bash
PUBLIC_URL='https://replace-with-the-current-host.trycloudflare.com'
curl -sS -o /dev/null -w 'Public HTTP %{http_code}\n' --max-time 20 "$PUBLIC_URL/"
```

Once that returns `200`, give the exact URL and the current [testing scope](../assessment-scope.md) to invited testers. They open it in a normal browser. The command above does **not** use `--allowed-mail`, so it does not add a Cloudflare email/PIN screen; the application's own sign-in verification still applies.

This Quick Tunnel exposes the public banking hostname only. The management workspace is selected by `MANAGEMENT_HOST` and needs its own hostname and routing; the bank URL does not open it. Use the [management hostname instructions](../email-and-management.md#management-hostname-and-accounts) when that workspace must be included in an approved test.

A Quick Tunnel is temporary: its hostname changes when a new tunnel is created and it stops when `cloudflared` stops. The laptop must stay awake, the Ubuntu VM and Docker services must keep running, and the tunnel process must stay connected. For a fixed URL and automatic startup, plan a domain and a [named Cloudflare Tunnel](https://developers.cloudflare.com/tunnel/get-started/). See [Cloudflare's Quick Tunnel limits](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).

## 6. Daily start, update, and stop

On Ubuntu, start the site and check the current Git revision:

```bash
cd ~/cyberroot-serendibbank-php-security-lab
git rev-parse --short HEAD
sudo docker compose -f compose.vm.yaml up -d
sudo docker compose -f compose.vm.yaml ps
curl -sS -o /dev/null -w 'Local HTTP %{http_code}\n' http://127.0.0.1:8082/
```

Start a **new** Quick Tunnel as in step 5 whenever a public URL is needed. After code changes are pushed to GitHub, follow the [Git-to-VM update workflow](../git-workflow.md): `git pull --ff-only origin main`, then `sudo docker compose -f compose.vm.yaml up -d --build`, and repeat the local GET check.

To stop the public URL, press **Ctrl+C** in the `cloudflared` terminal. To stop the application while retaining its data:

```bash
sudo docker compose -f compose.vm.yaml down
```

Do not add `-v` unless you intend to remove named data volumes. Preserve the database and identity-key volumes together for a restore.

## 7. Troubleshooting by symptom

| Symptom | What it means and what to check |
| --- | --- |
| `docker: command not found` or no Compose plugin | Complete step 2 using Docker's Ubuntu instructions. Confirm `sudo docker compose version`. |
| MySQL pull fails with `network is unreachable` | The VM cannot reach Docker Hub reliably. Check `ip -4 route`, DNS, and outbound internet, then retry `sudo docker pull mysql:8.4`. |
| `web` restarts and logs show `SQLSTATE[HY000] [2002] Connection refused` | MySQL may still be starting. Run `sudo docker compose -f compose.vm.yaml ps` and check for `db` **healthy**. If the error continues after that, inspect `sudo docker compose -f compose.vm.yaml logs --tail=80 web db`. Old log entries alone do not prove a current failure. |
| `curl -I` returns `405` | HEAD is not served at `/`. Use the GET check in step 4. |
| `failed to request quick Tunnel ... context deadline exceeded` | No new URL was created. Check Ubuntu's outbound connection and DNS to `api.trycloudflare.com`, then retry step 5. A local `200` does not establish a public tunnel. |
| Tunnel pre-check has a warning, but later says `Registered tunnel connection` | The tunnel registered. Check the printed URL with a GET before deciding whether the warning affects visitors. |
| Browser says `ERR_NAME_NOT_RESOLVED` | Confirm the tunnel is still running and copy the **latest** hostname exactly. From another device, run `nslookup CURRENT_HOST 1.1.1.1`; if the public resolver has the name but one device does not, investigate that device's DNS or proxy settings. |
| Public URL gives `502` | The tunnel cannot reach the local site. Repeat step 4 on Ubuntu and inspect the web logs. |
| Public URL gives `1033` or an older URL stops working | Check the `cloudflared` terminal. Restart the tunnel if necessary and distribute its new URL. |
| Registration works but no email code arrives | Check `MAIL_TRANSPORT` in `.env`. `outbox` stores codes privately on the VM; remote users need the SMTP setup in the [email guide](../email-and-management.md). After changing `.env`, recreate `web` as that guide describes. |
| Kali cannot SSH to the VM with `Network is unreachable` | Check both VMs' `ip -br -4 addr` and `ip -4 route`. Put their VMware adapters on a reachable network or administer Ubuntu from its Windows host. Public website testing uses the HTTPS URL and needs no SSH. |

For unresolved application errors, collect `sudo docker compose -f compose.vm.yaml ps` and `sudo docker compose -f compose.vm.yaml logs --tail=80 web db`. For tunnel errors, collect the newest `cloudflared` lines. Do not include `.env`, passwords, OTPs, or full session cookies in shared logs or reports.

## Related project documents

- [Detailed Ubuntu VM deployment](../ubuntu-vm-deployment.md)
- [Email and management setup](../email-and-management.md)
- [GitHub-to-VM update workflow](../git-workflow.md)
- [Security assessment scope](../assessment-scope.md)
- [Security scenario and validation guide](../security-testing-guide.md)
- [VAPT reporting workflow](../reporting/README.md)
