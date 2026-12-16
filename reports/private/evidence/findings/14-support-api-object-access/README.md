# SB-020 — Support request API object access (IDOR)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-020 — Support API object access, `GET /api/v1/support/requests?request_id=` |
| Severity and rationale | High. Any signed-in customer can read any other customer's support request — full message text and case metadata — by guessing a small integer id. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key) / CWE-862 |
| Affected URL and method | `GET /api/v1/support/requests?request_id=` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Signed in as "SB Customer Three" (newly registered); target request id `9`, belonging to "Test Customer Two" |
| Status and owner | Confirmed — live-exploited this session, and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** While signed in as "SB Customer Three" — an ordinary customer with no relationship to the target request — `GET /api/v1/support/requests?request_id=9` returned the full JSON record of a support request actually submitted by "Test Customer Two," including its message body and category.

**Source confirmation:** `ApiController::supportRequest()` runs `WHERE s.id = ? LIMIT 1` with no predicate tying the row to the requesting customer's own id — the same object-access pattern already confirmed for account statements (SB-016) and account-review (SB-019).

**Expected behavior:** The query should also constrain on the authenticated customer's own `customer_id`, returning 404/403 for a request that customer doesn't own.

**Impact:** Any authenticated customer can enumerate small integer ids and read every other customer's support correspondence, including anything they considered private when submitting it through the form.

## Reproduction steps

1. Submit a support request as "customer 2," noting its approximate id range from a request submitted moments earlier under the attacker's own account.
2. Sign in as a different, unrelated customer ("customer 1" / "SB Customer Three").
3. `GET /api/v1/support/requests?request_id=9` using that unrelated customer's session.
4. Response contains customer 2's full request, not an error.

**Minimal request and response:**
```
GET /api/v1/support/requests?request_id=9 HTTP/1.1
Cookie: <SB Customer Three session>

HTTP/1.1 200 OK
{"request":{"id":9,"category":"...","message":"...","customer_id":<Test Customer Two's id>, ...}}
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-020_E-001_cross-customer-request-json_2026-12-16.jpg` | Raw JSON response to `GET /api/v1/support/requests?request_id=9`, fetched while authenticated only as "SB Customer Three," showing another customer's support request content. | 2026-12-16, Asia/Colombo |

![E-001](SB-020_E-001_cross-customer-request-json_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `ApiController::supportRequest()` selects by `request_id` alone with no ownership predicate against the authenticated customer.

**Recommended remediation:** Add `AND s.customer_id = ?` (bound to the authenticated customer's id) to the query, or otherwise verify ownership before returning the record.

**Retest result:** Not tested post-fix.
