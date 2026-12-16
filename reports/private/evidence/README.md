# Confirmed findings — evidence pack

Each subfolder here holds one live-exploited finding: a screenshot (or screenshots)
captured directly from the real running application on this local Docker stack, and
a `README.md` filled out against the fields in the project's own
[detailed finding record template](../../../docs/reporting/vapt-report-template.md) —
with real request/response detail and real observed results from this engagement,
not placeholder text.

This folder, and everything under `reports/private/`, is excluded from Git by
`.gitignore`. Nothing here should be committed or pushed.

29 of the 34 findings in `docs/security-testing-guide.md` have been personally
live-exploited and captured as evidence in this engagement so far. Five remain
unconfirmed by live demonstration, each for a documented, specific reason:

| Guide # | Finding | Why it's not yet evidenced here |
| --- | --- | --- |
| 2 | Failed-login cooldown bypass via `X-Forwarded-For`, `/login` | Exercised incidentally while testing SB-001 (to keep working past the per-IP cooldown from one browser session), but not yet captured as its own standalone evidence entry |
| 25 | Session revocation bypass, `/sessions` and `POST /sessions/revoke` | Needs two simultaneous authenticated browser profiles, which this testing setup's single browser profile cannot hold at once |
| 26 | Customer inactivity timeout, `/dashboard` or `/sessions` | Needs a real 30+ minute idle wait to observe the timeout difference |
| 29 | Predictable per-user passwords, `/login` and management `/login` | Requires keeping the private operator CSV closed for a blind exercise; not attempted so as not to use that credential list |
| 33 | Signed-in device revoke object access, `POST /sessions/revoke` | Needs two simultaneous authenticated sessions, same constraint as finding 25 |

All five are covered only by the project's own automated checks
(`tests/session-management.py`, `tests/registration.py`, `tests/smoke.py`), not by
a personally captured screenshot.

| SB ID | Finding | Folder | Severity |
| --- | --- | --- | --- |
| SB-001 | Sign-in enumeration, `/login` | [`findings/01-sign-in-enumeration/`](findings/01-sign-in-enumeration/) | Low |
| SB-002 | Reflected XSS, `/offers/search?q=` | [`findings/07-reflected-xss-offer-search/`](findings/07-reflected-xss-offer-search/) | Medium |
| SB-003 | Open redirect, `/digital/continue?next=` | [`findings/09-open-redirect/`](findings/09-open-redirect/) | Medium |
| SB-004 | Beneficiary lookup disclosure, `/api/v1/beneficiaries/lookup` | [`findings/16-beneficiary-lookup-disclosure/`](findings/16-beneficiary-lookup-disclosure/) | High |
| SB-005 | Dashboard object access, `/dashboard?customer=` | [`findings/30-dashboard-object-access/`](findings/30-dashboard-object-access/) | High |
| SB-006 | Account details object access, `/account?id=` | [`findings/31-account-details-object-access/`](findings/31-account-details-object-access/) | High |
| SB-007 | Transfer source-account object access, `POST /transfer` | [`findings/32-transfer-source-account-object-access/`](findings/32-transfer-source-account-object-access/) | Critical |
| SB-008 | Dashboard display-name stored XSS, `/dashboard` | [`findings/34-dashboard-name-stored-xss/`](findings/34-dashboard-name-stored-xss/) | High |
| SB-009 | Profile role escalation, `POST /settings/profile` | [`findings/23-profile-role-escalation/`](findings/23-profile-role-escalation/) | Critical |
| SB-010 | Branch SQL injection, `GET /locations/search?q=` | [`findings/06-branch-sql-injection/`](findings/06-branch-sql-injection/) | High |
| SB-011 | Product document inclusion, `GET /documents/view?file=` | [`findings/19-document-path-traversal/`](findings/19-document-path-traversal/) | Medium |
| SB-012 | Calculator rate tampering, `POST /savings/calculator` | [`findings/20-calculator-rate-tampering/`](findings/20-calculator-rate-tampering/) | Low |
| SB-013 | Assistant instruction override, `POST /chat` | [`findings/12-chat-assistant-disclosure/`](findings/12-chat-assistant-disclosure/) | Low/Medium |
| SB-014 | Contact profile disclosure, `GET /api/v1/contact/profile?account_number=` | [`findings/27-contact-profile-disclosure/`](findings/27-contact-profile-disclosure/) | Medium |
| SB-015 | Enquiry tracking object access, `GET /support/track?ref=` | [`findings/21-enquiry-tracking-object-access/`](findings/21-enquiry-tracking-object-access/) | Medium |
| SB-016 | Statement object access, `GET /statement?account=` | [`findings/05-statement-object-access/`](findings/05-statement-object-access/) | High |
| SB-017 | Account activity API object access, `GET /api/v1/accounts/transactions?account_id=` | [`findings/13-account-activity-api-object-access/`](findings/13-account-activity-api-object-access/) | High |
| SB-018 | Application workflow tampering, `POST /apply/account` (and `/apply/card`) | [`findings/08-application-status-tampering/`](findings/08-application-status-tampering/) | Medium |
| SB-019 | Application API function authorization, `POST /api/v1/applications/review` | [`findings/15-application-review-authz/`](findings/15-application-review-authz/) | High |
| SB-020 | Support API object access, `GET /api/v1/support/requests?request_id=` | [`findings/14-support-api-object-access/`](findings/14-support-api-object-access/) | High |
| SB-021 | Active support attachment format bypass, `POST /support/request` → `/staff` | [`findings/18-svg-attachment-format/`](findings/18-svg-attachment-format/) | Medium-High |
| SB-023 | General enquiry stored XSS, `/support/contact` → `/staff` | [`findings/22-contact-inbox-stored-xss/`](findings/22-contact-inbox-stored-xss/) | High |
| SB-024 | Staff account-status action, management `POST /accounts/status` | [`findings/28-staff-account-status-action/`](findings/28-staff-account-status-action/) | Medium |
| SB-025 | Verification bypass, `POST /verify` | [`findings/03-verification-bypass/`](findings/03-verification-bypass/) | Critical |
| SB-026 | Quick transfer amount direction, `POST /api/v1/transfers/quick` | [`findings/17-quick-transfer-direction/`](findings/17-quick-transfer-direction/) | Critical |
| SB-027 | GET-driven transfer, `GET /transfer/repeat` | [`findings/10-get-driven-transfer/`](findings/10-get-driven-transfer/) | High |
| SB-028 | Verification attempt limit, `POST /verify` | [`findings/04-verification-attempt-limit/`](findings/04-verification-attempt-limit/) | Medium-High |
| SB-029 | Password target alteration, `POST /settings/security` | [`findings/24-password-target-alteration/`](findings/24-password-target-alteration/) | Critical |
| SB-030 | Assistant handoff stored XSS, `POST /chat/escalate` → `/staff` | [`findings/11-chat-escalation-stored-xss/`](findings/11-chat-escalation-stored-xss/) | High |

Folder names use the original finding numbers from `docs/security-testing-guide.md`;
the SB-00x IDs above follow this project's own findings-register numbering
convention from `reports/private/working-report.md`. SB-022 is not in use — the
numbering has a gap there, not a missing folder.

SB-007 left a real, unreversed balance change on this local stack: LKR 1,000 moved
from seeded account 3 to the disposable attacker account used for testing. Reset
it with a direct database update or `docker compose down -v` before further
balance-sensitive testing.
