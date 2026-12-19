<?php
declare(strict_types=1);

/**
 * Клієнт Chess.com Published-Data API (публічний, без ключа).
 * Chess.com не є афілійованим із цією системою.
 */
final class ChessComClient
{
    private const BASE = 'https://api.chess.com/pub';
    private const MAX_MONTHS = 6; // скільки останніх місяців архіву переглядати за один імпорт

    /** Профіль у форматі таблиці players; null, якщо гравця немає або акаунт закрито */
    public static function getUser(string $username): ?array
    {
        $key = rawurlencode(mb_strtolower($username));

        $profile = self::request('/player/' . $key);

        if ($profile === null || str_starts_with((string) ($profile['status'] ?? ''), 'closed')) {
            return null;
        }

        $stats = self::request('/player/' . $key . '/stats') ?? [];

        $rating = function (string $mode) use ($stats): ?int {
            $value = $stats['chess_' . $mode]['last']['rating'] ?? null;
            return $value !== null ? (int) $value : null;
        };

        $wins = $draws = $losses = 0;
        foreach (['bullet', 'blitz', 'rapid', 'daily'] as $mode) {
            $record = $stats['chess_' . $mode]['record'] ?? [];
            $wins   += (int) ($record['win'] ?? 0);
            $draws  += (int) ($record['draw'] ?? 0);
            $losses += (int) ($record['loss'] ?? 0);
        }

        $display = isset($profile['url'])
            ? basename((string) parse_url((string) $profile['url'], PHP_URL_PATH))
            : (string) ($profile['username'] ?? $username);

        $country = isset($profile['country']) ? strtoupper(basename((string) $profile['country'])) : null;

        return [
            'platform'         => 'chesscom',
            'external_id'      => mb_strtolower($display),
            'username'         => $display,
            'title'            => isset($profile['title']) ? mb_substr((string) $profile['title'], 0, 10) : null,
            'country'          => $country !== null && $country !== '' ? mb_substr($country, 0, 5) : null,
            'rating_bullet'    => $rating('bullet'),
            'rating_blitz'     => $rating('blitz'),
            'rating_rapid'     => $rating('rapid'),
            'rating_classical' => null, // на Chess.com такого формату немає
            'games_total'      => $wins + $draws + $losses,
            'wins'             => $wins,
            'draws'            => $draws,
            'losses'           => $losses,
        ];
    }

    /** Останні партії гравця у нормалізованому вигляді (найновіші першими) */
    public static function getGames(string $username, int $limit): array
    {
        $key = rawurlencode(mb_strtolower($username));

        $archives = self::request('/player/' . $key . '/games/archives');
        $urls = $archives['archives'] ?? [];

        if (!is_array($urls) || $urls === []) {
            return [];
        }

        $result = [];
        $months = 0;

        foreach (array_reverse($urls) as $archiveUrl) {
            if ($months >= self::MAX_MONTHS || count($result) >= $limit) {
                break;
            }
            $months++;

            $path = (string) preg_replace('#^https://api\.chess\.com/pub#', '', (string) $archiveUrl);
            if (!str_starts_with($path, '/player/')) {
                continue;
            }

            $month = self::request($path);
            if ($month === null) {
                continue;
            }

            foreach (array_reverse($month['games'] ?? []) as $raw) {
                $game = is_array($raw) ? self::normalizeGame($raw) : null;

                if ($game !== null) {
                    $result[] = $game;
                }

                if (count($result) >= $limit) {
                    break;
                }
            }
        }

        return $result;
    }

