# SB-029 — Password target alteration (cross-customer account takeover)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-029 — Password target alteration, `POST /settings/security` |
| Severity and rationale | Critical. Any authenticated customer can set the password of **any other account** by supplying their own current password but a different hidden `user_id` — complete account takeover requiring no knowledge of the victim's credentials at all. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key) / CWE-284 (Improper Access Control) |
| Affected URL and method | `POST /settings/security` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Customer 1 ("SB Customer Four," user id 190, acting as attacker); Customer 2 ("SB Customer Five," user id 191, freshly registered as the victim) — both disposable test accounts created for this test |
| Status and owner | Confirmed — live-exploited end to end this session (victim signed in with the attacker-set password), and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** Signed in as customer 1 ("SB Customer Four"), `POST /settings/security` was submitted with customer 1's **own** correct `current_password`, a new password of the attacker's choosing, and the hidden `user_id` field changed from customer 1's own id (190) to customer 2's id (191). The response was `200` with "Your password has been updated." Customer 2 ("SB Customer Five") was then signed out and signed back in using the **attacker-chosen** password — completing full sign-in and reaching her own authenticated dashboard ("Welcome, SB Customer Five"), proving her real password had been overwritten without her knowledge or involvement.

**Source confirmation:** `SettingsController::changePassword()` validates the *current* password against the **signed-in actor**, but applies the new password to a completely separate, client-supplied `$target`:
```php
$target = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
$settings = new Settings(Database::connect());
$actor = $settings->user((int) $user['id']);          // always the logged-in user
if (!is_string($current) || $actor === false || !password_verify($current, (string) $actor['password_hash']) ||
    ...) { ... }
if (!$settings->changePassword($target, password_hash($new, PASSWORD_DEFAULT))) { ... }  // but the WRITE targets $target
```
The current-password check only proves the caller knows *their own* password — it proves nothing about the `user_id` being written to, which is taken straight from the POST body with no ownership check at all.

**Expected behavior:** The password update should always target `(int) $user['id']` — the authenticated session's own user id — never a value read from the request body. If a `user_id` field is sent at all, it must be validated to equal the caller's own id (or removed from the form entirely).

**Impact:** This is a complete, trivial account-takeover primitive against any customer (or, since the same controller method and form shape would plausibly extend to other roles, potentially staff/admin accounts too) — the attacker needs no knowledge of the victim whatsoever beyond their numeric user id, which in this application is a small sequential integer and therefore easy to enumerate.

## Reproduction steps

1. Register (or use) two disposable customer accounts, "customer 1" (attacker) and "customer 2" (victim). Note customer 2's `user_id` from the hidden field on *their own* `/settings` page (191 in this test).
2. Sign in as customer 1. Load `/settings` and note customer 1's own `user_id` (190) and the page's CSRF token.
3. `POST /settings/security` with customer 1's own `current_password`, a new `new_password`/`confirm_password` of the attacker's choosing, and `user_id=191` (customer 2's id, not 190).
4. Response: `200`, "Your password has been updated."
5. Sign out. Sign in as customer 2's email with the new, attacker-chosen password — sign-in succeeds and reaches customer 2's own dashboard.

**Minimal request and response:**
```
POST /settings/security HTTP/1.1
Cookie: <customer 1 session>
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&current_password=Testpass%232026&new_password=Hijacked%239999&confirm_password=Hijacked%239999&user_id=191

HTTP/1.1 200 OK
... "Your password has been updated." ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-029_E-001_victim-dashboard-attacker-password_2026-12-16.jpg` | Victim ("SB Customer Five") authenticated dashboard reached using the password set by customer 1 ("SB Customer Four") via the tampered `user_id` — full, end-to-end account takeover. | 2026-12-16, Asia/Colombo |

![E-001](SB-029_E-001_victim-dashboard-attacker-password_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `SettingsController::changePassword()` writes the new password to a client-controlled `user_id` field instead of the authenticated session's own user id.

**Recommended remediation:** Drop the `user_id` POST field entirely and always call `$settings->changePassword((int) $user['id'], ...)`, or, if a hidden field must remain for some UI reason, assert `$target === (int) $user['id']` and reject the request otherwise.

**Retest result:** Not tested post-fix. Treated as a critical finding on this fictional dataset per the testing guide's instruction; both test accounts are disposable and hold no real data.
