# Finding 32 — Transfer source-account object access

## Summary

The transfer flow validates that the destination account belongs to the
signed-in customer, but never validates ownership of the source account. A
signed-in customer can submit any other customer's account ID as the
`from_account` and move money out of it into an account they own. Unlike
findings 30 and 31, this finding writes data — it moves real balance, not
just discloses it.

## Location

- Routes: `POST /transfer` (`app/Controllers/TransferController.php`) and
  `GET /transfer/repeat` (`app/Controllers/BankingController.php`,
  `repeatTransfer()`) — both call the same vulnerable model method.
- Model: `app/Models/Account.php` (`transfer()`)
- CWE: CWE-639 (Authorization Bypass Through User-Controlled Key)

## Severity

Critical on this fictional dataset — unauthorized fund movement between
customers, not merely unauthorized disclosure.

## Steps to reproduce

1. Sign in as customer 1 and open `/transfer`.
2. Note the account IDs normally offered in the form (these are always your
   own, since the dropdown only lists `forCustomer()` results).
3. Using the browser or an intercepting proxy, submit the transfer form with
   `from_account` changed to another customer's account ID, `to_account` set
   to one of your own accounts, and a valid amount — keeping the page's own
   `_csrf` and `request_token` values.
4. Observe the transfer completes: your own account's balance increases,
   and the other customer's account balance decreases by the same amount.
5. Confirm the same works through `/transfer/repeat?from=<other customer's
   account>&to=<your account>&amount=<amount>`, since it reuses the same
   model method.

## Evidence to capture

- The outgoing POST body (with the foreign `from_account` value), the
  resulting redirect and flash message, and a before/after balance query
  for the victim account.
- Note that the currency-match and active-status checks still apply, so the
  source account must be active and share the destination's currency.

## Root cause

`Account::transfer()` locks and validates both accounts by ID alone, then
checks only that the *destination* account's `customer_id` matches the
caller. The debit against the source account carries no `customer_id`
condition, so any existing, active, correct-currency account can serve as
the source.

## Automated check

`python tests/smoke.py` signs in as a disposable customer, transfers from
the seeded customer 2's account into the signed-in customer's own account,
and asserts the victim account's balance dropped by the transferred amount.

## Related findings

Same object-reference pattern as findings 30, 31, and 33, but the first of
the four with a write/financial impact rather than read-only disclosure.
Distinct from finding 17 (quick-transfer amount direction), which is a
sign-handling bug between a customer's own two accounts, not a cross-
customer object-reference issue.
