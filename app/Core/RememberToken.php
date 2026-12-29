<?php

namespace App\Core;

use Cycle\Database\DatabaseInterface;

/**
 * "Remember me" tokens. The cookie holds a random token and the database only
 * its hash, so tokens can be revoked and a leaked table cannot be used to
 * sign in.
 */
class RememberToken
{
    private const TABLE = 'remember_tokens';

    public static function issue(int $userId, int $lifetime): string
    {
        $token = bin2hex(random_bytes(32));
        $database = self::database();

        $database->delete(self::TABLE, ['expires_at' => ['<=' => time()]])->run();
        $database->insert(self::TABLE)->values([
            'user_id' => $userId,
            'token_hash' => self::hash($token),
            'expires_at' => time() + $lifetime,
        ])->run();

        return $token;
    }

    /**
     * The user the token belongs to, or null if it is unknown or has expired.
     */
    public static function userId(mixed $token): ?int
    {
        if (!self::isWellFormed($token)) {
            return null;
        }

        $row = self::database()->select('user_id')->from(self::TABLE)
            ->where('token_hash', self::hash($token))
            ->where('expires_at', '>', time())
            ->run()->fetch();

        return $row ? (int) $row['user_id'] : null;
    }

    public static function revoke(mixed $token): void
    {
        if (self::isWellFormed($token)) {
            self::database()->delete(self::TABLE, ['token_hash' => self::hash($token)])->run();
        }
    }

    /**
     * Call this when a password changes.
     */
    public static function revokeAllFor(int $userId): void
    {
        self::database()->delete(self::TABLE, ['user_id' => $userId])->run();
    }

    private static function isWellFormed(mixed $token): bool
    {
        return is_string($token) && preg_match('/^[0-9a-f]{64}$/D', $token) === 1;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function database(): DatabaseInterface
    {
        return ORMHelper::getDatabaseManager()->database();
    }
}