    private static function normalizeGame(array $raw): ?array
    {
        if (($raw['rules'] ?? '') !== 'chess' || empty($raw['pgn']) || empty($raw['uuid'])) {
            return null;
        }

        $white = $raw['white'] ?? [];
        $black = $raw['black'] ?? [];

        if (empty($white['username']) || empty($black['username'])) {
            return null;
        }

        $wr = (string) ($white['result'] ?? '');
        $br = (string) ($black['result'] ?? '');

        if ($wr === 'win') {
            $result = '1-0';
            $termination = $br;
        } elseif ($br === 'win') {
            $result = '0-1';
            $termination = $wr;
        } else {
            $result = '1/2-1/2';
            $termination = $wr;
        }

        // PGN: заголовки, порожній рядок, ходи з коментарями про час
        $parts = preg_split('/\R\s*\R/', (string) $raw['pgn'], 2);
        $headers = $parts[0] ?? '';
        $text = $parts[1] ?? '';

        $clocks = [];
        if (preg_match_all('/\[%clk (\d+):(\d+):(\d+(?:\.\d+)?)\]/', $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $c) {
                $clocks[] = (int) $c[1] * 3600 + (int) $c[2] * 60 + (float) $c[3];
            }
        }

        $moves = (string) preg_replace('/\{[^}]*\}/', ' ', $text);
        $moves = (string) preg_replace('/\d+\.{1,3}/', ' ', $moves);
        $moves = (string) preg_replace('/\s*(1-0|0-1|1\/2-1\/2|\*)\s*$/', '', $moves);
        $moves = trim((string) preg_replace('/\s+/', ' ', $moves));

        if ($moves === '') {
            return null;
        }

        $eco = preg_match('/\[ECO "([A-E]\d\d)"\]/', $headers, $e) ? $e[1] : null;
        $opening = preg_match('/\[ECOUrl "([^"]+)"\]/', $headers, $u) ? self::openingName($u[1]) : null;

        [$initial, $increment] = self::parseTimeControl((string) ($raw['time_control'] ?? ''));

        $speed = in_array($raw['time_class'] ?? '', ['bullet', 'blitz', 'rapid'], true) ? $raw['time_class'] : 'other';

        $side = fn(array $p): array => [
            'external_id' => mb_strtolower((string) $p['username']),
            'username'    => (string) $p['username'],
            'title'       => null,
            'rating'      => isset($p['rating']) ? (int) $p['rating'] : null,
        ];

        return [
            'external_id'     => (string) $raw['uuid'],
            'white'           => $side($white),
            'black'           => $side($black),
            'result'          => $result,
            'speed'           => $speed,
            'clock_initial'   => $initial,
            'clock_increment' => $increment,
            'clocks'          => $clocks,
            'eco'             => $eco,
            'opening'         => $opening,
            'moves'           => $moves,
            'termination'     => $termination,
            'played_at'       => (int) ($raw['end_time'] ?? 0),
        ];
    }

    /** "180+2" → [180, 2]; "600" → [600, 0]; денні партії ("1/86400") → [null, null] */
    private static function parseTimeControl(string $tc): array
    {
        if (preg_match('/^(\d+)(?:\+(\d+))?$/', $tc, $m)) {
            return [(int) $m[1], (int) ($m[2] ?? 0)];
        }

        return [null, null];
    }

    /** Назва дебюту з посилання Chess.com: ".../openings/Sicilian-Defense-Najdorf-6.Be3" → "Sicilian Defense Najdorf" */
    private static function openingName(string $url): ?string
    {
        $slug = basename((string) parse_url($url, PHP_URL_PATH));
        $slug = (string) preg_replace('/-\d+\..*$/', '', $slug);
        $name = trim(str_replace('-', ' ', $slug));

        return $name !== '' ? $name : null;
    }

    /** GET-запит до PubAPI. null означає, що даних немає (404 або 410). */
    private static function request(string $path): ?array
    {
        $userAgent = 'ChessPassport-CourseWork/1.0';
        $contact = Env::get('APP_CONTACT', '');
        if ($contact !== '') {
            $userAgent .= ' (contact: ' . $contact . ')';
        }

        [$code, $body] = HttpClient::get(
            self::BASE . $path,
            ['Accept: application/json', 'User-Agent: ' . $userAgent],
            'Chess.com'
        );

        if ($code === 404 || $code === 410) {
            return null;
        }

        if ($code === 429) {
            throw new RuntimeException('Chess.com тимчасово обмежив кількість запитів. Спробуйте через хвилину.');
        }

        if ($code !== 200) {
            HttpClient::log('chesscom: HTTP ' . $code . ' для ' . $path);
            throw new RuntimeException('Chess.com повернув помилку (код ' . $code . '). Спробуйте пізніше.');
        }

        $data = json_decode($body, true);

        if (!is_array($data)) {
            throw new RuntimeException('Chess.com повернув некоректну відповідь.');
        }

        return $data;
    }
}