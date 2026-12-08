# Send sign-in OTPs by email

Use this guide when setting up a new Ubuntu VM or replacing the SerendibBank sender mailbox. The application already generates a six-digit code after a user enters the correct password. It sends the code to the email address on that user's account; the code expires after five minutes. Customer and management sign-ins use the same mail settings.

These commands run **on the Ubuntu VM** in the cloned project. For the complete VM installation and public URL steps, see the [machine setup README](../setup/README.md).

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

1. Open the banking site and register a fictional customer using **a different email inbox you control**. Existing users can sign in if their saved account email is a real address you can read.
2. Enter that user's correct password. The site should show the verification-code page.
3. Check the user's inbox, including Spam, for a SerendibBank sign-in code.
4. Enter the **code from the email** within five minutes. A successful sign-in without checking the email does not prove mail delivery.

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
