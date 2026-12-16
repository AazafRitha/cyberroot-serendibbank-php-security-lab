# SB-003 — Open redirect

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-003 — Open redirect, `/digital/continue?next=` |
| Severity and rationale | Medium. Enables convincing phishing: a link that visibly starts with the real SerendibBank domain but lands the victim on an attacker-controlled page. |
| Classification | CWE-601 (URL Redirection to Untrusted Site); OWASP WSTG-CLNT-04 |
| Affected URL and method | `GET /digital/continue?next=` (customer hostname, local Docker stack) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | None required — public, unauthenticated page |
| Status and owner | Confirmed — live-tested this session against the real running application |

## Summary and expected behavior

**Observed behavior:** Requesting `/digital/continue?next=https://example.com/evil` returns a redirect whose `Location` points to the attacker-supplied external host, and the browser actually lands on `https://example.com/evil`.

**Expected behavior:** `next` should only be honored if it resolves to a path on SerendibBank's own origin (for example, by rejecting any value containing a scheme or host).

**Impact:** An attacker can send a link that starts with the real `serendibbank` domain — which looks trustworthy in a phishing email or message — and have it silently forward the victim to an attacker-controlled look-alike site.

## Reproduction steps

1. Unauthenticated, navigate to `/digital/continue?next=https://example.com/evil`.
2. The application issues a redirect; the browser's resulting address is `https://example.com/evil`, confirmed via `window.location.href` after the navigation completed.
3. Evidence E-001 shows the landing page actually reached.

**Minimal request and response:**
```
GET /digital/continue?next=https://example.com/evil HTTP/1.1

HTTP/1.1 3xx (redirect)
Location: https://example.com/evil
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-003_E-001_redirect-landing_2026-12-16.jpg` | The browser, starting from a SerendibBank link, ends up on `example.com` — confirmed via `window.location.href` at capture time. | 2026-12-16, Asia/Colombo |

![E-001](SB-003_E-001_redirect-landing_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** The digital-banking "continue" handler redirects straight to the client-supplied `next` value with no allowlist or same-origin check.

**Recommended remediation:** Validate `next` against an allowlist of internal paths, or require it to be a relative path with no scheme or host component, before redirecting.

**Cleanup:** None — this check only followed a GET redirect; no account state changed.

**Retest result:** Not tested post-fix.
