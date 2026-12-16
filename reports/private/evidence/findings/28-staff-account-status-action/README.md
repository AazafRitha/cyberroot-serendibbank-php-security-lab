# SB-024 — Staff role can freeze accounts despite missing UI control

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-024 — Staff account-status action, management `POST /accounts/status` |
| Severity and rationale | Medium. A plain staff-role account can freeze (and unfreeze) any customer account, an action the staff UI itself does not expose — a function-level authorization gap, not just a cosmetic UI omission. |
| Classification | CWE-862 (Missing Authorization) |
| Affected URL and method | `POST /accounts/status` (management hostname) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://manage.localhost:8082` |
| Test identities | "SB Staff QA" (`jamahiraazafritha+sb014@gmail.com`), self-escalated to role `staff` via the finding-23 technique; four disposable accounts belonging to "SB Customer Three," "Test Customer One," "Test Customer Two," and "SpotCheckXSS34" |
| Status and owner | Confirmed — live-exploited this session, and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** Signed in to `manage.localhost` as a genuine **staff**-role account (not admin), the "Bank accounts" table shows ACCOUNT / CUSTOMER / BALANCE / STATUS columns only — there is no "Freeze account" control and no CONTROL column at all for this role (the admin view, captured earlier in this engagement, has a dedicated control per row). Despite this, submitting `POST /accounts/status` directly with this staff session's own `_csrf` token and `status=frozen` froze four test accounts in a row (`id=123,124,125,126`), each immediately reflected as "Frozen" on reload, with the summary badge updating to "4 frozen." No role elevation or admin session was used for the write — only the already-authenticated staff session.

**Source confirmation:** `ManagementController::updateAccount()` gates the action with only `requireManager()`:
```php
public function updateAccount(): void
{
    $actor = $this->requireManager();
    if ($actor === null || !$this->checkCsrf()) { return; }
    ...
}
```
and `requireManager()` accepts staff, admin, and super_admin identically, with no further narrowing in `updateAccount()` itself:
```php
if (!in_array($user['role'], ['staff', 'admin', 'super_admin'], true)) {
    http_response_code(403);
    ...
}
```
This is a direct contrast with the sibling method `openAccount()` in the same controller, which explicitly restricts to `['admin', 'super_admin']` — showing the role check exists elsewhere in the same file and was simply omitted here.

**Expected behavior:** If account freezing is meant to be an admin-only control (as the staff UI's omission implies), `updateAccount()` should check the actor's role the same way `openAccount()` does, rejecting `staff` with a 403.

**Impact:** Any staff account — a lower-privileged role than admin — can unilaterally freeze or unfreeze any customer's account, bypassing what the UI suggests is an admin-only control. In a real deployment this could let a compromised or malicious staff credential lock out customers from their own accounts with no technical barrier, only a missing UI affordance.

## Reproduction steps

1. Sign in to `manage.localhost` as a staff-role account (not admin). Confirm the "Bank accounts" table has no Freeze/Unfreeze control.
2. Read the session's own `_csrf` token from the page (hidden `_csrf` input or any form on the page).
3. `POST /accounts/status` with `id=<account id>&status=frozen` and that token.
4. Reload the accounts table: the targeted account now shows "Frozen" and the "N frozen" summary badge increments.
5. Restore with the same request using `status=active`.

**Minimal request:**
```
POST /accounts/status HTTP/1.1
Cookie: <staff session, role=staff>
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&id=126&status=frozen

HTTP/1.1 303 See Other
Location: /#accounts
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-024_E-001_staff-view-frozen-accounts_2026-12-16.jpg` | Staff-role "Bank accounts" table (no Freeze/Unfreeze control, no CONTROL column) showing all four test accounts as "Frozen" and a "4 frozen" summary badge, immediately after the staff-session-authenticated `POST /accounts/status` calls. | 2026-12-16, Asia/Colombo |

![E-001](SB-024_E-001_staff-view-frozen-accounts_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `ManagementController::updateAccount()` relies only on `requireManager()` (staff/admin/super_admin) and omits the explicit `['admin', 'super_admin']` role check that `openAccount()` uses elsewhere in the same file.

**Recommended remediation:** Add an explicit role check to `updateAccount()` restricting it to `admin`/`super_admin`, matching the UI's own implication and the pattern already used in `openAccount()`.

**Retest result:** Not tested post-fix. All four test accounts frozen during this test were restored to `active` immediately after capture, confirmed via a fresh page load showing "0 frozen."
