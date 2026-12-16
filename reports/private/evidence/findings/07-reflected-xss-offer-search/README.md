# SB-002 — Reflected XSS in offer search

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-002 — Reflected XSS, `/offers/search?q=` |
| Severity and rationale | Medium. Reflected, so it needs a victim to follow a crafted link, but it executes markup/script in the victim's own authenticated session on this origin. |
| Classification | CWE-79 (Improper Neutralization of Input During Web Page Generation); OWASP WSTG-INPV-01 |
| Affected URL and method | `GET /offers/search?q=` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | None required — public, unauthenticated page |
| Status and owner | Confirmed — live-tested this session against the real running application |

## Summary and expected behavior

**Observed behavior:** Submitting `<b>spotcheck</b>` as the search query causes the results heading to render as `Results for <strong><b>spotcheck</b></strong>` — the browser renders the `<b>` tag as live bold markup, not as literal escaped text.

**Expected behavior:** The query value should be HTML-escaped before being placed into the results heading, exactly as the rest of the page already escapes dynamic values.

**Impact:** A crafted `/offers/search?q=` link sent to a victim can run arbitrary markup, or an inline script, in that victim's browser on the SerendibBank origin — session-cookie theft or page manipulation in whatever the victim is signed into at the time.

## Reproduction steps

1. Unauthenticated, open `/offers/search?q=%3Cb%3Espotcheck%3C%2Fb%3E` (a harmless HTML marker, URL-encoded).
2. Observed: the "Results for" heading renders the word "spotcheck" in actual bold text, with the literal `<b>` tag consumed as markup rather than shown as text. (Evidence E-001.)
3. The same marker is correctly HTML-escaped where it is echoed back into the search input's own `value` attribute — confirming the view escapes some but not all occurrences of the query.

**Minimal request and response:**
```
GET /offers/search?q=%3Cb%3Espotcheck%3C%2Fb%3E HTTP/1.1

HTTP/1.1 200 OK
... <p class="offer-search-summary">Results for <strong><b>spotcheck</b></strong></p> ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-002_E-001_reflected-xss_2026-12-16.jpg` | The "Results for" heading renders the marker in live bold text rather than as encoded text. | 2026-12-16, Asia/Colombo |

![E-001](SB-002_E-001_reflected-xss_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** The offer-search view builds the "Results for" heading with the raw query string instead of passing it through the view's `$escape()` helper, which every other dynamic value on the page uses.

**Recommended remediation:** Escape the query value with the same `$escape()` helper before interpolating it into the results heading.

**Cleanup:** None — this check only performed a GET request; no account state changed.

**Retest result:** Not tested post-fix.
