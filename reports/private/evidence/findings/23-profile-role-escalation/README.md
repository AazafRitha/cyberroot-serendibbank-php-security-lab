# SB-009 — Profile role escalation (customer to admin)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-009 — Profile role escalation, `POST /settings/profile` |
| Severity and rationale | Critical. A customer with no privileged credentials at all can grant themselves full Admin access to the management workspace — not just staff-level access. |
| Classification | CWE-862 (Missing Authorization) / CWE-269 (Improper Privilege Management); OWASP WSTG-ATHZ-03 |
| Affected URL and method | `POST /settings/profile` (customer hostname) → session then honored on `manage.localhost` (same application, separate hostname) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` / `http://manage.localhost:8082` |
| Test identities | A disposable registered customer (originally used for SB-008), display name later changed to "QA Verify Finding23" |
| Status and owner | Confirmed — live-exploited this session, reaching full Admin access, beyond the Staff level the documented finding describes |

## Summary and expected behavior

**Observed behavior:** Signed in as an ordinary customer, submitting the profile-update form with an added `role=admin` field (not present anywhere in the legitimate form) changes the account's role in the database. Signing into the separate management hostname with the same credentials then grants full Admin access: the management workspace's own "People & permissions" directory lists the account with role "Admin", and its dashboard shows the "ADMIN" badge.

**Expected behavior:** `role` should never be an attacker-controlled field on this endpoint. The server should only ever update the fields actually shown on the profile form (name, email), and role changes should require a separate, properly authorized administrative action.

**Impact:** Any customer can grant themselves Admin access to the entire management workspace — customer records, account balances, the ability to freeze/unfreeze accounts, transaction review, and (per the People & permissions page) visibility into every other user's role and access state. This is a complete authorization-boundary failure between the public customer site and the internal banking operations tooling.

## Reproduction steps

1. Sign in as any ordinary customer.
2. Load `/settings` to obtain a valid `_csrf` token.
3. Submit `POST /settings/profile` with the normal `display_name` and `email` fields, plus an added `role=admin` field.
4. The server accepts the update with no error.
5. Sign into `http://manage.localhost:8082/login` with the same email and password (separate hostname, separate session, same underlying account).
6. Observed: the management workspace loads normally, shows an "ADMIN" badge next to the account name, and the "People & permissions" page lists this account's role as "Admin" among the bank's real staff and admin users. (Evidence E-001, E-002.)

**Minimal request and response:**
```
POST /settings/profile HTTP/1.1
Cookie: <signed-in customer's session, customer hostname>
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&display_name=QA+Verify+Finding23&email=<account email>&role=admin

HTTP/1.1 302 Found
```
```
GET /#users HTTP/1.1
Cookie: <same account's session, manage.localhost>

HTTP/1.1 200 OK
... QA Verify Finding23 ... Admin ... 1 ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-009_E-001_management-workspace-admin-badge_2026-12-16.jpg` | The management workspace dashboard shows an "ADMIN" badge for this originally-customer account. | 2026-12-16, Asia/Colombo |
| E-002 | `SB-009_E-002_user-directory-admin-role_2026-12-16.jpg` | The "People & permissions" directory lists this account's role as "Admin" among 75 total users. | 2026-12-16, Asia/Colombo |

![E-001](SB-009_E-001_management-workspace-admin-badge_2026-12-16.jpg)

![E-002](SB-009_E-002_user-directory-admin-role_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `SettingsController::saveProfile()` writes a client-supplied `role` field to the `users` table with no allowlist of updatable fields and no check that the caller is authorized to change roles.

**Recommended remediation:** Only ever update `display_name` and `email` from this endpoint. Role changes should go through a separate, admin-only endpoint that itself requires the acting user to already hold sufficient privilege, with an audit log entry.

**Cleanup:** This account's role should be reset to `customer` directly in the database (it can no longer reach its own `/settings/profile` page to self-correct, since that page now requires role `customer`). Not yet reverted as of this report.

**Retest result:** Not tested post-fix.
