"""Check basic customer and staff workflows on a fresh local Compose stack."""

import http.cookiejar
import json
import os
import re
import subprocess
import urllib.error
import urllib.parse
import urllib.request
import uuid

BASE = os.environ.get("APP_BASE_URL", "http://127.0.0.1:8080")


def docker(*args):
    return subprocess.run(
        ["docker", "compose", "exec", "-T", "web", *args],
        capture_output=True, check=True, text=True,
    ).stdout.strip()


def visit(opener, path, fields=None):
    body = None if fields is None else urllib.parse.urlencode(fields).encode()
    with opener.open(urllib.request.Request(BASE + path, data=body), timeout=15) as response:
        return response.url, response.read().decode()


def csrf(page):
    match = re.search(r'name="_csrf" value="([^"]+)"', page)
    assert match is not None
    return match.group(1)


def sign_in(email, name, role, customer_id=None, resend=False):
    args = ["php", "scripts/create-user.php", email, name, role]
    if customer_id is not None:
        args.append(str(customer_id))
    output = docker(*args)
    created.append(email)
    password = re.search(r"^Password: (.+)$", output, re.MULTILINE).group(1)
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    _, page = visit(opener, "/login")
    url, _ = visit(opener, "/login", {"_csrf": csrf(page), "email": email, "password": password})
    assert url.endswith("/verify")
    _, page = visit(opener, "/verify")
    assert 'action="/verify/resend"' in page
    code = docker("php", "scripts/read-otp.php", email)
    if resend:
        url, page = visit(opener, "/verify/resend", {"_csrf": csrf(page)})
        assert url.endswith("/verify") and "new verification code has been sent" in page
        new_code = docker("php", "scripts/read-otp.php", email)
        assert new_code != code
        code = new_code
        try:
            visit(opener, "/verify/resend", {"_csrf": csrf(page)})
            raise AssertionError("Immediate second resend was accepted")
        except urllib.error.HTTPError as error:
            assert error.code == 429 and error.headers.get("Retry-After")
    url, page = visit(opener, "/verify", {"_csrf": csrf(page), "code": code})
    return opener, url, page


customer_email = f"smoke-customer-{uuid.uuid4().hex[:12]}@example.test"
staff_email = f"smoke-staff-{uuid.uuid4().hex[:12]}@example.test"
created = []
try:
    customer, url, page = sign_in(customer_email, "N. Perera", "customer", 1, resend=True)
    assert url.endswith("/dashboard") and "Accounts" in page
    _, body = visit(customer, "/api/v1/accounts/transactions?account_id=1")
    assert json.loads(body)["account"]["account_number"].isdigit()
    _, other = visit(customer, "/dashboard?customer=2")
    assert "Welcome, M. Fernando." in other
    _, other = visit(customer, "/account?id=3")
    assert "M. Fernando" in other and "241000128455" in other

    # Finding 32: transfer source-account object access (write-impact).
    before = docker(
        "php", "-r",
        'require "app/bootstrap.php"; $p=\\CyberRoot\\SerendibBank\\Core\\Database::connect(); '
        'echo $p->query("SELECT balance FROM accounts WHERE id=3")->fetchColumn();',
    )
    _, page = visit(customer, "/transfer")
    request_token = re.search(r'name="request_token" value="([^"]+)"', page).group(1)
    url, page = visit(customer, "/transfer", {
        "_csrf": csrf(page), "request_token": request_token,
        "from_account": "3", "to_account": "1", "amount": "500.00",
    })
    assert url.endswith("/dashboard") and "Transfer completed" in page
    after = docker(
        "php", "-r",
        'require "app/bootstrap.php"; $p=\\CyberRoot\\SerendibBank\\Core\\Database::connect(); '
        'echo $p->query("SELECT balance FROM accounts WHERE id=3")->fetchColumn();',
    )
    assert float(after) == float(before) - 500.00

    # Finding 34: stored XSS via the unescaped display name on the dashboard.
    xss_marker = "<b>xsscustomer</b>"
    xss_email = f"smoke-xss-{uuid.uuid4().hex[:12]}@example.test"
    _, url, page = sign_in(xss_email, f"Test{xss_marker}Name", "customer", 1)
    assert url.endswith("/dashboard") and xss_marker in page

    staff, url, page = sign_in(staff_email, "Service Officer", "staff")
    assert url.endswith("/staff") and "Account lookup" in page

    # Finding 33: signed-in device revoke object access (write-impact).
    staff_session_id = docker(
        "php", "-r",
        'require "app/bootstrap.php"; $p=\\CyberRoot\\SerendibBank\\Core\\Database::connect(); '
        '$s=$p->prepare("SELECT id FROM user_sessions WHERE user_id=(SELECT id FROM users WHERE email=?) ORDER BY id DESC LIMIT 1"); '
        '$s->execute([$argv[1]]); echo $s->fetchColumn();',
        "--", staff_email,
    )
    _, page = visit(customer, "/sessions")
    visit(customer, "/sessions/revoke", {"_csrf": csrf(page), "action": "revoke", "id": staff_session_id})
    url, _ = visit(staff, "/staff")
    assert url.endswith("/login")

    print("Customer and staff workflows passed.")
finally:
    for email in created:
        docker(
            "php", "-r",
            'require "app/bootstrap.php"; $p=\\CyberRoot\\SerendibBank\\Core\\Database::connect(); '
            '$s=$p->prepare("DELETE FROM users WHERE email=?"); $s->execute([$argv[1]]);',
            "--", email,
        )
