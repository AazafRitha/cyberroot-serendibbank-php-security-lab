# Finding 31 — Account details object access

## Summary

The account details page looks up an account purely by its numeric `id`
query parameter. It confirms the account exists but never confirms that it
belongs to the signed-in customer, so any signed-in customer can view
another customer's full name, login email, complete account number,
balance, and status.

## Location

- Route: `GET /account`
- Controller: `app/Controllers/BankingController.php` (`account()`)
- View: `app/Views/account-details.php`
- CWE: CWE-639 (Authorization Bypass Through User-Controlled Key)

## Severity

High — discloses a full, unmasked account number and the holder's login
email, which the dashboard and statement views normally mask or omit.

## Steps to reproduce

1. Sign in as any customer and open one of your own account cards'
   **Account details** link (`/account?id=<your own account id>`).
2. Note the account ID in the URL, then change it to another valid account
   ID belonging to a different customer (for example the next sequential
   ID).
3. Observe the page renders that other customer's name, login email (where
   a login exists), full account number, account type, balance, and status.
4. Try an account ID that does not exist and confirm the app returns 404.

## Evidence to capture

- Side-by-side requests for your own account and the overridden one, with
  the unmasked account number and email visible in the second response.
- The signed-in session cookie, unchanged across both requests.

## Root cause

The query in `BankingController::account()` joins `accounts` to `customers`
and selects by `accounts.id` alone — there is no `customer_id = ?` clause
tying the lookup back to the authenticated session's own customer.

## Automated check

`python tests/smoke.py` signs in as a disposable customer and asserts that
`/account?id=3` (the seeded customer 2's account) returns customer 2's name
and account number.

## Related findings

Same root cause class as finding 30 (`/dashboard?customer=`) on a different
endpoint, and the same pattern used across findings 5 and 13.
