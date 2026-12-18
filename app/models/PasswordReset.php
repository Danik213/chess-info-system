<?php
declare(strict_types=1);


class PasswordReset
{

    public static function createFor(int $userId): string
    {

        Database::run('DELETE FROM password_resets WHERE expires_at < ?', [date('Y-m-d H:i:s')]);
        Database::run('DELETE FROM password_resets WHERE user_id = ?', [$userId]);

        $token = bin2hex(random_bytes(32));
        $ttl = Env::int('RESET_TOKEN_TTL_MINUTES', 60);

        Database::run(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$userId, hash('sha256', $token), date('Y-m-d H:i:s', time() + $ttl * 60)]
        );

        return $token;
    }

    /** Знайти чинний токен (не використаний і не прострочений) або null */
    public static function findValid(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return Database::fetchOne(
            'SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?
             LIMIT 1',
            [hash('sha256', $token), date('Y-m-d H:i:s')]
        );
    }


    public static function markUsed(int $userId): void
    {
        Database::run(
            'UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL',
            [date('Y-m-d H:i:s'), $userId]
        );
    }
}