<?php
declare(strict_types=1);


final class Throttle
{
    
    public static function attempt(string $key, int $max, int $windowSeconds): bool
    {
        $name = '_throttle_' . $key;
        $a = $_SESSION[$name] ?? null;

        if ($a === null || time() - $a['first'] > $windowSeconds) {
            $a = ['count' => 0, 'first' => time()];
        }

        if ($a['count'] >= $max) {
            $_SESSION[$name] = $a;
            return false;
        }

        $a['count']++;
        $_SESSION[$name] = $a;

        return true;
    }

    public static function reset(string $key): void
    {
        unset($_SESSION['_throttle_' . $key]);
    }
}