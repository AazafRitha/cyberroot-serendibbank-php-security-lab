# SB-005 — Dashboard object access (IDOR)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-005 — Dashboard object access, `/dashboard?customer=` |
| Severity and rationale | High. Any signed-in customer can view another customer's full dashboard — name, accounts, balances, recent transactions, applications, and support requests — by changing one query parameter. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key); OWASP WSTG-ATHZ-04 |
| Affected URL and method | `GET /dashboard?customer=` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | A disposable registered test customer (display name `SpotCheckXSS34`), viewing seeded customer ID 1 (Nadeesha Perera) |
| Status and owner | Confirmed — live-tested this session against the real running application |

## Summary and expected behavior

**Observed behavior:** Signed in as the disposable test customer, requesting `/dashboard?customer=1` returns Nadeesha Perera's own dashboard — her name, account count, and the full account-overview layout — despite the session belonging to a different customer.

**Expected behavior:** The dashboard should always render data for the customer ID bound to the current session, ignoring any `customer` query parameter from an unprivileged request.

**Impact:** Any signed-in customer can browse every other customer's account summary, balances, and recent activity simply by iterating the `customer` parameter.

## Reproduction steps

1. Sign in as a test customer (here, the disposable account used for SB-008 below).
2. Request `/dashboard?customer=1`.
3. Observed: the page renders "Welcome, Nadeesha Perera." with her account count, not the signed-in test account's own name. (Evidence E-001.)

**Minimal request and response:**
```
GET /dashboard?customer=1 HTTP/1.1
Cookie: <signed-in test customer's session>

HTTP/1.1 200 OK
... <h1>Welcome, Nadeesha Perera.</h1> ... <span class="status-pill">2 accounts</span> ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-005_E-001_dashboard-customer-1_2026-12-16.jpg` | A different signed-in customer's dashboard renders customer ID 1's name and account count. | 2026-12-16, Asia/Colombo |

![E-001](SB-005_E-001_dashboard-customer-1_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `DashboardController` uses the `customer` query value to look up the dashboard owner instead of the customer ID bound to the session.

**Recommended remediation:** Always resolve the dashboard subject from the authenticated session; ignore or reject a `customer` parameter from a request that isn't staff/admin.

**Cleanup:** None — this check only read another customer's dashboard; no data was changed.

**Retest result:** Not tested post-fix.
