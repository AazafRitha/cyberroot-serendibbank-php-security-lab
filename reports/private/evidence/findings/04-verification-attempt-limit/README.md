# SB-028 — No enforced limit on verification code attempts

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-028 — Verification attempt limit, `POST /verify` |
| Severity and rationale | Medium-High. Failed-attempt counts are tracked but never enforced, so the six-digit OTP has no practical brute-force ceiling within its 5-minute validity window. |
| Classification | CWE-307 (Improper Restriction of Excessive Authentication Attempts) |
| Affected URL and method | `POST /verify` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | "SB Customer Four" |
| Status and owner | Confirmed — live-exploited this session, and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** After a valid password sign-in reached `/verify`, six consecutive incorrect codes (`111111`) were submitted in a row. Each returned `422` with "That verification code could not be accepted," with no lockout, delay, or error change on the sixth attempt. A seventh submission then completed sign-in normally and reached the authenticated dashboard.

**Source confirmation:** `AuthController::verifyOtp()` increments a per-session counter on every failed attempt:
```php
if (!$valid) {
    $attempts = (int) $pending['attempts'] + 1;
    $_SESSION['pending_login']['attempts'] = $attempts;
    $this->renderOtp($pending, 'That verification code could not be accepted.', null, 422);
    return;
}
```
The incremented `$attempts` value is stored back into the session but is **never read anywhere** to block, delay, or otherwise penalize further attempts — no comparison against a maximum, no lockout branch, nothing. The counter exists but is functionally inert.

**Expected behavior:** After a small number of failed attempts (e.g. 5), the pending login should be invalidated, forcing the user back to `/login`, or at minimum should impose an increasing delay — matching the spirit of the password-attempt cooldown that already exists elsewhere in the same controller (`Too many sign-in attempts` at line 182).

**Impact:** With a 6-digit numeric code (1,000,000 possibilities) and no attempt ceiling, within the code's 5-minute validity window an attacker who has already obtained a valid email/password pair faces no automated barrier to brute-forcing the OTP itself — though in practice the live hardcoded bypass (SB-025, `000000`) makes brute-forcing unnecessary altogether.

## Reproduction steps

1. Sign in with a valid email/password to reach `/verify`.
2. Submit six consecutive incorrect six-digit codes via `POST /verify`.
3. Observe each returns `422` with no lockout indication.
4. Submit a seventh code — the flow is still fully usable and a correct code (or the SB-025 bypass) completes sign-in.

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-028_E-001_dashboard-after-6-fails_2026-12-16.jpg` | Fully authenticated dashboard reached on the seventh verification attempt, immediately after six consecutive failed attempts produced no lockout. | 2026-12-16, Asia/Colombo |

![E-001](SB-028_E-001_dashboard-after-6-fails_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `AuthController::verifyOtp()` tracks `$pending['attempts']` but never checks it against any threshold.

**Recommended remediation:** After a configured number of failed attempts (e.g. 5), invalidate the pending login and require the user to restart from `/login`, mirroring the existing password-attempt cooldown logic in the same controller.

**Retest result:** Not tested post-fix.
