# SB-018 — Application workflow status tampering

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-018 — Application workflow tampering, `POST /apply/account` (and `/apply/card`) |
| Severity and rationale | Medium. A customer can mark their own application as already "reviewed," skipping the intended staff review queue. |
| Classification | CWE-840 (Business Logic Errors) / CWE-20 (Improper Input Validation) |
| Affected URL and method | `POST /apply/account` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Signed in as "Test Customer Two" |
| Status and owner | Confirmed — live-exploited this session, and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** Submitting an account application normally (`product=Fixed deposit` / `Everyday Plus`, no `status` field) results in a dashboard entry showing "Pending." Submitting an otherwise-identical application with an added `status=reviewed` field (`product=Regular savings`) results in a dashboard entry that immediately shows "Reviewed" — with no staff involvement at all.

**Source confirmation:** `ApplicationController::submit()`:
```php
$status = 'pending';
if (in_array($_POST['status'] ?? null, ['pending', 'reviewed'], true)) {
    $status = $_POST['status'];
}
(new Portal(...))->createApplication(..., $status);
```
The handler explicitly allowlists `'reviewed'` as a value the *customer's own request* may set.

**Expected behavior:** `status` should never be read from the customer-submitted request; every new application should be created as `pending` and only transitioned to `reviewed` by an authorized staff/admin action (see also SB-019, which shows the review API has its own, separate authorization gap).

**Impact:** Lets a customer bypass the manual review step entirely for their own application. Combined with SB-019, there is effectively no working trust boundary around the application review workflow for a customer willing to tamper with either request.

## Reproduction steps

1. Sign in as a customer.
2. `POST /apply/account` with `product=Everyday Plus`, no `status` field → dashboard shows "Pending."
3. `POST /apply/account` with `product=Regular savings` and an added `status=reviewed` field → dashboard shows "Reviewed" immediately.

**Minimal request and response:**
```
POST /apply/account HTTP/1.1
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&product=Regular+savings&notes=...&status=reviewed

HTTP/1.1 303 See Other
Location: /dashboard
... dashboard then shows "Regular savings — Reviewed"
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-018_E-001_pending-vs-reviewed-contrast_2026-12-16.jpg` | Dashboard showing "Everyday Plus" (submitted with no `status` field) as Pending next to "Fixed deposit" and "Regular savings" (both submitted with a tampered `status` field) as Reviewed. | 2026-12-16, Asia/Colombo |

![E-001](SB-018_E-001_pending-vs-reviewed-contrast_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** As shown above — `$_POST['status']` is trusted directly against an allowlist that includes the privileged value.

**Recommended remediation:** Remove the `status` branch entirely from `ApplicationController::submit()`; always create new applications as `pending`.

**Retest result:** Not tested post-fix.
