# Scenario validation records

The [security testing guide](../docs/security-testing-guide.md) is the inventory of intentional web and API scenarios. It explains each area and its expected observation. The [assessment scope](../docs/assessment-scope.md) decides which deployed URL, accounts, and time window a tester may use.

Keep a separate record for each tested scenario. Start from [the review template](review-template.md), assign its inventory number, and record the tested role, endpoint, expected control, observed behavior, and evidence IDs. A scanner alert alone is not a confirmed finding. Put screenshots, full requests, OTPs, cookies, and completed VAPT reports under ignored `reports/private/` or another approved private store; link to them by evidence ID in your working copy.

Update the inventory when an intentional scenario changes. Keep validation notes in this folder focused on the fictional project and avoid publishing live credentials or raw evidence.
