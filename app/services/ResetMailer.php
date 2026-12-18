<?php
declare(strict_types=1);

final class ResetMailer
{
    public static function sendReset(string $email, string $username, string $link): bool
    {
        $minutes = Env::int('RESET_TOKEN_TTL_MINUTES', 60);
        $appName = Env::get('APP_NAME', 'Chess Info System');

        $subject = 'Скидання пароля | ' . $appName;
        $body = "Вітаємо, {$username}!\n\n"
              . "Ви (або хтось інший) запросили скидання пароля.\n"
              . "Щоб задати новий пароль, перейдіть за посиланням:\n\n"
              . "{$link}\n\n"
              . "Посилання діє {$minutes} хв. і спрацює лише один раз.\n"
              . "Якщо ви цього не робили, просто проігноруйте цей лист.\n";

        if (Env::get('MAIL_MODE', 'log') === 'mail') {
            $headers = "MIME-Version: 1.0\r\n"
                     . "Content-Type: text/plain; charset=UTF-8\r\n"
                     . 'From: ' . $appName . ' <no-reply@localhost>' . "\r\n";

            return mail($email, mb_encode_mimeheader($subject, 'UTF-8'), $body, $headers);
        }

        return self::writeLog($email, $subject, $body);
    }


    private static function writeLog(string $to, string $subject, string $body): bool
    {
        $dir = ROOT_PATH . '/storage/logs';

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $entry = '[' . date('Y-m-d H:i:s') . "]\n"
               . "Кому: {$to}\n"
               . "Тема: {$subject}\n\n"
               . $body
               . "\n" . str_repeat('-', 60) . "\n";

        return file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}