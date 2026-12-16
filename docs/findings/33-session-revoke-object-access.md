# Finding 33 — Signed-in device revoke object access

## Summary

Ending a signed-in device on the "Signed-in devices" page only checks that
the session row ID exists and is not already revoked — it never checks that
the row belongs to the signed-in user. Any signed-in user (customer, staff,
admin, or super admin, since they share the same endpoint) can end any other
user's active session by submitting its numeric ID, signing them out
immediately.

## Location

- Route: `POST /sessions/revoke` (customer) and the equivalent management
  route, both handled by `app/Controllers/SessionController.php`
  (`revoke()`)
- Model: `app/Models/UserSession.php` (`revoke()`)
- CWE: CWE-639 (Authorization Bypass Through User-Controlled Key)

## Severity

High — a write-impact availability issue (forced sign-out / denial of
service) that can reach across roles, not just across customers.

## Steps to reproduce

1. Sign in as two different test accounts in separate browser profiles —
   any combination of roles works, since both the customer and management
   revoke actions share the same underlying model call.
2. For the second account, find its active session row ID — either from its
   own `/sessions` page (it shows other devices, but not the numeric ID
   directly in the UI) or, for testing, by reading the `user_sessions`
   table for that user.
3. From the first account's session, submit `action=revoke&id=<second
   account's session ID>` with a valid `_csrf` token to `/sessions/revoke`.
4. Observe the response and then replay the second account's own session
   cookie against any authenticated page (for example `/dashboard` or
   `/staff`): it is redirected to `/login`, confirming the session was
   actually ended by a different, unrelated user.

## Evidence to capture

- The revoke request from account 1, naming account 2's session ID.
- The subsequent request from account 2's own, previously-valid session
  cookie, showing the redirect to `/login`.

## Root cause

`UserSession::revoke()` updates `user_sessions` by `id` alone:

```sql
UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP()
WHERE id = ? AND revoked_at IS NULL
```

The `user_id` parameter is still accepted by the method and passed in by
every caller, but it is no longer part of the query, so it has no effect on
which row is updated.

## Automated check

`python tests/smoke.py` signs in a disposable customer and staff account,
has the customer revoke the staff account's session by its row ID, and
asserts the staff account's next authenticated request redirects to
`/login`.

## Related findings

Distinct from finding 25 (session revocation bypass): finding 25 is about a
client-controlled `sb_device_trust` cookie letting an already-revoked
session keep working. This finding is a pure object-reference issue — the
revoke action itself reaches a session that was never the caller's to end.
