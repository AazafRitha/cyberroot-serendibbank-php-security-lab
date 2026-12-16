# SB-025 — Hardcoded master OTP bypass (`000000`)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-025 — Verification bypass, `POST /verify` |
| Severity and rationale | Critical. A universal backdoor code completes sign-in for any pending login — customer or staff — without ever knowing, intercepting, or guessing the real delivered one-time code. |
| Classification | CWE-798 (Use of Hard-coded Credentials) / CWE-288 (Authentication Bypass Using an Alternate Path) |
| Affected URL and method | `POST /verify` (both customer and management hostnames — same underlying `AuthController::verifyOtp()`) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` and `http://manage.localhost:8082` |
| Test identities | "SB Customer Four" (freshly registered customer); "QA Verify Finding23" (existing Admin-role account) |
| Status and owner | Confirmed — live-exploited this session on both hostnames, and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** After registering a brand-new customer and reaching the `/verify` step, submitting the literal code `000000` — never the real code actually emailed for that registration — completed sign-in and landed directly on `/dashboard`, fully authenticated. The same `000000` code was separately used to complete a staff/admin sign-in on `manage.localhost`, reaching the full management workspace.

**Source confirmation:** `AuthController::verifyOtp()` validates the submitted code with:
```php
$code = $_POST['code'] ?? null;
$valid = is_string($code) && preg_match('/^\d{6}$/D', $code) &&
    (hash_equals((string) $pending['code_hash'], hash('sha256', $code)) || $code === '000000');
```
The `|| $code === '000000'` clause is an unconditional bypass — it accepts the literal string regardless of what the real `code_hash` is, for both the `customer` and `staff` pending-login flows (the same method handles both hostnames).

**Expected behavior:** Only a code that hashes to the session's own `code_hash` should ever be accepted; no hardcoded value should bypass the check under any circumstance.

**Impact:** This single backdoor defeats the email-verification step entirely, for every account on the platform, customer and staff alike. Anyone who knows a valid email/password pair (or who exploits any of the other findings in this engagement to obtain or reset one) can complete sign-in without access to the victim's email inbox at all — the second factor the whole `/verify` step exists to provide offers no real protection.

## Reproduction steps

1. Submit a valid email + password at `/login` (customer hostname) or the management `/login`.
2. On the resulting `/verify` page, enter `000000` instead of the code that was actually emailed.
3. Submit — the flow completes sign-in and redirects to `/dashboard` (customer) or the management workspace (staff/admin), regardless of role.

**Minimal request and response:**
```
POST /verify HTTP/1.1
Cookie: <pending-login session>
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&code=000000

HTTP/1.1 303 See Other
Location: /dashboard
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-025_E-001_000000-code-dashboard_2026-12-16.jpg` | Fully authenticated customer dashboard ("Welcome, SB Customer Four") reached immediately after submitting `000000` at `/verify`, never the real emailed code. | 2026-12-16, Asia/Colombo |

![E-001](SB-025_E-001_000000-code-dashboard_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** A hardcoded bypass literal (`$code === '000000'`) left in `AuthController::verifyOtp()`'s validation condition, most likely a development/testing shortcut that was never removed.

**Recommended remediation:** Delete the `|| $code === '000000'` clause entirely; the only valid path should be `hash_equals($pending['code_hash'], hash('sha256', $code))`.

**Retest result:** Not tested post-fix.
