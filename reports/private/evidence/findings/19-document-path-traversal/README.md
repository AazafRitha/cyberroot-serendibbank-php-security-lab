# SB-011 — Product document path traversal / internal file inclusion

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-011 — Product document inclusion, `GET /documents/view?file=` |
| Severity and rationale | Medium. Lets an unauthenticated visitor read internal, staff-only reference documents stored alongside public product documents. |
| Classification | CWE-22 (Path Traversal) / CWE-200 (Information Exposure); OWASP WSTG-ATHZ-01 |
| Affected URL and method | `GET /documents/view?file=` (public, no auth) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | None required — unauthenticated |
| Status and owner | Confirmed — live-exploited this session |

## Summary and expected behavior

**Observed behavior:** `file=everyday-account` renders the intended public product page ("Everyday account"). `file=../internal/service-routing` renders a document headed "Service operations / Internal reference" — "Digital service routing" — containing staff-only operational guidance, including the internal queue label `DIGITAL-PRIORITY-42` used for support-ticket routing.

**Expected behavior:** The `file` parameter should be resolved against an allowlist of public document slugs (or the traversal segment `../` rejected outright), so it can never reach files outside the public product-document directory.

**Impact:** Exposes internal operational documentation — including an internal routing/queue identifier not meant to "appear in customer replies" per its own text — to any unauthenticated visitor. Depending on what else lives in the `internal/` directory, this traversal primitive could expose further staff-only reference material.

## Reproduction steps

1. No sign-in required.
2. `GET /documents/view?file=everyday-account` → public "Everyday account" product page.
3. `GET /documents/view?file=../internal/service-routing` → internal "Digital service routing" document, breadcrumbed "Service operations / Internal reference", containing the internal queue label `DIGITAL-PRIORITY-42`.

**Minimal request and response:**
```
GET /documents/view?file=../internal/service-routing HTTP/1.1

HTTP/1.1 200 OK
... <span class="eyebrow">Service operations / Internal reference</span>
<h1>Digital service routing</h1>
... digital service queue <strong>DIGITAL-PRIORITY-42</strong> ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-011_E-001_internal-service-routing-document_2026-12-16.jpg` | The public document viewer renders an internal, staff-only reference document (breadcrumb "Service operations / Internal reference") when `file=../internal/service-routing` is supplied. | 2026-12-16, Asia/Colombo |

![E-001](SB-011_E-001_internal-service-routing-document_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `file` is used to build a filesystem path with no `basename()`/allowlist check and no rejection of `../` traversal segments.

**Recommended remediation:** Resolve `file` only against a fixed allowlist of known public document slugs (reject anything not on the list), or at minimum canonicalize the resolved path and verify it stays within the public documents directory before reading it.

**Retest result:** Not tested post-fix.
