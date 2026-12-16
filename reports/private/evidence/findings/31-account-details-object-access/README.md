# SB-006 — Account details object access (IDOR)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-006 — Account details object access, `/account?id=` |
| Severity and rationale | High. Any signed-in customer can view another customer's account holder name, login email, full account number, live balance, and status by changing one query parameter. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key); same root cause class as SB-005 and the account-activity API finding, on a different endpoint. OWASP WSTG-ATHZ-04 |
| Affected URL and method | `GET /account?id=` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | A disposable registered test customer, viewing seeded account ID 3 (held by Madhavi Fernando) |
| Status and owner | Confirmed — live-tested this session against the real running application |

## Summary and expected behavior

**Observed behavior:** Signed in as the disposable test customer, requesting `/account?id=3` returns full account details for an account that belongs to a different customer: holder name, login email, account number, live balance, and status.

**Expected behavior:** The account-details page should confirm the requested account belongs to the signed-in customer before returning any details, not merely confirm the account exists.

**Impact:** Any signed-in customer can read the full account record — including the exact live balance and account number — of any other customer by iterating the `id` parameter.

## Reproduction steps

1. Sign in as a test customer.
2. Request `/account?id=3`.
3. Observed: the page shows account holder "Madhavi Fernando", email `madhavi.fernando14@members.serendibbank.test`, account number `281700000014`, balance LKR 91,000.00, status Active — none of which belongs to the signed-in test account. (Evidence E-001.)

**Minimal request and response:**
```
GET /account?id=3 HTTP/1.1
Cookie: <signed-in test customer's session>

HTTP/1.1 200 OK
... Madhavi Fernando ... madhavi.fernando14@members.serendibbank.test ... 281700000014 ... LKR 91000.00 ... Active ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-006_E-001_account-id-3_2026-12-16.jpg` | A different signed-in customer's account-details page renders account 3's full holder name, email, account number, and balance. | 2026-12-16, Asia/Colombo |

![E-001](SB-006_E-001_account-id-3_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** The account-details controller checks that the requested account exists but never checks that it belongs to the signed-in customer.

**Recommended remediation:** Scope the lookup query to the signed-in customer's own accounts (`WHERE id = ? AND customer_id = ?`), returning not-found for any other account ID.

**Cleanup:** None — this check only read another customer's account details; no data was changed.

**Retest result:** Not tested post-fix.
