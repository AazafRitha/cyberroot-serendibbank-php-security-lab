<?php

declare(strict_types=1);

use CyberRoot\SerendibBank\Core\Database;

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli' || count($argv) > 2 || (count($argv) === 2 && $argv[1] !== '--require-smtp')) {
    fwrite(STDERR, "Usage: php scripts/doctor.php [--require-smtp]\n");
    exit(1);
}

$requireSmtp = in_array('--require-smtp', $argv, true);
$failures = [];

if (extension_loaded('pdo_mysql') && class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
    fwrite(STDOUT, "OK  PHP database and mail dependencies are available.\n");
} else {
    $failures[] = 'PHP database or mail dependency is missing.';
}

try {
    $pdo = Database::connect();
    $pdo->query('SELECT 1');
    $applied = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    $migrationFiles = array_map('basename', glob(dirname(__DIR__) . '/database/migrations/*.sql') ?: []);
    $pending = array_diff($migrationFiles, $applied);
    if ($pending !== []) {
        $failures[] = 'Database migrations have not all been applied. Recreate the web service.';
    } else {
        fwrite(STDOUT, "OK  Database is reachable and migrations are applied.\n");
    }
} catch (Throwable $exception) {
    $failures[] = 'Database is unavailable or the migration table is missing.';
}

$root = dirname(__DIR__);
$volumesWritable = true;
foreach (['var/otp', 'var/identity', 'public/uploads'] as $directory) {
    if (!is_dir($root . '/' . $directory) || !is_writable($root . '/' . $directory)) {
        $failures[] = $directory . ' is not writable by the web container.';
        $volumesWritable = false;
    }
}
if ($volumesWritable) {
    fwrite(STDOUT, "OK  OTP, identity, and upload volumes are writable.\n");
}

$transport = strtolower(trim((string) (getenv('MAIL_TRANSPORT') ?: 'outbox')));
if ($transport === 'outbox') {
    if ($requireSmtp) {
        $failures[] = 'MAIL_TRANSPORT is outbox; remote users will not receive email codes.';
    } else {
        fwrite(STDOUT, "INFO  OTP delivery uses the local outbox.\n");
    }
} elseif ($transport === 'smtp') {
    $host = trim((string) getenv('SMTP_HOST'));
    $from = trim((string) getenv('MAIL_FROM_ADDRESS'));
    $port = filter_var(getenv('SMTP_PORT') ?: '587', FILTER_VALIDATE_INT);
    $encryption = strtolower((string) (getenv('SMTP_ENCRYPTION') ?: 'starttls'));
    $username = (string) getenv('SMTP_USERNAME');
    $password = (string) getenv('SMTP_PASSWORD');
    if ($host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL) ||
        $port === false || $port < 1 || $port > 65535 ||
        !in_array($encryption, ['starttls', 'smtps', 'none'], true) ||
        ($encryption === 'none' && !in_array($host, ['mailpit', 'localhost', '127.0.0.1'], true)) ||
        ($username !== '' && $password === '')) {
        $failures[] = 'SMTP settings are incomplete or invalid.';
    } else {
        fwrite(STDOUT, "OK  SMTP settings are present. Delivery still needs an inbox test.\n");
    }
} else {
    $failures[] = 'MAIL_TRANSPORT must be outbox or smtp.';
}

foreach ($failures as $failure) {
    fwrite(STDERR, "FAIL  {$failure}\n");
}
exit($failures === [] ? 0 : 1);
