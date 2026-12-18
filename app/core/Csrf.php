<?php
declare(strict_types=1);


final class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    private const FIELD_NAME  = '_csrf';

  
    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

   
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

   
    public static function verify(): void
    {
        $sent = $_POST[self::FIELD_NAME]
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';

        $known = $_SESSION[self::SESSION_KEY] ?? '';

        if ($known === '' || !is_string($sent) || !hash_equals($known, $sent)) {
            Router::error(403);
            exit;
        }
    }

    private function __construct() {}
}