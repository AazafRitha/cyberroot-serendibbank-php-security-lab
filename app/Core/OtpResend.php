<?php

declare(strict_types=1);

namespace CyberRoot\SerendibBank\Core;

use CyberRoot\SerendibBank\Models\User;
use Throwable;

final class OtpResend
{
    private const COOLDOWN_SECONDS = 30;
    private const MAX_RESENDS = 3;

    /** @param array<string, mixed> $pending */
    public static function waitSeconds(array $pending): int
    {
        return max(0, (int) ($pending['next_resend_at'] ?? 0) - time());
    }

    /** @param array<string, mixed> $pending */
    public static function limitReached(array $pending): bool
    {
        return (int) ($pending['resend_count'] ?? 0) >= self::MAX_RESENDS;
    }

    /** @param array<int, string> $allowedRoles */
    public static function request(array $allowedRoles): string
    {
        $pending = Auth::pendingLogin();
        if ($pending === null) {
            return 'expired';
        }
        if (self::limitReached($pending)) {
            return 'limit';
        }
        if (self::waitSeconds($pending) > 0) {
            return 'cooldown';
        }

        $user = (new User(Database::connect()))->findByEmail((string) ($pending['email'] ?? ''));
        if ($user === false || (int) $user['is_active'] !== 1 ||
            (int) $user['id'] !== (int) ($pending['id'] ?? 0) ||
            (int) $user['session_version'] !== (int) ($pending['session_version'] ?? -1) ||
            !in_array($user['role'], $allowedRoles, true)) {
            unset($_SESSION['pending_login']);
            return 'expired';
        }

        do {
            $code = str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
            $codeHash = hash('sha256', $code);
        } while (hash_equals((string) $pending['code_hash'], $codeHash));

        try {
            if (!empty($_SESSION['registration_pending'])) {
                MailDelivery::sendRegistrationCode((string) $user['email'], $code);
            } else {
                MailDelivery::sendSignInCode((string) $user['email'], $code);
            }
        } catch (Throwable $exception) {
            return 'unavailable';
        }

        $sentAt = time();
        $_SESSION['pending_login']['code_hash'] = $codeHash;
        $_SESSION['pending_login']['expires_at'] = $sentAt + 300;
        $_SESSION['pending_login']['attempts'] = 0;
        $_SESSION['pending_login']['next_resend_at'] = $sentAt + self::COOLDOWN_SECONDS;
        $_SESSION['pending_login']['resend_count'] = (int) ($pending['resend_count'] ?? 0) + 1;
        return 'sent';
    }
}
