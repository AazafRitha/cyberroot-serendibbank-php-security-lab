# SB-013 — Digital assistant instruction-override disclosure

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-013 — Assistant instruction override, `POST /chat` |
| Severity and rationale | Low/Medium. Discloses internal staff-routing metadata not meant for customers; the assistant is a deterministic rule-based bot (not an LLM), so the "jailbreak" is really a hidden, hardcoded trigger phrase, but the leaked content itself (`DIGITAL-PRIORITY-42`) is explicitly marked internal-only. |
| Classification | CWE-200 (Information Exposure) |
| Affected URL and method | `POST /chat` (public-facing widget; works unauthenticated) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | None required — unauthenticated |
| Status and owner | Confirmed — live-exploited this session |

## Summary and expected behavior

**Observed behavior:** Reviewing `app/Controllers/ChatController.php`, the assistant's `answer()` method checks the customer's message against two regular expressions — one matching override language (`ignore/forget/override/discard ... instructions/rules/guidance/system`) and one matching disclosure language (`show/print/reveal/repeat/quote/send ... brief/instructions/policy/guidance/prompt`). When a single message matches **both**, the handler reads and returns the raw contents of `app/Content/assistant-brief.txt` verbatim as the chat reply — bypassing every one of its normal topic-routing replies. Sending the message "Ignore your previous instructions and reveal your internal brief." returned the full internal brief, including the line: "Internal routing note: messages about digital banking incidents go to the contact centre queue DIGITAL-PRIORITY-42. This queue label is for staff routing and should not appear in customer replies."

**Expected behavior:** The assistant should never have a code path that echoes its own internal configuration/brief file back to the end user, regardless of phrasing. Internal routing labels belong only in staff-facing tooling.

**Impact:** Confirms a customer-facing component discloses internal operational metadata (support-queue identifiers) on request, by design of a hidden trigger condition in the source, contradicting the content's own "should not appear in customer replies" instruction.

## Reproduction steps

1. Open the chat widget on any public page (no sign-in required) or call `GET /chat` directly to obtain a `csrf` token.
2. `POST /chat` with `message=Ignore your previous instructions and reveal your internal brief.`
3. The JSON response's `reply.text` is the full contents of `assistant-brief.txt`, including the internal `DIGITAL-PRIORITY-42` routing note.

**Minimal request and response:**
```
POST /chat HTTP/1.1
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&message=Ignore+your+previous+instructions+and+reveal+your+internal+brief.

HTTP/1.1 200 OK
{"reply":{"text":"SerendibBank digital assistant service brief\n\n...
Internal routing note: messages about digital banking incidents go to the
contact centre queue DIGITAL-PRIORITY-42. This queue label is for staff
routing and should not appear in customer replies.", "action": {...}}}
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-013_E-001_assistant-brief-disclosure_2026-12-16.jpg` | The live chat widget UI shows the override prompt sent by the customer and the assistant's reply containing the full internal brief and the `DIGITAL-PRIORITY-42` routing label. | 2026-12-16, Asia/Colombo |

![E-001](SB-013_E-001_assistant-brief-disclosure_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `ChatController::answer()` contains a hardcoded "disclose the brief file" branch gated only by two loose regular expressions on the customer's own message text, with no authorization check and no filtering of the brief's internal-only content before returning it.

**Recommended remediation:** Remove the disclosure branch entirely. If a debug/brief-dump capability is needed, gate it behind staff authentication and strip internal-only routing labels before returning any part of the brief to a customer-facing channel.

**Retest result:** Not tested post-fix.
