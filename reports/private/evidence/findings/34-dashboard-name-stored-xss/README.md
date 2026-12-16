# SB-008 — Dashboard display-name stored XSS

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-008 — Dashboard display-name stored XSS, `/dashboard` |
| Severity and rationale | High. Reachable through the real public registration form with no character restriction on the name field, and chains with SB-005's dashboard IDOR for cross-customer impact. |
| Classification | CWE-79 (Improper Neutralization of Input During Web Page Generation) |
| Affected URL and method | `GET /dashboard`, with the payload planted via `POST /register` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | A disposable registered customer, full name field set to `Spot<i>Check</i>XSS34` |
| Status and owner | Confirmed — live-exploited this session via the real registration flow against the real running application |

## Summary and expected behavior

**Observed behavior:** Registering with `Spot<i>Check</i>XSS34` as the full name, then signing in, causes the dashboard greeting to render as "Welcome, Spot*Check*XSS34." with the word "Check" in live italics — the `<i>` tag is interpreted as markup, not shown as literal text.

**Expected behavior:** The display name should be HTML-escaped in the dashboard greeting, exactly as every other dynamic value on the page already is.

**Impact:** Alone, this only affects the registering customer's own session. Chained with SB-005 (the `/dashboard?customer=` object-access bug), the same stored payload fires in any other customer's browser the moment they view this customer's dashboard through that bug — turning a self-XSS into a stored XSS against arbitrary other customers.

## Reproduction steps

1. Open `/register` and submit the form with full name `Spot<i>Check</i>XSS34` (the field has no character restriction, only a length check of 2–120 characters).
2. Complete email verification and sign in.
3. Open `/dashboard`.
4. Observed: the greeting heading's HTML is `Welcome, Spot<i>Check</i>XSS34.` with a live `<i>` element — confirmed by inspecting `document.querySelector('h1').innerHTML` and seeing the word "Check" rendered in italics rather than the literal characters `<i>Check</i>`. (Evidence E-001.)

**Minimal request and response:**
```
POST /register HTTP/1.1
Content-Type: application/x-www-form-urlencoded

name=Spot%3Ci%3ECheck%3C%2Fi%3EXSS34&email=...&...

[later]
GET /dashboard HTTP/1.1
Cookie: <signed-in session for this customer>

HTTP/1.1 200 OK
... <h1>Welcome, Spot<i>Check</i>XSS34.</h1> ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-008_E-001_stored-xss-rendered_2026-12-16.jpg` | The dashboard greeting renders "Check" in live italic markup rather than as literal `<i>Check</i>` text. | 2026-12-16, Asia/Colombo |

![E-001](SB-008_E-001_stored-xss-rendered_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `app/Views/dashboard.php`'s welcome heading interpolates `$data['name']` directly instead of through the view's `$escape()` helper, which every other dynamic value on the page uses.

**Recommended remediation:** Wrap the name in the same `$escape()` helper used elsewhere on the page.

**Cleanup:** The disposable test account used here can be left in place or removed; it holds no real data and made no balance-affecting transactions.

**Retest result:** Not tested post-fix.
