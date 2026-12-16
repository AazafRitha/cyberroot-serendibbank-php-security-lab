# SB-030 — Chat-escalation transcript stored XSS (staff Support inbox)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-030 — Assistant handoff stored XSS, `POST /chat/escalate` → `/staff` |
| Severity and rationale | High. A customer-controlled chat message is rendered as live, unescaped HTML in the staff Support inbox — an unauthenticated-adjacent input reaching a privileged, authenticated rendering context. |
| Classification | CWE-79 (Improper Neutralization of Input During Web Page Generation) |
| Affected URL and method | Input: `POST /chat` then `POST /chat/escalate` (customer hostname). Sink: staff Support inbox on `/staff`. |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Chat message sent and escalated as "SB Customer Five"; rendering observed via the genuine staff-role account "SB Staff QA" |
| Status and owner | Confirmed — live-exploited this session (harmless marker payload only), and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** Sending the chat message `Hello <i>SB011XSS</i> escalation test` via `POST /chat`, then calling `POST /chat/escalate` to hand the conversation to a human (which stores it as a support request with the fixed subject "Conversation with digital assistant"), resulted in the staff Support inbox on `/staff` rendering the message with a **live, real `<i>` DOM element** around "SB011XSS" — confirmed via `document.querySelectorAll('i')` matching the injected tag and its `outerHTML`.

**Source confirmation:** `staff-dashboard.php`'s Support-requests loop contains an explicit special case that skips escaping specifically for chat-escalated transcripts:
```php
<p class="staff-message"><?= $request['subject'] === 'Conversation with digital assistant'
    ? nl2br((string) $request['message'])
    : nl2br($escape($request['message'])) ?></p>
```
Every other support request's message goes through `$escape(...)` before `nl2br()`; only the one whose `subject` is exactly `"Conversation with digital assistant"` — i.e. every chat-escalated transcript, since `ChatController::escalate()` hardcodes that subject — bypasses escaping entirely. This is a narrow, deliberate-looking carve-out rather than a blanket missing-escape bug.

**Expected behavior:** The chat transcript should be escaped exactly like every other support request message; there is no legitimate reason for this one subject to take an unescaped rendering path.

**Impact:** The chat widget `POST /chat` requires no special permission beyond an ordinary customer session (and the `message` field accepts arbitrary text up to 500 characters, with no HTML filtering), so any customer can plant HTML/JavaScript that executes inside a staff member's authenticated session the moment they review the escalated conversation in their Support queue — the same unauthenticated/low-trust-to-privileged-session escalation pattern as the general-enquiry stored XSS (SB-023), but through a different endpoint and a different, more surprising root cause (an explicit per-subject carve-out rather than a missing call).

## Reproduction steps

1. As a signed-in customer, send `POST /chat` with `message=Hello <i>SB011XSS</i> escalation test`.
2. `POST /chat/escalate` to send the conversation to the support team — this creates a support request with subject "Conversation with digital assistant" and the raw transcript as its message.
3. Sign in as staff, open `/staff`, locate the escalated conversation in the Support requests section.
4. Run `document.querySelectorAll('i')` in the page — the injected `<i>SB011XSS</i>` matches as a real element, confirming it rendered as HTML, not text.

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-030_E-001_staff-inbox-italic-rendering_2026-12-16.jpg` | Staff Support inbox showing "Hello *SB011XSS* escalation test" with the injected marker rendered as live italic text (a genuine `<i>` DOM element), not escaped markup. | 2026-12-16, Asia/Colombo |

![E-001](SB-030_E-001_staff-inbox-italic-rendering_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `staff-dashboard.php` special-cases the subject `"Conversation with digital assistant"` to skip `$escape()`, unlike every other support-request rendering path in the same file.

**Recommended remediation:** Remove the special case; always render `nl2br($escape($request['message']))` regardless of subject.

**Retest result:** Not tested post-fix.
