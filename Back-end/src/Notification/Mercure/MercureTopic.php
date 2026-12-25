<?php

namespace App\Notification\Mercure;

/**
 * Private Mercure topic dedicated to one user's notification stream.
 */
final class MercureTopic
{
    public const PREFIX = 'http://yallead.local/notifications/';

    private function __construct()
    {
    }

    public static function forUser(int|string $userId): string
    {
        return self::PREFIX.ltrim((string) $userId, '/');
    }

    public static function userIdFrom(string $topic): ?string
    {
        if (!str_starts_with($topic, self::PREFIX)) {
            return null;
        }
        $id = substr($topic, strlen(self::PREFIX));

        return ctype_digit($id) ? $id : null;
    }
}
