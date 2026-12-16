# SB-017 — Account activity API object access

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-017 — Account activity API object access, `GET /api/v1/accounts/transactions?account_id=` |
| Severity and rationale | High. The JSON API equivalent of SB-016: full account metadata and transaction history for any account id, to any signed-in customer. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key) |
| Affected URL and method | `GET /api/v1/accounts/transactions?account_id=` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Signed in as "Test Customer Two"; requested seeded account id `3` (Madhavi Fernando) |
| Status and owner | Confirmed — live-exploited this session, and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** Signed in as "Test Customer Two," `GET /api/v1/accounts/transactions?account_id=3` returns account 3's full record — id, account number, type, currency, balance, account holder name — and its 50 most recent transactions, none of which belong to the caller.

**Source confirmation:** `ApiController::accountTransactions()` requires only that the caller be signed in as *some* customer (`$this->customer()`), then runs:
```php
$statement = $pdo->prepare(
    'SELECT a.id, a.account_number, a.account_type, a.currency, a.balance,
            c.display_name AS account_holder
     FROM accounts a JOIN customers c ON c.id = a.customer_id WHERE a.id = ? LIMIT 1'
);
$statement->execute([$accountId]);
```
There is no `customer_id = ?` clause tying the lookup to the authenticated user at all.

**Expected behavior:** The query should filter on the account belonging to the authenticated customer, e.g. `WHERE a.id = ? AND a.customer_id = ?`.

**Impact:** Confirms the same object-access gap found via the UI (SB-016) exists identically in the JSON API, and is trivial to automate/enumerate across all account ids.

## Reproduction steps

1. Sign in as any customer.
2. `GET /api/v1/accounts/transactions?account_id=3`.
3. Response is `200 OK` with account 3's full metadata and transaction list.

**Minimal request and response:**
```
GET /api/v1/accounts/transactions?account_id=3 HTTP/1.1
Cookie: <Test Customer Two's session>

HTTP/1.1 200 OK
{"account":{"id":3,"account_number":"281700000014","account_type":"Everyday account",
"currency":"LKR","balance":"91000.00","account_holder":"Madhavi Fernando"},
"transactions":[{"id":227,...},{"id":6,...}]}
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-017_E-001_other-customer-api-json_2026-12-16.jpg` | The raw JSON response for `account_id=3`, returned to "Test Customer Two"'s session. | 2026-12-16, Asia/Colombo |

![E-001](SB-017_E-001_other-customer-api-json_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `ApiController::accountTransactions()`'s SQL has no ownership predicate, as shown above.

**Recommended remediation:** Add `AND a.customer_id = :customer_id` (bound to the authenticated user's own customer id) to both the account lookup and the transactions query.

**Retest result:** Not tested post-fix.
