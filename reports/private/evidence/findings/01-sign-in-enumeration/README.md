# SB-001 — Sign-in enumeration

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-001 — Sign-in enumeration via distinct error messages |
| Severity and rationale | Low. No account data or balance is exposed directly, but it lets an attacker confirm which email addresses have SerendibBank accounts, which feeds credential-stuffing and phishing targeting. |
| Classification | CWE-203 (Observable Discrepancy); OWASP WSTG-AUTHN-04 |
| Affected URL and method | `POST /login` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | An invented, non-existent email; and the real seeded customer email `madhavi.fernando14@members.serendibbank.test` (role: customer) |
| Status and owner | Confirmed — live-tested this session against the real running application |

## Summary and expected behavior

**Observed behavior:** Submitting a non-existent email returns "No account was found for that email address." Submitting a real email with a wrong password returns "The password is incorrect." The two responses are distinguishable, so an attacker can enumerate which emails are registered customers purely from the login form's own wording.

**Expected behavior:** Both cases should return the same generic message (for example, "That email or password is incorrect.") so the response carries no information about whether the email exists.

**Impact:** An attacker with a list of candidate emails can silently confirm which ones are real SerendibBank customers, narrowing a phishing or credential-stuffing target list. No account access or balance is disclosed by this finding alone.

## Reproduction steps

1. Unauthenticated, open `/login`.
2. Submit a clearly invented email (`doesnotexist12345@example.test`) with any password.
3. Observed: "No account was found for that email address." (Evidence E-001.)
4. Submit a known real email (`madhavi.fernando14@members.serendibbank.test`) with a deliberately wrong password.
5. Observed: "The password is incorrect." (Evidence E-002.)
6. The per-IP failed-login cooldown (a separate, already-documented finding) had to be bypassed with a spoofed `X-Forwarded-For` header between attempts, purely to keep testing from this one browser session — this is not part of the SB-001 finding itself.

**Minimal request and response:**
```
POST /login HTTP/1.1
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&email=doesnotexist12345%40example.test&password=WrongPass1!

HTTP/1.1 401 Unauthorized
... "No account was found for that email address." ...
```
```
POST /login HTTP/1.1
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&email=madhavi.fernando14%40members.serendibbank.test&password=WrongPass1!

HTTP/1.1 401 Unauthorized
... "The password is incorrect." ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-001_E-001_unknown-email_2026-12-16.jpg` | Login form response for a non-existent email: "No account was found for that email address." | 2026-12-16, Asia/Colombo |
| E-002 | `SB-001_E-002_known-email-wrong-password_2026-12-16.jpg` | Login form response for a real email with the wrong password: "The password is incorrect." | 2026-12-16, Asia/Colombo |

![E-001](SB-001_E-001_unknown-email_2026-12-16.jpg)

![E-002](SB-001_E-002_known-email-wrong-password_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `AuthController`'s login handler returns a distinct message for "no such user" versus "wrong password" instead of a single generic failure message.

**Recommended remediation:** Return one identical message and HTTP status for both cases, and avoid any other timing or response-size difference between them.

**Cleanup:** None — this check only submitted login attempts; no account state changed.

**Retest result:** Not tested post-fix.
