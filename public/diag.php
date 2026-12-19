<?php
define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/app/core/Env.php';
Env::load(ROOT_PATH . '/.env');

header('Content-Type: text/plain; charset=utf-8');

$base = rtrim(Env::get('LICHESS_API_URL', 'https://lichess.org/api'), '/');
$url = $base . '/user/DrNykterstein/rating-history';

echo 'PHP: ' . PHP_VERSION . "\n";
echo 'URL: ' . $url . "\n\n";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_HTTPHEADER     => ['Accept: application/json', 'User-Agent: ChessPassport-CourseWork/1.0'],
]);

$body = curl_exec($ch);

echo 'Помилка cURL: ' . (curl_error($ch) ?: 'немає') . "\n";
echo 'HTTP-код: ' . curl_getinfo($ch, CURLINFO_RESPONSE_CODE) . "\n";
echo 'Content-Type: ' . curl_getinfo($ch, CURLINFO_CONTENT_TYPE) . "\n";
echo 'Довжина відповіді: ' . strlen((string) $body) . " байт\n\n";
echo "Початок відповіді:\n" . substr((string) $body, 0, 400) . "\n\n";

$data = json_decode((string) $body, true);

if (is_array($data)) {
    echo 'JSON: масив, елементів ' . count($data) . "\n";
    foreach ($data as $series) {
        echo '  ' . ($series['name'] ?? '?') . ': ' . count($series['points'] ?? []) . " точок\n";
    }
} else {
    echo 'JSON не розібрано: ' . json_last_error_msg() . "\n";
}