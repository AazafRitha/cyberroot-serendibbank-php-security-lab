# Per-finding write-ups

`docs/security-testing-guide.md` is the one-row-per-finding inventory used to track
every intentional scenario. This folder holds a longer, standalone write-up for
individual findings that benefit from step-by-step reproduction instructions,
request/response detail, or more context than fits in a single table row.

Not every finding needs a file here. Add one when a scenario is worth a deeper
reference on its own — typically the newer findings, since they share
reproduction detail worth spelling out once each (and, where relevant, how they
chain with an existing finding).

| File | Finding |
| --- | --- |
| `30-dashboard-object-access.md` | #30 — Dashboard object access, `/dashboard?customer=` |
| `31-account-details-object-access.md` | #31 — Account details object access, `/account?id=` |
| `32-transfer-source-account-object-access.md` | #32 — Transfer source-account object access, `POST /transfer` |
| `33-session-revoke-object-access.md` | #33 — Signed-in device revoke object access, `POST /sessions/revoke` |
| `34-dashboard-name-stored-xss.md` | #34 — Dashboard display-name stored XSS, `/dashboard` |

Each write-up follows the same shape: summary, location, severity, steps to
reproduce, evidence to capture, and root cause. As with the rest of this
repository, a finding listed here is not automatically confirmed on every
deployment — verify it against the stack actually under test.
