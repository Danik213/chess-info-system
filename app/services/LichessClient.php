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
            'platform'         => 'lichess',
            'external_id'      => (string) $raw['id'],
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

   
        /** Виконати GET-запит. null означає 404. */
    private static function request(string $path): ?array
    {
        $base = rtrim((string) Env::get('LICHESS_API_URL', 'https://lichess.org/api'), '/');

        $headers = [
            'Accept: application/json',
            'User-Agent: ChessPassport-CourseWork/1.0',
        ];

        $token = Env::get('LICHESS_TOKEN', '');
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        [$code, $body] = HttpClient::get($base . $path, $headers, 'Lichess');

        if ($code === 404) {
            return null;
        }

        if ($code === 429) {
            throw new RuntimeException('Lichess тимчасово обмежив кількість запитів. Спробуйте через хвилину.');
        }

        if ($code !== 200) {
            HttpClient::log('lichess: HTTP ' . $code . ' для ' . $path);
            throw new RuntimeException('Lichess повернув помилку (код ' . $code . '). Спробуйте пізніше.');
        }

        $data = json_decode($body, true);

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
        
      
    public static function getRatingHistory(string $username): array
    {
        $raw = self::request('/user/' . rawurlencode($username) . '/rating-history');

        if ($raw === null) {
            return [];
        }

        $names = ['Bullet' => 'bullet', 'Blitz' => 'blitz', 'Rapid' => 'rapid', 'Classical' => 'classical'];
        $result = [];

        foreach ($raw as $series) {
            $speed = $names[$series['name'] ?? ''] ?? null;
            if ($speed === null) {
                continue;
            }

            foreach ($series['points'] ?? [] as $p) {
                if (!is_array($p) || count($p) < 4) {
                    continue;
                }

               
                $date = sprintf('%04d-%02d-%02d', $p[0], $p[1] + 1, $p[2]);
                $result[] = ['speed' => $speed, 'date' => $date, 'rating' => (int) $p[3]];
            }
        }

        return $result;
    }
}