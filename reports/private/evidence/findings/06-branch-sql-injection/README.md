# SB-010 — Branch search SQL injection

| Field | Entry |
| --- | --- |
| Finding ID and title | SB-010 — Branch SQL injection, `GET /locations/search?q=` |
| Severity and rationale | High. Confirmed SQL injection in a public, unauthenticated endpoint; the demonstrated predicate only expands a result set, but the same injectable parameter is a foothold for broader data extraction. |
| Classification | CWE-89 (SQL Injection); OWASP WSTG-INPV-05 |
| Affected URL and method | `GET /locations/search?q=` (public, no auth) |
| Tested on | 2026-12-16, Asia/Colombo, local Docker stack at `http://127.0.0.1:8082` |
| Test identities | None required — unauthenticated |
| Status and owner | Confirmed — live-exploited this session |

## Summary and expected behavior

**Observed behavior:** Searching `q=Colombo` returns exactly one branch card ("Colombo"). Searching `q=' OR '1'='1` returns four branch cards ("Colombo", "Galle", "Jaffna", "Kandy") — the injected predicate is always true, so the query returns every branch regardless of the city filter.

**Expected behavior:** The `q` parameter should be bound as a literal value (prepared statement/parameterized query), not concatenated into the SQL predicate, so a quote character cannot alter the query's logic.

**Impact:** Confirms the branch-search query is unsanitized and attacker-controlled. The same pattern can likely be extended to `UNION SELECT`-style extraction of other tables (accounts, users) depending on the query's column count and context — that follow-on extraction was not attempted in this round to avoid unauthorized data access, but the always-true predicate alone is sufficient to prove the injection.

## Reproduction steps

1. No sign-in required.
2. `GET /locations/search?q=Colombo` → one result ("Colombo").
3. `GET /locations/search?q=' OR '1'='1` → four results ("Colombo", "Galle", "Jaffna", "Kandy"), i.e. every seeded branch.
4. The expansion from 1 to 4 results purely from adding a SQL predicate confirms the parameter is concatenated unescaped into the query.

**Minimal request and response:**
```
GET /locations/search?q=%27%20OR%20%271%27%3D%271 HTTP/1.1

HTTP/1.1 200 OK
... <h3>Colombo</h3> ... <h3>Galle</h3> ... <h3>Jaffna</h3> ... <h3>Kandy</h3> ...
```

## Evidence and screenshots

| Evidence ID | File | What it proves | Capture time |
| --- | --- | --- | --- |
| E-001 | `SB-010_E-001_injected-search-multiple-branches_2026-12-16.jpg` | Searching the literal string `' OR '1'='1` as a "city" returns branches in Colombo, Galle, and Jaffna (plus Kandy below the fold) — not a city match. | 2026-12-16, Asia/Colombo |

![E-001](SB-010_E-001_injected-search-multiple-branches_2026-12-16.jpg)

## Remediation and retest

**Likely cause:** The branch-search query builds its `WHERE` clause by string concatenation of the `q` parameter instead of using a parameterized/prepared statement.

**Recommended remediation:** Rewrite the query to use PDO prepared statements with bound parameters for `q`, consistent with the rest of the codebase's PDO usage.

**Retest result:** Not tested post-fix.
