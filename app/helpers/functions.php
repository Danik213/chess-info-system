<?php
declare(strict_types=1);


function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}


function url(string $path = '/'): string
{
    $path = '/' . ltrim($path, '/');
    return Router::basePath() . ($path === '/' ? '/' : $path);
}


function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = ROOT_PATH . '/public/assets/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';

    return url('/assets/' . $path) . '?v=' . $version;
}


function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}


function redirect_back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';


    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === preg_replace('/:\d+$/', '', $host)) {
        header('Location: ' . $ref);
        exit;
    }

    redirect($fallback);
}


function flash(string $type, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$type][] = $message;
        return null;
    }

    $messages = $_SESSION['_flash'][$type] ?? [];
    unset($_SESSION['_flash'][$type]);

    return $messages === [] ? null : implode(' ', $messages);
}

function flash_all(): array
{
    $result = [];

    foreach (['success', 'error', 'info'] as $type) {
        $message = flash($type);
        if ($message !== null) {
            $result[$type] = $message;
        }
    }

    return $result;
}


function with_old(array $data): void
{
    unset($data['password'], $data['password_confirm'], $data['_csrf']);
    $_SESSION['_old'] = $data;
}

function old(string $key, string $default = ''): string
{
    $value = $_SESSION['_old'][$key] ?? $default;
    return is_string($value) ? $value : $default;
}


function clear_old(): void
{
    unset($_SESSION['_old']);
}


function with_errors(array $errors): void
{
    $_SESSION['_errors'] = $errors;
}

function field_error(string $field): ?string
{
    return $_SESSION['_errors'][$field] ?? null;
}

function clear_errors(): void
{
    unset($_SESSION['_errors']);
}


function format_date(?string $date, bool $withTime = true): string
{
    if ($date === null || $date === '') {
        return '';
    }

    $time = strtotime($date);
    if ($time === false) {
        return '';
    }

    return date($withTime ? 'd.m.Y H:i' : 'd.m.Y', $time);
}


function percent(int|float $part, int|float $total, int $precision = 1): float
{
    return $total > 0 ? round($part / $total * 100, $precision) : 0.0;
}


function result_label(string $result): string
{
    return match ($result) {
        '1-0'     => 'Перемога білих',
        '0-1'     => 'Перемога чорних',
        '1/2-1/2' => 'Нічия',
        default   => $result,
    };
}


function speed_label(string $speed): string
{
    return match ($speed) {
        'bullet'    => 'Куля',
        'blitz'     => 'Бліц',
        'rapid'     => 'Рапід',
        'classical' => 'Класика',
        default     => 'Інше',
    };
}


function role_label(string $role): string
{
    return match ($role) {
        'admin'     => 'Адміністратор',
        'moderator' => 'Модератор',
        default     => 'Користувач',
    };
}



function nav_active(string $prefix): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = Router::basePath();

    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }

    $path = '/' . trim($path, '/');

    if ($prefix === '/') {
        return $path === '/' ? 'active' : '';
    }

    return str_starts_with($path, $prefix) ? 'active' : '';
}

function termination_label(string $value): string
{
    return match (strtolower($value)) {
        'mate', 'checkmated'                               => 'Мат',
        'resign', 'resigned'                               => 'Здача',
        'outoftime', 'timeout', 'timevsinsufficient'       => 'Перевищення часу',
        'draw', 'agreed'                                   => 'Нічия за згодою',
        'stalemate'                                        => 'Пат',
        'repetition'                                       => 'Триразове повторення',
        'insufficient'                                     => 'Недостатньо матеріалу',
        '50move'                                           => 'Правило 50 ходів',
        'abandoned'                                        => 'Гравець залишив партію',
        default                                            => '',
    };
}