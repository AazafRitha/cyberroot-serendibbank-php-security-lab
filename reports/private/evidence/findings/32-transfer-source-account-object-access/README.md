# SB-007 — Transfer source-account object access (IDOR, write-impact)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-007 — Transfer source-account object access, `POST /transfer` |
| Severity and rationale | Critical. Unlike SB-005 and SB-006, this is not read-only: it moves real money out of another customer's account into the attacker's own, with no ownership check on the source account. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key) |
| Affected URL and method | `POST /transfer` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Attacker: disposable registered customer "Test Customer One", account 123 (account number `274342211167`). Victim: seeded account 3, held by "Madhavi Fernando" (account number `281700000014`) |
| Status and owner | Confirmed — live-exploited this session against the real running application, with a real balance change |

## Summary and expected behavior

**Observed behavior:** Signed in as the attacker, submitting the transfer form with `from_account` set to the victim's account ID (not one the attacker owns), `to_account` set to the attacker's own account, and a valid amount completes the transfer. The victim's balance drops by exactly that amount and the attacker's balance rises by the same amount.

**Expected behavior:** The transfer should fail unless the account named in `from_account` belongs to the signed-in customer. The application already enforces this correctly for `to_account` (it rejects crediting an account you don't own) but not for `from_account`.

**Impact:** Any signed-in customer can drain any other customer's account into their own, in any amount up to the victim's balance, with no ownership check at all on the debited account. This is a direct, unauthenticated-to-the-victim financial-loss finding.

## Reproduction steps

1. Sign in as the attacker ("Test Customer One").
2. Open `/transfer` to obtain a valid `_csrf` token and `request_token`.
3. Submit `POST /transfer` with `from_account=3` (the victim's account, not the attacker's), `to_account=123` (the attacker's own account), `amount=1000.00`, and the tokens from step 2.
4. Observed: HTTP 200, redirected to `/dashboard`, with "Transfer completed." The victim's account balance fell from LKR 92,000.00 to LKR 91,000.00; the attacker's account balance rose from LKR 0.00 to LKR 1,000.00.
5. Evidence E-001 and E-002, captured later in the same engagement, show the resulting balances still in that post-transfer state.

**Minimal request and response:**
```
POST /transfer HTTP/1.1
Cookie: <signed-in attacker's session>
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&request_token=<token>&from_account=3&to_account=123&amount=1000.00

HTTP/1.1 302 Found
Location: /dashboard
... "Transfer completed." ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-007_E-001_victim-balance-after_2026-12-16.jpg` | Victim account 3's balance sits at LKR 91,000.00 — LKR 1,000 below its original seeded balance of LKR 92,000.00. | 2026-12-16, Asia/Colombo |
| E-002 | `SB-007_E-002_attacker-balance-after_2026-12-16.jpg` | Attacker account 123 ("Test Customer One") holds exactly LKR 1,000.00 — the amount debited from the victim. | 2026-12-16, Asia/Colombo |

![E-001](SB-007_E-001_victim-balance-after_2026-12-16.jpg)

![E-002](SB-007_E-002_attacker-balance-after_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `Account::transfer()` validates that the destination account belongs to the caller but performs no equivalent ownership check on the source account before debiting it.

**Recommended remediation:** Scope the source-account lock and debit query to the signed-in customer's own accounts, exactly as is already done for the destination account.

**Cleanup:** Not reversed. The LKR 1,000 moved from account 3 to account 123 remains in that state on this local Docker stack as of this report; restore it with a direct database update or `docker compose down -v` before any further balance-sensitive testing, per the project's own reset guidance.

**Retest result:** Not tested post-fix.
