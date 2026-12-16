# SB-015 — Enquiry tracking object access

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-015 — Enquiry tracking object access, `GET /support/track?ref=` |
| Severity and rationale | Medium. Any visitor can read another person's full support enquiry — name, email, and free-text message — using only a sequential reference number, with no authentication or ownership check. |
| Classification | CWE-639 (Authorization Bypass Through User-Controlled Key) / CWE-200 |
| Affected URL and method | `GET /support/track?ref=` (public, no auth) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Two disposable, unauthenticated public enquiries submitted as "Profile A Person" (`profilea@example.test`) and "Profile B Person" (`profileb@example.test`) |
| Status and owner | Confirmed — live-exploited this session |

## Summary and expected behavior

**Observed behavior:** Submitting a general enquiry as "Profile A Person" returned reference `SBH000007`. A second, completely separate, cookie-less request (simulating a different visitor/browser profile, "Profile B") to `/support/track?ref=SBH000007` — sending no cookies of Profile A's at all — returned Profile A's full enquiry record: contact name, email, topic, submission time, and the free-text message "This is a confidential message from profile A about a private matter."

**Expected behavior:** Tracking a submitted enquiry should require possession of something non-guessable (e.g. a long random token emailed to the submitter) rather than a small sequential integer reference, and/or should verify the requester against the submitter's email.

**Impact:** References are sequential (`SBH000007`, next submission `SBH000008`, …), so the entire enquiry history — including any personal or sensitive detail a customer chooses to write in their message — can be enumerated by anyone simply incrementing the reference number.

## Reproduction steps

1. No sign-in required. `POST /support/contact` as "Profile A Person" with message "This is a confidential message from profile A about a private matter." → redirected to `/support/track?ref=SBH000007`.
2. From a second, fully separate, cookie-less context ("Profile B"), submit a second, unrelated enquiry — confirming the reference counter is shared/sequential across unrelated submitters.
3. Still from Profile B's context (no cookies from Profile A at all), `GET /support/track?ref=SBH000007` → returns Profile A's name, email, and full message text.

**Minimal request and response:**
```
GET /support/track?ref=SBH000007 HTTP/1.1
(no Cookie header)

HTTP/1.1 200 OK
... Enquiry from profile A ... Reference SBH000007 ... Contact name Profile A Person
... Email profilea@example.test ... "This is a confidential message from profile A about a private matter."
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-015_E-001_cross-profile-enquiry-view_2026-12-16.jpg` | A cookie-less page load of `/support/track?ref=SBH000007` renders Profile A's full enquiry, including their private message text, to a requester who never submitted it. | 2026-12-16, Asia/Colombo |

![E-001](SB-015_E-001_cross-profile-enquiry-view_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `/support/track` looks up an enquiry by its sequential integer reference alone, with no secondary secret (token) and no check that the requester is the original submitter.

**Recommended remediation:** Generate a long, random, unguessable tracking token at submission time (in addition to or instead of the sequential human-readable reference) and require that token to view the enquiry; alternatively, email a signed link to the submitter's own address.

**Retest result:** Not tested post-fix.
