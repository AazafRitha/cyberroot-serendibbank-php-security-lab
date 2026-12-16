# Finding 30 — Dashboard object access

## Summary

The customer dashboard accepts a `customer` query parameter and uses it, when
present, in place of the customer ID bound to the signed-in session. Any
signed-in customer can view another customer's name, accounts, balances,
recent transactions, applications, and support requests by changing a number
in the URL.

## Location

- Route: `GET /dashboard`
- Controller: `app/Controllers/DashboardController.php`
- CWE: CWE-639 (Authorization Bypass Through User-Controlled Key)

## Severity

High — full read access to another customer's account overview, with no
write impact.

## Steps to reproduce

1. Sign in as any customer (for example customer 1).
2. Open `/dashboard` and confirm it shows your own name and accounts.
3. Change the URL to `/dashboard?customer=2` (or any other valid customer ID).
4. Observe that the page now shows customer 2's name, accounts, balances,
   recent activity, applications, and support requests — still inside
   customer 1's own authenticated session.
5. Try a non-existent customer ID (for example `/dashboard?customer=99999`)
   and confirm the app returns 404 rather than leaking a different error
   shape.

## Evidence to capture

- The request URL and response body for both your own `/dashboard` and the
  overridden `/dashboard?customer=` request, with fictional account numbers
  and balances visible.
- Confirmation that the session cookie did not change between requests.

## Root cause

`DashboardController` reads `$_GET['customer']` and, if it parses as a valid
integer different from the session's own customer ID, looks up that
customer's display name and substitutes it — with no check that the
requested ID belongs to the signed-in user.

## Automated check

`python tests/smoke.py` signs in as a disposable customer and asserts that
`/dashboard?customer=2` returns the seeded customer 2's name.

## Related findings

Same root cause class as finding 31 (`/account?id=`) on a different
endpoint, and the same pattern used across findings 5 and 13.
