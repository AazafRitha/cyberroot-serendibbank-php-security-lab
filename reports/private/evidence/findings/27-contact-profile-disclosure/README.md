# SB-014 — Contact profile disclosure

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-014 — Contact profile disclosure, `GET /api/v1/contact/profile?account_number=` |
| Severity and rationale | Medium. Unauthenticated disclosure of a real customer's email, address, and partial identity document number from only a bank account number. |
| Classification | CWE-200 (Information Exposure) / CWE-359 (Exposure of Private Personal Information) |
| Affected URL and method | `GET /api/v1/contact/profile?account_number=` (public API, no auth) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | "Test Customer One" (`aazafritha.j@gmail.com`, account `274342211167`) — a disposable registered test customer |
| Status and owner | Confirmed — live-exploited this session |

## Summary and expected behavior

**Observed behavior:** `/support/contact` offers an "account lookup" to prefill name/email for a customer contacting support. The underlying API, called with no cookies at all, returns far more than name and email: `display_name`, `email`, `identity_type`, `identity_last_four`, `address_line1`, `address_line2`, `city`, and `postal_code`.

**Expected behavior:** This endpoint should return at most the name and email needed to prefill the public contact form — never address or identity-document data — and arguably should require the requester to already be authenticated as that account's owner, or tie the lookup to a one-time verification step.

**Impact:** Any party who knows or can guess/enumerate a valid SerendibBank account number (a 12-digit, apparently sequential value — see the seeded test accounts) can retrieve that customer's email, home address, and the last four digits of their NIC/passport, enabling targeted phishing or identity-verification bypass elsewhere.

## Reproduction steps

1. No sign-in required.
2. `GET /api/v1/contact/profile?account_number=274342211167` with no `Cookie` header.
3. Response is `200 OK` with the full JSON object shown below.

**Minimal request and response:**
```
GET /api/v1/contact/profile?account_number=274342211167 HTTP/1.1

HTTP/1.1 200 OK
Content-Type: application/json

{"contact":{"display_name":"Test Customer One","email":"aazafritha.j@gmail.com",
"identity_type":"nic","identity_last_four":"2233","address_line1":"12 Example Road",
"address_line2":null,"city":"Colombo","postal_code":"00500"}}
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-014_E-001_unauthenticated-profile-json_2026-12-16.jpg` | A direct, cookie-less browser request to the API returns the full contact/address/identity JSON for the account number alone. | 2026-12-16, Asia/Colombo |

![E-001](SB-014_E-001_unauthenticated-profile-json_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** The lookup query selects every column from the customer/identity record instead of only `display_name` and `email`, and the endpoint has no authentication or rate limiting.

**Recommended remediation:** Return only `display_name` and `email` from this endpoint; require the caller to already be signed in as that account's owner (or add a verification step) before returning any personal data at all; add rate limiting to slow down account-number enumeration.

**Retest result:** Not tested post-fix.
