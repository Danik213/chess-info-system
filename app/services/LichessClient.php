<?php
declare(strict_types=1);


final class LichessClient
{

    public static function getUser(string $username): ?array
    {
        $raw = self::request('/user/' . rawurlencode($username));

        if ($raw === null || !empty($raw['disabled']) || !empty($raw['closed'])) {
            return null;
        }

        $perfs = $raw['perfs'] ?? [];
        $count = $raw['count'] ?? [];
        $profile = $raw['profile'] ?? [];


        $rating = function (string $key) use ($perfs): ?int {
            $perf = $perfs[$key] ?? null;
            if (!is_array($perf) || empty($perf['games']) || !isset($perf['rating'])) {
                return null;
            }
            return (int) $perf['rating'];
        };

        $country = $profile['flag'] ?? $profile['country'] ?? null;

        return [
            'lichess_id'       => (string) $raw['id'],
            'username'         => (string) $raw['username'],
            'title'            => isset($raw['title']) ? mb_substr((string) $raw['title'], 0, 10) : null,
            'country'          => is_string($country) && $country !== '' ? mb_substr($country, 0, 5) : null,
            'rating_bullet'    => $rating('bullet'),
            'rating_blitz'     => $rating('blitz'),
            'rating_rapid'     => $rating('rapid'),
            'rating_classical' => $rating('classical'),
            'games_total'      => (int) ($count['all'] ?? 0),
            'wins'             => (int) ($count['win'] ?? 0),
            'draws'            => (int) ($count['draw'] ?? 0),
            'losses'           => (int) ($count['loss'] ?? 0),
        ];
    }

   
    private static function request(string $path): ?array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('На сервері не ввімкнено розширення cURL.');
        }

        $base = rtrim((string) Env::get('LICHESS_API_URL', 'https://lichess.org/api'), '/');

        $headers = [
            'Accept: application/json',
            'User-Agent: ChessPassport-CourseWork/1.0',
        ];

        $token = Env::get('LICHESS_TOKEN', '');
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        $body = curl_exec($ch);

        if ($body === false) {
            self::log('cURL: ' . curl_error($ch));
            throw new RuntimeException('Не вдалося з\'єднатися з Lichess. Перевірте інтернет-з\'єднання.');
        }

        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if ($code === 404) {
            return null;
        }

        if ($code === 429) {
            throw new RuntimeException('Lichess тимчасово обмежив кількість запитів. Спробуйте через хвилину.');
        }

        if ($code !== 200) {
            self::log('HTTP ' . $code . ' для ' . $path);
            throw new RuntimeException('Lichess повернув помилку (код ' . $code . '). Спробуйте пізніше.');
        }

        $data = json_decode((string) $body, true);

        if (!is_array($data)) {
            throw new RuntimeException('Lichess повернув некоректну відповідь.');
        }

        return $data;
    }

    private static function log(string $message): void
    {
        $dir = ROOT_PATH . '/storage/logs';
        if (is_dir($dir)) {
            error_log('[' . date('Y-m-d H:i:s') . '] lichess: ' . $message . PHP_EOL, 3, $dir . '/error.log');
        }
    }
}