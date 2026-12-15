"""Verify browser registration, duplicate handling, and first sign in."""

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
EMAIL = f"registration-{uuid.uuid4().hex[:16]}@example.test"
OTHER_EMAIL = f"registration-other-{uuid.uuid4().hex[:12]}@example.test"
DOCUMENT_NUMBER = "ZZ" + uuid.uuid4().hex[:12].upper()
PASSWORD = "Registration-Passphrase-4832"


def docker(*args):
    return subprocess.run(
        ["docker", "compose", "exec", "-T", "web", *args],
        check=True, capture_output=True, text=True,
    ).stdout.strip()


def visit(opener, path, fields=None):
    body = None if fields is None else urllib.parse.urlencode(fields).encode()
    request = urllib.request.Request(BASE + path, data=body)
    try:
        response = opener.open(request, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.url, response.read().decode()


def csrf(page):
    return re.search(r'name="_csrf" value="([^"]+)"', page).group(1)


def registration_fields(token, email, document_number=DOCUMENT_NUMBER, confirmation=PASSWORD):
    return {
        "_csrf": token, "name": "Registration Test", "email": email,
        "identity_type": "passport", "identity_number": document_number,
        "address_line1": "15 Lake Road", "address_line2": "Apartment 3",
        "city": "Colombo", "postal_code": "00500",
        "password": PASSWORD, "password_confirmation": confirmation,
    }


opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
try:
    status, _, form = visit(opener, "/register")
    assert status == 200 and "Create your account" in form
    token = csrf(form)

    status, _, _ = visit(opener, "/register", registration_fields("invalid", EMAIL))
    assert status == 400

    status, _, form = visit(opener, "/register", registration_fields(token, EMAIL, confirmation="different"))
    assert status == 422 and "matching password" in form and DOCUMENT_NUMBER not in form

    status, url, verify = visit(opener, "/register", registration_fields(token, EMAIL))
    assert status == 200 and url.endswith("/verify") and "Verify your email address" in verify
    code = docker("php", "scripts/read-otp.php", EMAIL)
    assert re.fullmatch(r"[0-9]{6}", code)
    account_number = docker(
        "php", "-r",
        'require "app/bootstrap.php"; $p=\\CyberRoot\\SerendibBank\\Core\\Database::connect(); '
        '$s=$p->prepare("SELECT a.account_number FROM accounts a JOIN users u ON u.customer_id=a.customer_id WHERE u.email=?"); '
        '$s->execute([$argv[1]]); echo $s->fetchColumn();',
        "--", EMAIL,
    )
    assert re.fullmatch(r"27[0-9]{10}", account_number)

    anonymous = urllib.request.build_opener()
    status, _, profile_response = visit(anonymous, f"/api/v1/contact/profile?account_number={account_number}")
    assert status == 200
    profile = json.loads(profile_response)["contact"]
    assert profile["email"] == EMAIL and profile["address_line1"] == "15 Lake Road"
    assert profile["identity_last_four"] == DOCUMENT_NUMBER[-4:]
    assert DOCUMENT_NUMBER not in profile_response

    status, url, dashboard = visit(opener, "/verify", {"_csrf": csrf(verify), "code": code})
    assert status == 200 and url.endswith("/dashboard")
    assert "Registration Test" in dashboard and "1 accounts" in dashboard
    assert "LKR 0.00" in dashboard and account_number in dashboard
    status, _, settings = visit(opener, "/settings")
    assert status == 200 and "15 Lake Road" in settings and account_number in settings
    assert "Passport ending " + DOCUMENT_NUMBER[-4:] in settings
    assert DOCUMENT_NUMBER not in settings

    anonymous_registration = urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
    )
    status, _, form = visit(anonymous_registration, "/register")
    assert status == 200
    status, _, form = visit(anonymous_registration, "/register", registration_fields(csrf(form), EMAIL))
    assert status == 409 and "already registered" in form

    status, _, form = visit(anonymous_registration, "/register")
    status, _, form = visit(anonymous_registration, "/register", registration_fields(csrf(form), OTHER_EMAIL))
    assert status == 409 and "identity document is already registered" in form

    sign_in = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    status, _, login = visit(sign_in, "/login")
    status, url, _ = visit(sign_in, "/login", {
        "_csrf": csrf(login), "email": EMAIL, "password": PASSWORD,
    })
    assert status == 200 and url.endswith("/verify")
    status, _, verify = visit(sign_in, "/verify")
    code = docker("php", "scripts/read-otp.php", EMAIL)
    status, url, dashboard = visit(sign_in, "/verify", {"_csrf": csrf(verify), "code": code})
    assert status == 200 and url.endswith("/dashboard")
    print("Registration, duplicate handling, and first sign in passed.")
finally:
    docker(
        "php", "-r",
        'require "app/bootstrap.php"; $p=\\CyberRoot\\SerendibBank\\Core\\Database::connect(); '
        '$s=$p->prepare("SELECT customer_id FROM users WHERE email=?"); $s->execute([$argv[1]]); '
        '$id=$s->fetchColumn(); if ($id !== false) { '
        '$p->prepare("DELETE FROM accounts WHERE customer_id=?")->execute([$id]); '
        '$p->prepare("DELETE FROM users WHERE email=?")->execute([$argv[1]]); '
        '$p->prepare("DELETE FROM customers WHERE id=?")->execute([$id]); }',
        "--", EMAIL,
    )
