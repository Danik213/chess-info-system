<?php
declare(strict_types=1);


final class LichessClient
{
    private const SPEEDS = ['ultraBullet' => 'bullet', 'bullet' => 'bullet', 'blitz' => 'blitz', 'rapid' => 'rapid', 'classical' => 'classical'];

    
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
                if (is_array($p) && count($p) >= 4) {
                    $date = sprintf('%04d-%02d-%02d', $p[0], $p[1] + 1, $p[2]);
                    $result[] = ['speed' => $speed, 'date' => $date, 'rating' => (int) $p[3]];
                }
            }
        }

        return $result;
    }

    /** Останні партії гравця у нормалізованому вигляді (найновіші першими) */
    public static function getGames(string $username, int $limit): array
    {
        $query = http_build_query([
            'max'      => max(1, $limit),
            'moves'    => 'true',
            'clocks'   => 'true',
            'opening'  => 'true',
            'perfType' => 'bullet,blitz,rapid,classical',
        ]);

        $body = self::requestRaw('/games/user/' . rawurlencode($username) . '?' . $query, 'application/x-ndjson');

        if ($body === null || trim($body) === '') {
            return [];
        }

        $games = [];

        foreach (preg_split('/\R/', trim($body)) as $line) {
            if ($line === '') {
                continue;
            }

            $raw = json_decode($line, true);
            $game = is_array($raw) ? self::normalizeGame($raw) : null;

            if ($game !== null) {
                $games[] = $game;
            }
        }

        return $games;
    }
    public static function getGame(string $gameId): ?array
    {
        // експорт однієї партії живе на корені lichess.org, а не під /api
        $root = (string) preg_replace('#/api$#', '', rtrim((string) Env::get('LICHESS_API_URL', 'https://lichess.org/api'), '/'));

        $body = self::requestRaw(
            '',
            'application/json',
            $root . '/game/export/' . rawurlencode($gameId) . '?moves=true&clocks=true&opening=true'
        );

        if ($body === null) {
            return null;
        }

        $raw = json_decode($body, true);

        return is_array($raw) ? self::normalizeGame($raw) : null;
    }
    private static function normalizeGame(array $raw): ?array
    {
        $status = (string) ($raw['status'] ?? '');
        if (in_array($status, ['created', 'started', 'aborted', 'noStart'], true)) {
            return null;
        }

        if (($raw['variant'] ?? 'standard') !== 'standard') {
            return null;
        }

        $white = $raw['players']['white'] ?? [];
        $black = $raw['players']['black'] ?? [];

        // партії проти анонімів і комп'ютера пропускаємо
        if (empty($white['user']['id']) || empty($black['user']['id'])) {
            return null;
        }

        $moves = trim((string) ($raw['moves'] ?? ''));
        if ($moves === '' || empty($raw['id'])) {
            return null;
        }

        $winner = $raw['winner'] ?? null;
        $result = $winner === 'white' ? '1-0' : ($winner === 'black' ? '0-1' : '1/2-1/2');

        $side = fn(array $p): array => [
            'external_id' => (string) $p['user']['id'],
            'username'    => (string) ($p['user']['name'] ?? $p['user']['id']),
            'title'       => isset($p['user']['title']) ? (string) $p['user']['title'] : null,
            'rating'      => isset($p['rating']) ? (int) $p['rating'] : null,
        ];

        // Lichess віддає час у сотих частках секунди
        $clocks = [];
        foreach ($raw['clocks'] ?? [] as $c) {
            $clocks[] = is_numeric($c) ? $c / 100 : 0;
        }

        return [
            'external_id'     => (string) $raw['id'],
            'white'           => $side($white),
            'black'           => $side($black),
            'result'          => $result,
            'speed'           => self::SPEEDS[$raw['speed'] ?? ''] ?? 'other',
            'clock_initial'   => isset($raw['clock']['initial']) ? (int) $raw['clock']['initial'] : null,
            'clock_increment' => isset($raw['clock']['increment']) ? (int) $raw['clock']['increment'] : null,
            'clocks'          => $clocks,
            'eco'             => $raw['opening']['eco'] ?? null,
            'opening'         => $raw['opening']['name'] ?? null,
            'moves'           => $moves,
            'termination'     => $status,
            'played_at'       => (int) (($raw['createdAt'] ?? 0) / 1000),
        ];
    }

    /** JSON-запит; null означає 404 */
    private static function request(string $path): ?array
    {
        $body = self::requestRaw($path, 'application/json');

        if ($body === null) {
            return null;
        }

        $data = json_decode($body, true);

        if (!is_array($data)) {
            throw new RuntimeException('Lichess повернув некоректну відповідь.');
        }

        return $data;
    }

    
        /** GET-запит; повертає тіло відповіді або null для 404 */
    private static function requestRaw(string $path, string $accept, ?string $fullUrl = null): ?string
    {
        $base = rtrim((string) Env::get('LICHESS_API_URL', 'https://lichess.org/api'), '/');

        $headers = [
            'Accept: ' . $accept,
            'User-Agent: ChessPassport-CourseWork/1.0',
        ];

        $token = Env::get('LICHESS_TOKEN', '');
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        [$code, $body] = HttpClient::get($fullUrl ?? ($base . $path), $headers, 'Lichess');

        if ($code === 404) {
            return null;
        }

        if ($code === 429) {
            throw new RuntimeException('Lichess тимчасово обмежив кількість запитів. Спробуйте через хвилину.');
        }

        if ($code !== 200) {
            HttpClient::log('lichess: HTTP ' . $code . ' для ' . ($fullUrl ?? $path));
            throw new RuntimeException('Lichess повернув помилку (код ' . $code . '). Спробуйте пізніше.');
        }

        return $body;
    }
}