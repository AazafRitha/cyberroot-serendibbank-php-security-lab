# Send sign-in OTPs by email

Use this guide on Windows first, then repeat the private configuration on the Ubuntu VM when it is time to update that server. The application already generates a six-digit code after a user enters the correct password. It sends the code to the email address on that user's account; the code expires after five minutes. Customer and management sign-ins use the same mail settings.

The main setup below runs **on the Ubuntu VM** in the cloned project. For the complete VM installation and public URL steps, see the [machine setup README](../setup/README.md). For the laptop, follow the Windows section immediately below.

## Windows laptop: configure and test first

1. Complete [Prepare a sender mailbox](#1-prepare-a-sender-mailbox) below. Create a **new** App Password for the sender Gmail account. Do not reuse a password shared in chat, and do not put any password in Git.
2. Open this project's ignored `.env` in VS Code. Keep the existing database and port lines. Set `MAIL_TRANSPORT=smtp` and the Gmail host, sender, port, encryption, and username values shown in [step 2](#2-configure-the-private-env). Put the new App Password on the `SMTP_PASSWORD=` line. Do not add spaces or quotes around it.
3. In the project folder's PowerShell terminal, apply and check the private settings:

   ```powershell
   docker compose config --quiet
   docker compose up -d --no-deps --force-recreate web
   docker compose exec -T --user www-data web php scripts/doctor.php --require-smtp
   ```

4. Send a labeled test message to a real inbox you control:

   ```powershell
   docker compose exec -T web php scripts/test-email.php 'your-real-inbox@example.com'
   ```

   Replace the example recipient with your own real inbox and confirm the message arrives, including checking Spam. This test message contains no sign-in code. Then sign in with a fictional account whose saved email address is a real inbox you control and confirm its code arrives there. `@example.test` addresses do not receive mail.

If delivery fails, run `docker compose logs --tail=80 web` and check the sender account, new App Password, and outbound connection. Keep `.env`, passwords, and full logs containing secrets out of screenshots and Git. Each machine has its own ignored `.env`; the Windows configuration is not copied to Ubuntu by `git push`.

## 1. Prepare a sender mailbox

The intended Gmail sender is `serendibbank.notifications@gmail.com`. Confirm that you control this mailbox; if its actual address differs, use the real address in both `MAIL_FROM_ADDRESS` and `SMTP_USERNAME` below.

1. Turn on [Google 2-Step Verification](https://support.google.com/accounts/answer/185839).
2. On the [Google App passwords page](https://myaccount.google.com/apppasswords), enter an app name such as `SerendibBank Ubuntu OTP` and create a new App Password. Google may not offer this option on some managed accounts; see [Google's App Password help](https://support.google.com/accounts/answer/185833).
3. Save the new App Password privately. Use it for `SMTP_PASSWORD`, **not** the mailbox's normal sign-in password. If either password was shared, change or revoke it and create a new App Password. Do not send passwords through chat or commit them to Git.

One sender mailbox can email codes to many users. Each test user needs an inbox they can access. Addresses ending in `@example.test` cannot receive real mail.

## 2. Configure the private `.env`

```bash
cd ~/cyberroot-serendibbank-php-security-lab
test -f .env || cp .env.example .env
chmod 600 .env
nano .env
```

In `nano`, set these lines. Replace `SMTP_PASSWORD` with the **new private App Password**; do not leave the placeholder in place. Keep all existing database and port settings in `.env`.

New clones have the Gmail sender and server prefilled in `.env.example`, while `MAIL_TRANSPORT` stays `outbox` and `SMTP_PASSWORD` stays empty. An existing VM's `.env` is not changed by `git pull`, so check every line below on that VM.

```dotenv
MAIL_TRANSPORT=smtp
MAIL_FROM_ADDRESS=serendibbank.notifications@gmail.com
MAIL_FROM_NAME=SerendibBank
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_ENCRYPTION=starttls
SMTP_USERNAME=serendibbank.notifications@gmail.com
SMTP_PASSWORD=replace_with_new_private_app_password
```

Press **Ctrl+O**, **Enter**, then **Ctrl+X** to save and exit `nano`. Gmail documents `smtp.gmail.com`, port `587`, and TLS/STARTTLS in its [SMTP settings](https://support.google.com/mail/answer/7104828). The VM must be able to make outbound connections to Gmail on port 587.

## 3. Apply the settings

```bash
sudo docker compose -f compose.vm.yaml config --quiet
sudo docker compose -f compose.vm.yaml up -d --no-deps --force-recreate web
sudo docker compose -f compose.vm.yaml ps
sudo docker compose -f compose.vm.yaml exec web printenv MAIL_TRANSPORT
sudo docker compose -f compose.vm.yaml exec --user www-data web php scripts/doctor.php --require-smtp
```

Expect `web` to be **Up** and the last command to print `smtp`. Do not run `docker compose config` without `--quiet` in a shared terminal or screenshot: the expanded output can contain credentials.

Before testing sign-in, send a clearly labeled delivery-check email to an inbox you control:

```bash
sudo docker compose -f compose.vm.yaml exec web php scripts/test-email.php 'your-inbox@example.com'
```

Replace the example address with a **real inbox**. The command reports when the SMTP server accepts the message; confirm that it actually reaches the inbox or Spam folder. This message contains no OTP and cannot sign anyone in.

## 4. Test with a real inbox

1. Open the banking site and register a fictional customer using **an email inbox you control**. Registration should open the verification page immediately.
2. Check that inbox, including Spam, for **Verify your SerendibBank account**. The code is sent to the email entered on the registration form.
3. Enter the **code from the email** within five minutes. The customer should reach the dashboard. A successful sign-in without checking the email does not prove mail delivery.
4. On a later sign-in, enter that account's email and password. A fresh sign-in code is sent to the same inbox.

The verification page has a **Resend code** button. It sends a fresh code to the same account email and invalidates the previous code. Wait 30 seconds between resend requests; after three resends, sign in again to request another. This works on both the customer site and the management workspace. In the local outbox configuration, codes stay in Docker instead of reaching an inbox; the public VM needs `MAIL_TRANSPORT=smtp`.

The sender address stays in this README; the App Password stays only in the VM's ignored `.env`. A Git pull does not copy private `.env` values to another machine.

## If the code does not arrive

| Symptom | Check |
| --- | --- |
| The site says it could not send the code | Run `sudo docker compose -f compose.vm.yaml logs --tail=80 web`. Check the App Password, sender address, `SMTP_HOST`, port, encryption, and the VM's outbound connection. Do not share logs containing secrets. |
| No email arrives, but sign-in reaches the code page | Confirm `sudo docker compose -f compose.vm.yaml exec web printenv MAIL_TRANSPORT` prints `smtp`, then check the recipient address and Spam folder. Recreate `web` after any `.env` change. |
| The account email ends in `@example.test` | Create or use an account with a real inbox you control; `.test` addresses cannot receive mail. |
| `scripts/test-email.php` says the test failed | Confirm the `web` container has `MAIL_TRANSPORT=smtp`, then inspect its logs and the private `.env`. The command does not print SMTP credentials. |
| Gmail rejects sign-in | Confirm 2-Step Verification is on and `SMTP_PASSWORD` is a **new App Password**, not the normal Google password. Some managed accounts cannot create App Passwords; use an approved company SMTP account instead. |
| Gmail says sending limit reached | Personal Gmail has [sending limits](https://support.google.com/mail/answer/22839). Wait for the limit to reset or use an approved company mail service. |

For another mail provider, use the [full email and management guide](../email-and-management.md). Keep the same `MAIL_TRANSPORT=smtp` setting and replace the sender, server, port, encryption, and authentication values with those supplied by that provider.
