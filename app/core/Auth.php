<?php
declare(strict_types=1);


final class Auth
{
    
    public static function init(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('chess_sid');
        session_start();
    }

    
    public static function login(array $user): void
    {
        
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'       => (int) $user['id'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'role'     => $user['role'],
        ];
    }

   
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => 'Lax',
            ]);
        }

        session_destroy();
    }

    
    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

   
    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['user']['id'] : null;
    }

    
    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    
    public static function hasRole(array|string $roles): bool
    {
        if (!self::check()) {
            return false;
        }

        $roles = (array) $roles;
        return in_array(self::role(), $roles, true);
    }

    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    public static function isModerator(): bool
    {
        return self::hasRole(['moderator', 'admin']);
    }

    
    public static function canManage(int $ownerId): bool
    {
        if (!self::check()) {
            return false;
        }

        return self::id() === $ownerId || self::isModerator();
    }

    public static function canDelete(int $ownerId): bool
    {
        if (!self::check()) {
            return false;
        }

        return self::id() === $ownerId || self::isAdmin();
    }

    private function __construct() {}
        
    public static function refresh(array $user): void
    {
        if (self::check()) {
            $_SESSION['user']['username'] = $user['username'];
            $_SESSION['user']['email'] = $user['email'];
        }
    }
        
    public static function sync(): void
    {
        if (!self::check()) {
            return;
        }

        $row = Database::fetchOne(
            'SELECT id, username, email, role, is_active FROM users WHERE id = ? LIMIT 1',
            [self::id()]
        );

        if ($row === null || (int) $row['is_active'] !== 1) {
            self::logout();
            self::init();
            flash('error', 'Сесію завершено: акаунт недоступний.');
            return;
        }

        $_SESSION['user'] = [
            'id'       => (int) $row['id'],
            'username' => $row['username'],
            'email'    => $row['email'],
            'role'     => $row['role'],
        ];
    }
}