<?php
declare(strict_types=1);

/**
 * Валідатори форм. Кожна функція повертає рядок з помилкою або null (все гаразд).
 *
 * Приклад у контролері:
 *   $errors = collect_errors([
 *       'username' => validate_username($username),
 *       'email'    => validate_email($email),
 *       'password' => validate_password($password),
 *   ]);
 *   if ($errors) { with_errors($errors); with_old($_POST); redirect('/register'); }
 */

/** Зібрати лише непорожні помилки: ['email' => 'Некоректний email'] */
function collect_errors(array $checks): array
{
    return array_filter($checks, fn($error) => $error !== null);
}

/** Обов'язкове поле */
function validate_required(string $value, string $label): ?string
{
    return trim($value) === '' ? "Поле «{$label}» обов'язкове." : null;
}

/** Довжина тексту в символах (коректно для кирилиці) */
function validate_length(string $value, string $label, int $min, int $max): ?string
{
    $len = mb_strlen(trim($value));

    if ($len < $min) {
        return "Поле «{$label}» має містити щонайменше {$min} симв.";
    }

    if ($len > $max) {
        return "Поле «{$label}» має містити не більше {$max} симв.";
    }

    return null;
}

/** Нікнейм на сайті: 3-30 символів, латиниця, цифри, _ і - */
function validate_username(string $value): ?string
{
    $value = trim($value);

    if ($value === '') {
        return 'Введіть нікнейм.';
    }

    if (!preg_match('/^[A-Za-z0-9_-]{3,30}$/', $value)) {
        return 'Нікнейм: 3-30 символів, лише латиниця, цифри, «_» і «-».';
    }

    return null;
}

/** Email */
function validate_email(string $value): ?string
{
    $value = trim($value);

    if ($value === '') {
        return 'Введіть email.';
    }

    if (mb_strlen($value) > 120 || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return 'Некоректна адреса email.';
    }

    return null;
}

/**
 * Пароль: 8-72 символи, хоча б одна літера і одна цифра.
 * Верхня межа 72 байти пов'язана з обмеженням алгоритму bcrypt.
 */
function validate_password(string $value): ?string
{
    if ($value === '') {
        return 'Введіть пароль.';
    }

    if (mb_strlen($value) < 8) {
        return 'Пароль має містити щонайменше 8 символів.';
    }

    if (strlen($value) > 72) {
        return 'Пароль занадто довгий (не більше 72 байт).';
    }

    if (!preg_match('/\p{L}/u', $value) || !preg_match('/\d/', $value)) {
        return 'Пароль має містити хоча б одну літеру й одну цифру.';
    }

    return null;
}

/** Підтвердження пароля */
function validate_password_confirm(string $password, string $confirm): ?string
{
    return $password !== $confirm ? 'Паролі не збігаються.' : null;
}

/** Нік на Lichess: 2-30 символів, латиниця, цифри, _ і - (порожнє значення допускається) */
function validate_lichess_username(string $value, bool $required = false): ?string
{
    $value = trim($value);

    if ($value === '') {
        return $required ? 'Введіть нік на Lichess.' : null;
    }

    if (!preg_match('/^[A-Za-z0-9_-]{2,30}$/', $value)) {
        return 'Нік Lichess: 2-30 символів, лише латиниця, цифри, «_» і «-».';
    }

    return null;
}

/** Нікнейм гравця на шаховій платформі (Lichess чи Chess.com) */
function validate_nickname(string $value, bool $required = false): ?string
{
    $value = trim($value);

    if ($value === '') {
        return $required ? 'Введіть нікнейм гравця.' : null;
    }

    if (!preg_match('/^[A-Za-z0-9_-]{2,30}$/', $value)) {
        return 'Нікнейм гравця: 2-30 символів, лише латиниця, цифри, «_» і «-».';
    }

    return null;
}

/** Значення має бути з дозволеного списку (ролі, статуси, контроль часу) */
function validate_in(string $value, array $allowed, string $label): ?string
{
    return in_array($value, $allowed, true) ? null : "Некоректне значення поля «{$label}».";
}

/** Дата у форматі РРРР-ММ-ДД */
function validate_date(string $value, string $label): ?string
{
    $date = DateTime::createFromFormat('Y-m-d', $value);

    if ($date === false || $date->format('Y-m-d') !== $value) {
        return "Некоректна дата в полі «{$label}».";
    }

    return null;
}

/** Ціле число в діапазоні */
function validate_int_range(string $value, string $label, int $min, int $max): ?string
{
    if (!preg_match('/^-?\d+$/', $value)) {
        return "Поле «{$label}» має бути цілим числом.";
    }

    $number = (int) $value;

    if ($number < $min || $number > $max) {
        return "Поле «{$label}» має бути від {$min} до {$max}.";
    }

    return null;
}