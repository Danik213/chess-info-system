<?php
declare(strict_types=1);

class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'username', 'email', 'password_hash', 'role',
        'lichess_username', 'chesscom_username', 'is_active',
    ];

    /** Знайти за email або нікнеймом (для входу) */
    public static function findByLogin(string $login): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1',
            [$login, $login]
        );
    }

    public static function emailExists(string $email): bool
    {
        return Database::fetchValue('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0;
    }

    /** Чи використовує цей email інший користувач (не вказаний id) */
    public static function emailTakenByOther(string $email, int $exceptId): bool
    {
        return Database::fetchValue(
            'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
            [$email, $exceptId]
        ) > 0;
    }

    public static function usernameExists(string $username): bool
    {
        return Database::fetchValue('SELECT COUNT(*) FROM users WHERE username = ?', [$username]) > 0;
    }

    /** Створити звичайного користувача; роль із форми ніколи не береться */
    public static function register(string $username, string $email, string $password): int
    {
        return self::create([
            'username'      => $username,
            'email'         => mb_strtolower($email),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'user',
        ]);
    }

    public static function setPassword(int $id, string $password): void
    {
        self::update($id, ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
    }
}