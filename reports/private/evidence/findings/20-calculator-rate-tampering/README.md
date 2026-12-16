# SB-012 — Savings calculator hidden rate tampering

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-012 — Calculator rate tampering, `POST /savings/calculator` |
| Severity and rationale | Low. Only affects an indicative marketing quote, not any account balance or stored value, but demonstrates the server trusting a client-supplied business parameter. |
| Classification | CWE-602 (Client-Side Enforcement of Server-Side Security) / CWE-20 (Improper Input Validation) |
| Affected URL and method | `POST /savings/calculator` |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | None required — unauthenticated |
| Status and owner | Confirmed — live-exploited this session |

## Summary and expected behavior

**Observed behavior:** Submitting LKR 100,000 for 12 months with the form's own hidden `annual_rate=7.5` returns LKR 7,500.00 interest (LKR 107,500.00 maturity), matching the page's displayed "Indicative annual rate: 7.50%". Resubmitting the same request with only the hidden `annual_rate` changed to `45` returns LKR 45,000.00 interest (LKR 145,000.00 maturity) — while the page still displays "Indicative annual rate: 7.50%" alongside the inflated figures.

**Expected behavior:** The interest rate used in the calculation should be a fixed server-side value, never read from client-submitted form data.

**Impact:** Low on its own (an indicative quote, not a real balance), but demonstrates a broader pattern seen elsewhere in this codebase (e.g. SB-002/finding 20's sibling trust-boundary issues) of trusting hidden form fields that should be server-authoritative.

## Reproduction steps

1. Load `/savings/calculator`; note the hidden `annual_rate` field is `7.5`.
2. Submit `principal=100000&months=12&annual_rate=7.5` → "Estimated interest: LKR 7,500.00".
3. Resubmit with only `annual_rate` changed to `45` → "Estimated interest: LKR 45,000.00", while the page copy still states "Indicative annual rate: 7.50%".

**Minimal request and response:**
```
POST /savings/calculator HTTP/1.1
Content-Type: application/x-www-form-urlencoded

_csrf=<token>&annual_rate=45&principal=100000&months=12

HTTP/1.1 200 OK
... Estimated interest LKR 45,000.00 ... Estimated maturity value LKR 145,000.00 ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-012_E-001_45-percent-interest-result_2026-12-16.jpg` | The results panel shows LKR 45,000.00 interest / LKR 145,000.00 maturity for a LKR 100,000 / 12-month deposit, while the page copy still states "Indicative annual rate: 7.50%" — proving the submitted `annual_rate=45` drove the calculation, not the displayed 7.5%. | 2026-12-16, Asia/Colombo |

![E-001](SB-012_E-001_45-percent-interest-result_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** `SavingsController` (or equivalent) reads `annual_rate` from `$_POST` instead of a server-side constant/config value.

**Recommended remediation:** Drop the hidden `annual_rate` field from the form entirely; compute interest server-side using a fixed, configured rate.

**Retest result:** Not tested post-fix.
