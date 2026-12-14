param(
    [switch]$Start,
    [switch]$Rebuild
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $projectRoot

if (-not (Test-Path -LiteralPath '.env')) {
    throw 'The .env file is missing. On the first run, copy .env.example to .env and set local database passwords.'
}

$port = 8080
$managementHost = 'manage.localhost'
foreach ($line in Get-Content -LiteralPath '.env') {
    if ($line -match '^\s*APP_PORT\s*=\s*([0-9]+)\s*(?:#.*)?$') {
        $port = [int]$Matches[1]
    }
    if ($line -match '^\s*MANAGEMENT_HOST\s*=\s*([A-Za-z0-9.-]+)\s*(?:#.*)?$') {
        $managementHost = $Matches[1]
    }
}
if ($port -lt 1 -or $port -gt 65535) {
    throw 'APP_PORT in .env must be between 1 and 65535.'
}

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    throw 'Docker is unavailable. Install Docker Desktop, then reopen PowerShell.'
}
try {
    docker version --format '{{.Server.Version}}' *> $null
} catch {
    throw 'Docker Desktop is not running or this Windows account cannot access its engine.'
}
if ($LASTEXITCODE -ne 0) {
    throw 'Docker Desktop is not running or this Windows account cannot access its engine.'
}

docker compose config --quiet
if ($LASTEXITCODE -ne 0) {
    throw 'Compose configuration failed. Check .env and compose.yaml.'
}

if ($Rebuild) {
    $Start = $true
}
if ($Start) {
    if ($Rebuild) {
        docker compose up -d --build
    } else {
        docker compose up -d --no-build
    }
    if ($LASTEXITCODE -ne 0) {
        throw 'The containers did not start. For a new image use -Rebuild; otherwise check docker compose logs --tail=80 web db.'
    }
}

$running = @(docker compose ps --status running --services)
if ($LASTEXITCODE -ne 0 -or 'web' -notin $running -or 'db' -notin $running) {
    throw 'The web and database containers must both be running. Use -Start or inspect docker compose ps.'
}

docker compose exec -T --user www-data web php scripts/doctor.php
if ($LASTEXITCODE -ne 0) {
    throw 'Application checks failed. Inspect the messages above and docker compose logs --tail=80 web db.'
}

$url = "http://127.0.0.1:$port"
$publicStatus = & curl.exe --silent --show-error --output NUL --write-out '%{http_code}' --max-time 15 "$url/"
if ($LASTEXITCODE -ne 0 -or $publicStatus -ne '200') {
    throw "The public home page did not return HTTP 200 ($publicStatus). Check docker compose logs --tail=80 web."
}

$managementStatus = & curl.exe --silent --show-error --output NUL --write-out '%{http_code}' --max-time 15 --header "Host: $managementHost" "$url/login"
if ($LASTEXITCODE -ne 0 -or $managementStatus -ne '200') {
    throw "The management sign-in did not return HTTP 200 ($managementStatus). Check docker compose logs --tail=80 web."
}

Write-Host "Ready: public site $url/"
Write-Host "Ready: management sign-in http://${managementHost}:$port/login"
