# SB-026 — Quick transfer amount-direction reversal (negative amount)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-026 — Quick transfer amount direction, `POST /api/v1/transfers/quick` |
| Severity and rationale | Critical. A customer can move balance between their own accounts with the debit/credit direction reversed and with no floor on the resulting balance — a direct funds-integrity violation, not merely a logic quirk. |
| Classification | CWE-840 (Business Logic Errors) / CWE-20 (Improper Input Validation — sign not restricted) |
| Affected URL and method | `POST /api/v1/transfers/quick` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | "SB Customer Four" (freshly registered), two of her own accounts: Everyday (id 127) and Savings (id 128, opened via the admin `/accounts/open` action for this test), both starting at LKR 0.00 |
| Status and owner | Confirmed — live-exploited this session, and confirmed at the source level; balances restored to LKR 0.00 afterward |

## Summary and expected behavior

**Observed behavior:** `POST /api/v1/transfers/quick` with `{"from_account":128,"to_account":127,"amount":"-500"}`, submitted by a customer whose accounts 127 and 128 both held LKR 0.00, returned `200 {"reference":"...","status":"completed"}`. Immediately afterward: account 127 ("to") showed **LKR -500.00** and account 128 ("from") showed **LKR 500.00** — the "from" account gained money for free and the "to" account was driven negative, the reverse of what the field names imply, with no requirement that either account held any funds beforehand.

**Source confirmation:** `Account::quickTransfer()`'s debit statement is:
```php
$debit = $this->pdo->prepare('UPDATE accounts SET balance = balance - ? WHERE id = ? AND balance >= ?');
$debit->execute([$amount, $fromId, $amount]);
```
With `$amount = -500`, this becomes `balance - (-500)` (i.e. **+500** to the "from" account) guarded by `balance >= -500`, which is true for any non-negative starting balance — the check that is supposed to prevent overdraft is trivially satisfied by a negative amount. The matching credit statement:
```php
$credit = $this->pdo->prepare('UPDATE accounts SET balance = balance + ? WHERE id = ?');
$credit->execute([$amount, $toId]);
```
applies `balance + (-500)` to the "to" account with **no floor check at all**, so it can go negative without limit. The validation only rejects `amount === 0.0` and `abs(amount) > 1000000` — a negative value within range passes:
```php
if (!$from || !$to || $from === $to || !is_string($amount) ||
    !preg_match('/^-?\d{1,7}(?:\.\d{1,2})?$/D', $amount) ||
    (float) $amount === 0.0 || abs((float) $amount) > 1000000) { ... }
```
Finally, the stored ledger record always normalizes to a positive figure, masking the direction of what actually happened:
```php
$record->execute([..., number_format(abs((float) $amount), 2, '.', ''), ...]);
```

**Expected behavior:** The endpoint should reject a negative `amount` outright (transfers should only accept positive values with direction expressed by which account is `from` vs `to`), and the credit side should never be allowed to push a balance negative.

**Impact:** Any customer can fabricate funds in one of their own accounts while driving the other negative, entirely for free, using only a JSON API call — no minimum balance, no prior funding, and no staff/admin involvement required. The transfer ledger's recorded amount is always positive, which would obscure this specific abuse pattern from a naive audit of the `transfers` table alone (the real giveaway is in `transactions`, where the signed amounts are preserved).

## Reproduction steps

1. As a customer with two of their own accounts (A and B), both at LKR 0.00.
2. `POST /api/v1/transfers/quick` with `Content-Type: application/json` and body `{"from_account": B, "to_account": A, "amount": "-500"}`.
3. Response: `200 {"reference":"...","status":"completed"}`.
4. Reload the dashboard: account A (the "to" account) now shows **LKR -500.00**; account B (the "from" account) now shows **LKR 500.00**.

**Minimal request and response:**
```
POST /api/v1/transfers/quick HTTP/1.1
Cookie: <customer session>
Content-Type: application/json

{"from_account":128,"to_account":127,"amount":"-500"}

HTTP/1.1 200 OK
{"reference":"SBQDE6BED9D0EDD10D9","status":"completed"}
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-026_E-001_reversed-direction-negative-balance_2026-12-16.jpg` | Dashboard showing Everyday account at LKR -500.00 and Savings account at LKR 500.00, both starting at LKR 0.00, after one negative-amount quick transfer. | 2026-12-16, Asia/Colombo |

![E-001](SB-026_E-001_reversed-direction-negative-balance_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `quickTransfer()` accepts a signed `amount` and applies it directly to both the debit guard (`balance >= ?`) and the credit update (`balance + ?`), so a negative value inverts both operations and bypasses the overdraft guard entirely.

**Recommended remediation:** Require `amount > 0` at validation (reject negative and zero), and add an explicit non-negative floor check on the destination balance as defense in depth, independent of the sign of the input.

**Retest result:** Not tested post-fix. Both test accounts were restored to LKR 0.00 immediately after capture via a corrective positive-amount transfer.
