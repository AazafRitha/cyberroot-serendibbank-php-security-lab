# SB-027 — GET-driven transfer changes account balances

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-027 — GET-driven transfer, `GET /transfer/repeat` |
| Severity and rationale | High. A plain, safe-method HTTP GET request performs a real funds transfer between the authenticated customer's own accounts — violating the expectation that GET requests are side-effect-free, making the action vulnerable to CSRF via a simple link/image/prefetch and to being cached, logged, or replayed by intermediaries. |
| Classification | CWE-352 (Cross-Site Request Forgery) / CWE-841 (Improper Enforcement of Behavioral Workflow — unsafe HTTP method for a state change) |
| Affected URL and method | `GET /transfer/repeat?from=&to=&amount=` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | "SB Customer Four," two of her own accounts (Everyday id 127, Savings id 128) |
| Status and owner | Confirmed — live-exploited this session; balances restored afterward |

## Summary and expected behavior

**Observed behavior:** Simply navigating the browser (a plain `GET`, no form submission, no CSRF token) to `http://127.0.0.1:8082/transfer/repeat?from=128&to=127&amount=100.00` completed a real transfer: the dashboard showed a green "Transfer completed. Reference SBD66441A63577A46A." banner, and the two accounts' balances changed by exactly LKR 100.00 in the expected direction (Everyday: -500.00 → -400.00; Savings: 500.00 → 400.00).

**Source confirmation:** `BankingController::repeatTransfer()` reads `from`, `to`, and `amount` from `$_GET` and calls `Account::transfer()` directly inside the GET handler — there is no CSRF token check anywhere in this method (contrast with `TransferController::submit()`, the POST-based transfer form, which does verify a CSRF token):
```php
public function repeatTransfer(): void
{
    $user = Auth::requireRole('customer');
    ...
    $from = filter_var($_GET['from'] ?? null, FILTER_VALIDATE_INT);
    $to = filter_var($_GET['to'] ?? null, FILTER_VALIDATE_INT);
    $amount = $_GET['amount'] ?? null;
    ...
    $reference = (new Account(Database::connect()))->transfer((int) $user['customer_id'], $from, $to, $amount, bin2hex(random_bytes(32)));
    ...
}
```

**Expected behavior:** A state-changing action like a funds transfer should only ever be performed via a non-idempotent HTTP method (POST) with CSRF protection, never via a bare GET with no token requirement.

**Impact:** Because the request is a simple GET with no CSRF token, it can be triggered cross-site by an `<img>` tag, a `<link rel="prefetch">`, a redirect chain, or any other context that causes a browser to issue a GET while the victim holds an authenticated SerendibBank session — moving money between the victim's own accounts without their consent or knowledge, and potentially being pre-fetched or re-executed by browsers, proxies, antivirus link-scanners, or crawlers that follow links.

## Reproduction steps

1. Sign in as a customer with at least two of their own accounts.
2. Note the account ids and a workable transfer amount for the "repeat transfer" shortcut shown on the dashboard, or construct the URL directly.
3. Simply navigate to `GET /transfer/repeat?from=<id>&to=<id>&amount=<amt>` (no form, no CSRF token, no confirmation step).
4. The dashboard immediately shows "Transfer completed" and the two balances have moved by the requested amount.

**Minimal request:**
```
GET /transfer/repeat?from=128&to=127&amount=100.00 HTTP/1.1
Cookie: <customer session>

HTTP/1.1 303 See Other
Location: /dashboard
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-027_E-001_get-transfer-completed-banner_2026-12-16.jpg` | Dashboard showing the "Transfer completed. Reference SBD66441A63577A46A." success banner immediately after a plain GET navigation to `/transfer/repeat`. | 2026-12-16, Asia/Colombo |
| E-002 | `SB-027_E-002_balances-changed-after-get_2026-12-16.jpg` | Both account balances changed by exactly the requested LKR 100.00, confirming the GET request performed a real funds movement. | 2026-12-16, Asia/Colombo |

![E-001](SB-027_E-001_get-transfer-completed-banner_2026-12-16.jpg)

![E-002](SB-027_E-002_balances-changed-after-get_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `BankingController::repeatTransfer()` is wired to a `GET` route and performs the transfer directly, with no CSRF token check, unlike the equivalent POST-based transfer flow.

**Recommended remediation:** Change the route to `POST` (or require a CSRF-protected confirmation step before executing), matching the protection already present on `TransferController::submit()`.

**Retest result:** Not tested post-fix. Both test accounts were restored to LKR 0.00 immediately after capture.
