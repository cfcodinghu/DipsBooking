<?php

declare(strict_types=1);

namespace App\Application\Business;

use App\Engine\Database;
use App\Engine\LoginToken;
use App\Engine\Mailer;

/**
 * Accepting a team invitation (TeamService::deliverInvitation mints the link).
 *
 * The link is single-use and expires (LoginToken::INVITATION_EXPIRY_HOURS). It
 * never signs anyone in: accepting it sends a sign-in code to the invited
 * mailbox, and the normal code flow (and D2's per-request membership check)
 * takes over from there.
 */
final class InvitationService
{
    /**
     * The invitation behind a token, while it can still be accepted.
     *
     * @return array{email: string, business: string}|null
     */
    public static function pending(string $token): ?array
    {
        $email = LoginToken::peekInvitation($token);
        return $email === null ? null : self::member($email);
    }

    /**
     * Use the invitation and send a sign-in code to the invited address.
     *
     * Membership is checked before the token is spent, so an invitation to a
     * deactivated member or a suspended business stays unusable either way.
     *
     * @return array{email: string, sent: bool}|null null when the invitation cannot be accepted
     */
    public static function accept(string $token, string $ip): ?array
    {
        if (self::pending($token) === null) {
            return null;
        }
        $email = LoginToken::consumeInvitation($token);
        if ($email === null) {
            return null;
        }
        $otp = LoginToken::createOtp($email, $ip);
        if (!$otp['success']) {
            return ['email' => $email, 'sent' => false];
        }
        $mail = Mailer::sendLoginCode($email, $otp['code']);

        return ['email' => $email, 'sent' => $mail['sent']];
    }

    /** @return array{email: string, business: string}|null */
    private static function member(string $email): ?array
    {
        $row = Database::query(
            "SELECT t.`name` AS business
             FROM `business_users` u
             JOIN `tenants` t ON t.`id` = u.`tenant_id` AND t.`status` != 'archived'
             WHERE u.`email` = ? AND u.`is_active` = 1
             LIMIT 1",
            [$email]
        )[0] ?? null;

        return $row === null ? null : ['email' => $email, 'business' => (string) $row['business']];
    }
}
