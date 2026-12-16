# SB-023 — General enquiry stored XSS in staff Contact inbox

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-023 — General enquiry stored XSS, `/support/contact` → `/staff` |
| Severity and rationale | High. Unauthenticated public input is stored and later rendered as live HTML in the authenticated staff workspace — a classic stored XSS with a privileged victim. |
| Classification | CWE-79 (Improper Neutralization of Input During Web Page Generation) |
| Affected URL and method | Input: `POST /support/contact` (public, unauthenticated). Sink: staff Contact inbox on `/staff`. |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Enquiry submitted unauthenticated via the public contact form; rendering observed via the genuine staff-role account "SB Staff QA" |
| Status and owner | Confirmed — live-exploited this session (harmless marker payload only), and confirmed by DOM inspection |

## Summary and expected behavior

**Observed behavior:** Submitting `message=Hello <b>SB022XSS</b> world` through the public `/support/contact` form, with `category=other`, stores the raw message. Two different rendering paths were compared on the same stored value:
- The public tracking page `/support/track?ref=SBH000008` correctly HTML-escapes it, displaying the literal text `&lt;b&gt;SB022XSS&lt;/b&gt;` as plain text.
- The staff Contact inbox on `/staff` renders the identical stored text as a live, unescaped `<b>` element — confirmed via `document.querySelectorAll('b')` matching the injected tag and `.outerHTML` showing it as a real DOM node, not escaped text.

**Expected behavior:** Every rendering surface for this stored value should HTML-escape it on output, exactly as the public tracking page already does. The staff inbox view is the one place that fails to do so.

**Impact:** Because the public contact form requires no authentication, anyone can plant arbitrary HTML/JavaScript that executes inside a staff member's authenticated session the moment they view the Contact inbox — a textbook unauthenticated-to-privileged stored XSS chain. A real payload (not used here) could exfiltrate the staff session's cookies/CSRF token or perform actions as that staff member, such as the account-freeze action confirmed in SB-024.

## Reproduction steps

1. Submit `POST /support/contact` unauthenticated, with `category=other` and `message=Hello <b>SB022XSS</b> world`.
2. Note the returned tracking reference (`SBH000008`).
3. Load `/support/track?ref=SBH000008` — confirm the markup is escaped (shown as literal text).
4. Sign in as staff, open the Contact inbox on `/staff`, locate the same enquiry.
5. Run `document.querySelectorAll('b')` in the page — the injected `<b>SB022XSS</b>` matches as a real element, confirming it was rendered as HTML, not text.

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-023_E-001_staff-inbox-bold-rendering_2026-12-16.jpg` | Staff Contact inbox showing the injected marker rendered as live bold text (a genuine `<b>` DOM element), not escaped markup. | 2026-12-16, Asia/Colombo |

![E-001](SB-023_E-001_staff-inbox-bold-rendering_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** The staff Contact inbox view outputs the stored enquiry message without the same escaping helper (`$escape()`) used by the public tracking page.

**Recommended remediation:** Apply `$escape()` (or equivalent output encoding) to the enquiry message everywhere it is rendered, including the staff inbox view.

**Retest result:** Not tested post-fix.
