<?php

declare(strict_types=1);

use CyberRoot\SerendibBank\Core\MailDelivery;

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli' || count($argv) !== 2 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/test-email.php recipient@example.com\n");
    exit(1);
}

try {
    MailDelivery::sendTestMessage($argv[1]);
} catch (Throwable $exception) {
    fwrite(STDERR, "Email test failed. Check MAIL_TRANSPORT, SMTP settings, and web container logs.\n");
    exit(1);
}

fwrite(STDOUT, "Test email submitted to SMTP for {$argv[1]}. Check that inbox and its Spam folder.\n");
