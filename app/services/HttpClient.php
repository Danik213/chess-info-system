<?php
declare(strict_types=1);

/** Спільний HTTP-клієнт (cURL) для запитів до зовнішніх API */
final class HttpClient
{
    /**
     * GET-запит.
     * @return array{0: int, 1: string} [HTTP-код, тіло відповіді]
     */
    public static function get(string $url, array $headers = [], string $source = 'сервер'): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('На сервері не ввімкнено розширення cURL.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        $body = curl_exec($ch);

        if ($body === false) {
            self::log($source . ' cURL: ' . curl_error($ch));
            throw new RuntimeException("Не вдалося з'єднатися з {$source}. Перевірте інтернет-з'єднання.");
        }

        return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string) $body];
    }

    public static function log(string $message): void
    {
        $dir = ROOT_PATH . '/storage/logs';

        if (is_dir($dir)) {
            error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, $dir . '/error.log');
        }
    }
}