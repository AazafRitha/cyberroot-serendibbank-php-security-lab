# SB-016 — Statement object access

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-016 — Statement object access, `GET /statement?account=` |
| Severity and rationale | High. A signed-in customer can read any other customer's full statement and running balance by changing one query parameter. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key) |
| Affected URL and method | `GET /statement?account=` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Signed in as "Test Customer Two" (`jamahiraazafritha@gmail.com`); requested seeded account id `3` (Madhavi Fernando, account `281700000014`) |
| Status and owner | Confirmed — live-exploited this session |

## Summary and expected behavior

**Observed behavior:** Signed in as "Test Customer Two" (who owns only account id 124), `GET /statement?account=3` returns account id 3's full statement: holder name "Madhavi Fernando", account number `281700000014`, balance LKR 91,000.00, and two transaction rows (a transfer and a salary payment).

**Expected behavior:** The statement page should verify the requested `account` id belongs to the signed-in customer before rendering it, returning 403/404 otherwise.

**Impact:** Any authenticated customer can read any other customer's account balance and full transaction history by iterating the `account` query parameter — the same root-cause class as findings 30/31 (dashboard/account-details object access) and 13 (the API equivalent of this same page).

## Reproduction steps

1. Sign in as any customer (e.g. "Test Customer Two").
2. `GET /statement?account=3` (an account belonging to a different, unrelated seeded customer).
3. The response renders "Everyday account statement" for "Madhavi Fernando · 281700000014", balance LKR 91,000.00, with her two most recent transactions.

**Minimal request and response:**
```
GET /statement?account=3 HTTP/1.1
Cookie: <Test Customer Two's session>

HTTP/1.1 200 OK
... Account holder: Madhavi Fernando · 281700000014 ... LKR 91000.00
... Transfer to ••••1167  LKR -1000.00 ... Salary payment  LKR 98000.00
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-016_E-001_other-customer-statement_2026-12-16.jpg` | Signed in as "Test Customer Two," `/statement?account=3` renders Madhavi Fernando's statement and balance. | 2026-12-16, Asia/Colombo |

![E-001](SB-016_E-001_other-customer-statement_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** The statement query selects by `account` id alone with no `WHERE customer_id = ?` (or equivalent ownership) clause.

**Recommended remediation:** Join through the signed-in customer's own id in the account lookup, or verify the returned account's `customer_id` matches the session before rendering.

**Retest result:** Not tested post-fix.
