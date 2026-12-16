# SB-021 — Support attachment format bypass (SVG accepted and served same-origin)

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-021 — Active support attachment format bypass, `POST /support/request` → `/staff` |
| Severity and rationale | Medium-High. Client-side-only file-type validation lets an SVG (an active, scriptable format) through to a same-origin attachment link viewed directly by staff, despite the form advertising image/PDF only. |
| Classification | CWE-434 (Unrestricted Upload of File with Dangerous Type) |
| Affected URL and method | `POST /support/request` (upload), link surfaced on `/staff` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | Customer-facing form submitted as a signed-in test customer; attachment viewed via the genuine staff-role account "SB Staff QA" |
| Status and owner | Confirmed — live-exploited this session (harmless SVG only), and confirmed at the source level |

## Summary and expected behavior

**Observed behavior:** The account-specific support request form declares `accept=".png,.jpg,.jpeg,.pdf"` on its file input, but this is enforced only in the browser. Uploading a file named `sb-020-test.svg` (containing a harmless `<circle>` and `<text>` element, no script) via a raw `multipart/form-data` POST succeeded, and the staff dashboard (`/staff`) rendered a direct, same-origin link to `/uploads/request-9-e63dd12b330e7d8a.svg`.

**Source confirmation:** `StaffController::index()` builds the attachment URL via `glob(... '/public/uploads/request-' . id . '-*')` with no check on the file's extension or declared content type — it links whatever file the upload handler saved, regardless of format.

**Expected behavior:** The server should validate the uploaded file's extension/content type server-side against an explicit allowlist (`png`, `jpg`, `jpeg`, `pdf`), rejecting anything else, and ideally serve attachments with a content-type that cannot be rendered as HTML/SVG in the browser (e.g. forced `Content-Disposition: attachment`).

**Impact:** SVG is an active format — it can embed `<script>` and event-handler attributes and is rendered as a first-class document when opened directly (not merely as an `<img>`). A same-origin link to an attacker-controlled SVG opened by a staff member is a stored XSS vector in the staff's authenticated session, distinct from and additional to the already-confirmed stored XSS findings (SB-023/finding 22). This test used only inert SVG content to avoid an unauthorized active exploit; the format bypass itself is the confirmed finding.

## Reproduction steps

1. As a signed-in customer, submit `POST /support/request` with `category=account` and a `multipart/form-data` file field containing `sb-020-test.svg` (valid SVG, harmless markup only).
2. Response indicates the request was created successfully despite the non-allowlisted extension.
3. Sign in to `/staff` as a genuine staff-role account.
4. The dashboard's attachment column for that request renders a direct link to the uploaded `.svg` file, same-origin.

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-021_E-001_staff-view-attachment-link_2026-12-16.jpg` | Staff dashboard (`/staff`) showing a same-origin attachment link to the uploaded `.svg` file for the test support request. | 2026-12-16, Asia/Colombo |

![E-001](SB-021_E-001_staff-view-attachment-link_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `StaffController::index()` locates and links the uploaded file via `glob()` alone, with no server-side extension/MIME allowlist anywhere in the upload path.

**Recommended remediation:** Enforce a server-side allowlist (extension and sniffed content-type) at upload time; serve attachments with `Content-Disposition: attachment` and a locked-down `Content-Type` so a browser never renders one as an active document.

**Retest result:** Not tested post-fix.
