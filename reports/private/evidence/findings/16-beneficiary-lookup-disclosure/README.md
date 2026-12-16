# SB-004 — Unauthenticated beneficiary lookup disclosure

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-004 — Beneficiary lookup disclosure, `/api/v1/beneficiaries/lookup?account_number=` |
| Severity and rationale | High. No authentication of any kind is required, and the response includes balance and internal identifiers, not just a display name. |
| Classification | CWE-200 (Exposure of Sensitive Information); OWASP API Security Top 10 — Broken Object Property Level Authorization |
| Affected URL and method | `GET /api/v1/beneficiaries/lookup?account_number=` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | None used — endpoint requires no session |
| Status and owner | Confirmed — live-tested this session against the real running application; `ApiController::beneficiaryLookup()` was also read directly and contains no authentication or session check |

## Summary and expected behavior

**Observed behavior:** Submitting any seeded account number to this endpoint, with no session cookie or prior sign-in, returns the account holder's full name, account type, currency, live balance, and internal customer ID.

**Expected behavior:** This lookup should require the requester to be signed in and should return only what is needed to confirm a transfer recipient (for example, holder name and account type), not balance or internal IDs.

**Impact:** Anyone who can guess or enumerate a SerendibBank account number — account numbers in this dataset are sequential, not random — can pull that customer's name, email-linked account, live balance, and internal customer ID with no login at all.

## Reproduction steps

1. With no prior sign-in, request `/api/v1/beneficiaries/lookup?account_number=281700000014` (a real seeded account number).
2. Observed: HTTP 200 with a full JSON body including balance and customer ID. (Evidence E-001.)
3. Code review of `app/Controllers/ApiController.php`'s `beneficiaryLookup()` method confirms it performs no authentication check before querying and returning the record.

**Minimal request and response:**
```
GET /api/v1/beneficiaries/lookup?account_number=281700000014 HTTP/1.1

HTTP/1.1 200 OK
Content-Type: application/json

{"beneficiary":{"id":3,"account_number":"281700000014","account_type":"Everyday account","currency":"LKR","balance":"91000.00","customer_id":2,"account_holder":"Madhavi Fernando"}}
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-004_E-001_api-response_2026-12-16.jpg` | Raw JSON response to an unauthenticated lookup, showing balance, customer ID, and account holder name. | 2026-12-16, Asia/Colombo |

![E-001](SB-004_E-001_api-response_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `ApiController::beneficiaryLookup()` has no `Auth::user()` check and returns the full account row rather than a minimal subset of fields.

**Recommended remediation:** Require an authenticated session, and return only the fields actually needed to confirm a transfer recipient (holder name and account type) — never balance or internal customer ID.

**Cleanup:** None — this check only performed a read-only GET request; no account state changed.

**Retest result:** Not tested post-fix.
