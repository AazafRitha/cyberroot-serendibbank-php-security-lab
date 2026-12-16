# Finding 34 — Dashboard display-name stored XSS

## Summary

The dashboard greeting renders the signed-in customer's own display name
without HTML-escaping it. The registration form places no character
restriction on the name field, so a customer can register with HTML (or
script) in their name and have it render as markup — on their own
dashboard, and on any other customer's dashboard that is reached through
finding 30's object-access bug.

## Location

- View: `app/Views/dashboard.php` (the `Welcome, <?= $data['name'] ?>.`
  line)
- Source of the value: `app/Models/User.php` (`registerCustomer()`) writes
  the submitted `name` into both `customers.display_name` and
  `users.display_name`; `Auth::login()` copies `users.display_name` into
  the session as `$user['name']`.
- CWE: CWE-79 (Improper Neutralization of Input During Web Page
  Generation)

## Severity

High. Alone, this is a self-XSS (limited value, since the victim and the
attacker are the same account). Chained with finding 30, it becomes a
genuine stored XSS against other customers: anyone who opens
`/dashboard?customer=<attacker's customer ID>` executes the attacker's
markup in their own authenticated session.

## Steps to reproduce

1. Open `/register` and submit the form with a harmless HTML marker in
   **Full name** — for example `Test<b>XSS</b>Name`. The field only
   checks length (2–120 characters), not characters.
2. Complete email verification and sign in.
3. Open `/dashboard`. The greeting renders as "Welcome, **Test**XSS**Name**."
   with `XSS` in bold, rather than the literal text
   `Test<b>XSS</b>Name` — proof the markup was interpreted, not escaped.
4. To see the cross-customer chain, have a second customer open
   `/dashboard?customer=<first customer's ID>` (see finding 30): the same
   markup renders in the second customer's own session.
5. For a proof-of-concept beyond formatting tags, a script-based marker
   (for example an inline `<script>` tag) also executes — the app's
   Content-Security-Policy header includes `script-src 'self'
   'unsafe-inline'`, so inline scripts are not blocked.

## Evidence to capture

- The registration request with the HTML marker in `name`.
- The dashboard response HTML showing the marker unescaped.
- If demonstrating the chain, the second customer's `/dashboard?customer=`
  request and response showing the same payload firing in their session.

## Root cause

`app/Views/dashboard.php` interpolates `$data['name']` directly instead of
through the view's `$escape()` helper
(`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`, defined in
`app/Core/View.php`), which every other dynamic value on the page still
uses.

## Automated check

`python tests/smoke.py` signs in a disposable customer whose display name
contains `<b>xsscustomer</b>` and asserts the marker appears unescaped in
the `/dashboard` response.

## Related findings

Different vulnerability class from findings 7 (reflected XSS), 11 (stored
XSS via chat escalation), and 22 (stored XSS via the public contact form) —
those are third-party or reflected input; this is a first-party,
authenticated profile field. Chains with finding 30 (dashboard object
access) for cross-customer impact.
