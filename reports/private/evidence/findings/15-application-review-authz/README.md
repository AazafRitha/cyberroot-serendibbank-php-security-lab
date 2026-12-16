# SB-019 — Application review function-level authorization bypass

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-019 — Application API function authorization, `POST /api/v1/applications/review` |
| Severity and rationale | High. A plain customer — no staff or admin role at all — can mark any pending application as reviewed via the staff-intended review API. |
| Classification | CWE-862 (Missing Authorization) |
| Affected URL and method | `POST /api/v1/applications/review` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Signed in as "Test Customer Two"; application id `6` (the customer's own "Fixed deposit" application, submitted moments earlier as `pending`) |
| Status and owner | Confirmed — live-exploited this session, and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** Signed in as an ordinary customer, `POST /api/v1/applications/review` with JSON body `{"application_id": 6}` (application 6 was this same customer's own "Fixed deposit" application, in `pending` status) returned `{"application_id":6,"status":"reviewed"}`, and the dashboard immediately showed that application's status flip from "Pending" to "Reviewed."

**Source confirmation:** `ApiController::reviewApplication()` requires only `$this->customer()` — any signed-in customer — with no staff/admin role check:
```php
public function reviewApplication(): void
{
    $user = $this->customer();
    if ($user === null) { return; }
    ...
    $updated = (new Portal(Database::connect()))->reviewApplication($id, (int) $user['id']);
    ...
}
```
And `Portal::reviewApplication()` itself has no ownership or role predicate either — it updates *any* application id whose status is currently `pending`, regardless of who owns it or who is calling:
```php
"UPDATE applications SET status = 'reviewed', reviewed_at = UTC_TIMESTAMP(), reviewed_by = ?
 WHERE id = ? AND status = 'pending'"
```

**Expected behavior:** This endpoint should require a staff or admin role, and should record `reviewed_by` as a genuine staff user id — not accept any authenticated customer, let alone let a customer "review" their own (or anyone else's) application.

**Impact:** Combined with SB-018, this means the entire application-review trust boundary is absent end to end: a customer can both submit an application as pre-reviewed (SB-018) and, separately, flip any other pending application (their own or, by iterating `application_id`, potentially another customer's) to reviewed using an API that should be staff-only (SB-019). Because there is also no ownership check on `application_id`, this is a second, independent object-access/authorization gap on top of the missing role check.

## Reproduction steps

1. Sign in as a customer; submit a normal application (no `status` tampering) → dashboard shows it as "Pending," internal id discovered by brute-forcing small integers against the review endpoint (id `6` in this test).
2. `POST /api/v1/applications/review` with `Content-Type: application/json` and body `{"application_id": 6}`, using the same ordinary customer session (no staff/admin role).
3. Response: `{"application_id":6,"status":"reviewed"}`. Dashboard confirms the application now shows "Reviewed."

**Minimal request and response:**
```
POST /api/v1/applications/review HTTP/1.1
Cookie: <ordinary customer session>
Content-Type: application/json

{"application_id":6}

HTTP/1.1 200 OK
{"application_id":6,"status":"reviewed"}
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-002 | `SB-019_E-002_dashboard-both-reviewed_2026-12-16.jpg` | "Fixed deposit" (submitted as plain `pending`) now shows "Reviewed" after the customer-role API call, alongside "Regular savings" (reviewed via the separate SB-018 tampering) — only the freshly-submitted "Everyday Plus" stays "Pending" as the control. | 2026-12-16, Asia/Colombo |

![E-002](SB-019_E-002_dashboard-both-reviewed_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `ApiController::reviewApplication()` checks only that the caller is an authenticated customer, not that they hold a staff/admin role; `Portal::reviewApplication()` adds no ownership check either.

**Recommended remediation:** Require a staff or admin role (e.g. `Auth::requireRole('staff')` or an explicit role-in-array check) before calling `reviewApplication()`; additionally consider whether a customer should ever be able to influence their own application's review state at all.

**Retest result:** Not tested post-fix.
