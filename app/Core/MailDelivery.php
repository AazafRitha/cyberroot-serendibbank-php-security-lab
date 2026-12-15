<?php

declare(strict_types=1);

namespace CyberRoot\SerendibBank\Core;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class MailDelivery
{
    public static function sendSignInCode(string $email, string $code): void
    {
        self::sendCode($email, $code, 'Your SerendibBank sign-in code');
    }

    public static function sendRegistrationCode(string $email, string $code): void
    {
        self::sendCode($email, $code, 'Verify your SerendibBank account');
    }

    private static function sendCode(string $email, string $code, string $subject): void
    {
        $transport = strtolower((string) (getenv('MAIL_TRANSPORT') ?: 'outbox'));
        if ($transport === 'outbox') {
            OtpOutbox::deliver($email, $code);
            return;
        }
        if ($transport !== 'smtp') {
            throw new RuntimeException('Verification delivery is not configured.');
        }

        self::sendSmtpMessage(
            $email,
            $subject,
            "Your SerendibBank verification code is {$code}.\n\nIt expires in 5 minutes. If you did not request this code, you can ignore this message.\n",
            'Verification email delivery failed.'
        );
    }

    public static function sendTestMessage(string $email): void
    {
        if (strtolower((string) (getenv('MAIL_TRANSPORT') ?: 'outbox')) !== 'smtp') {
            throw new RuntimeException('SMTP transport is not active.');
        }

        self::sendSmtpMessage(
            $email,
            'SerendibBank email delivery check',
            "This message confirms that the SerendibBank server can submit email through its configured SMTP service.\n\nThis is not a sign-in code.\n",
            'Email delivery check failed.'
        );
    }

    private static function sendSmtpMessage(string $email, string $subject, string $body, string $logMessage): void
    {
        $host = trim((string) getenv('SMTP_HOST'));
        $from = trim((string) getenv('MAIL_FROM_ADDRESS'));
        $port = filter_var(getenv('SMTP_PORT') ?: '587', FILTER_VALIDATE_INT);
        $encryption = strtolower((string) (getenv('SMTP_ENCRYPTION') ?: 'starttls'));
        if ($host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL) ||
            $port === false || $port < 1 || $port > 65535 ||
            !in_array($encryption, ['starttls', 'smtps', 'none'], true) ||
            ($encryption === 'none' && !in_array($host, ['mailpit', 'localhost', '127.0.0.1'], true))) {
            throw new RuntimeException('Verification delivery is not configured.');
        }

        $mailer = new PHPMailer(true);
        try {
            $mailer->isSMTP();
            $mailer->Host = $host;
            $mailer->Port = $port;
            $mailer->Timeout = 10;
            $mailer->SMTPAutoTLS = false;
            $mailer->SMTPAuth = (string) getenv('SMTP_USERNAME') !== '';
            $mailer->Username = (string) getenv('SMTP_USERNAME');
            $mailer->Password = (string) getenv('SMTP_PASSWORD');
            if ($encryption === 'starttls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'smtps') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }
            $mailer->setFrom($from, (string) (getenv('MAIL_FROM_NAME') ?: 'SerendibBank'));
            $mailer->addAddress($email);
            $mailer->CharSet = 'UTF-8';
            $mailer->isHTML(false);
            $mailer->Subject = $subject;
            $mailer->Body = $body;
            $mailer->send();
        } catch (MailException $exception) {
            error_log($logMessage);
            throw new RuntimeException('Verification delivery is unavailable.', 0, $exception);
        }
    }
}
