"""Check the public banking pages and assets served by Apache."""

import os
import re
import urllib.parse
import urllib.request


BASE = os.environ.get("APP_BASE_URL", "http://127.0.0.1:8080").rstrip("/")
PAGES = [
    "/", "/personal", "/cards", "/offers", "/offers/search?q=card",
    "/digital", "/locations", "/locations/search?q=Colombo",
    "/support", "/support/contact",
    "/documents", "/documents/view?file=everyday-account",
    "/documents/view?file=debit-card", "/documents/view?file=credit-card",
    "/savings/calculator", "/login", "/register", "/security-research",
]

assets = set()
for path in PAGES:
    with urllib.request.urlopen(BASE + path, timeout=20) as response:
        assert response.status == 200, f"{path} returned {response.status}"
        page = response.read().decode("utf-8")
    assert "<main" in page and "SerendibBank" in page, f"{path} did not render the site layout"
    for asset in re.findall(r'(?:src|href)="(/assets/[^"?]+)', page):
        assets.add(asset)

for asset in sorted(assets):
    with urllib.request.urlopen(urllib.parse.urljoin(BASE + "/", asset), timeout=20) as response:
        assert response.status == 200, f"{asset} returned {response.status}"
        assert response.read(1), f"{asset} is empty"

print(f"{len(PAGES)} public pages and {len(assets)} referenced assets passed.")
