<?php
declare(strict_types=1);

/**
 * Клієнт Chess.com Published-Data API (публічний, без ключа).
 * Профіль і рейтинги беруться двома запитами: /player/{нік} та /player/{нік}/stats.
 * Chess.com не є афілійованим із цією системою.
 */
final class ChessComClient
{
    private const BASE = 'https://api.chess.com/pub';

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

        // загальний рахунок = сума за всіма форматами
        $wins = $draws = $losses = 0;
        foreach (['bullet', 'blitz', 'rapid', 'daily'] as $mode) {
            $record = $stats['chess_' . $mode]['record'] ?? [];
            $wins   += (int) ($record['win'] ?? 0);
            $draws  += (int) ($record['draw'] ?? 0);
            $losses += (int) ($record['loss'] ?? 0);
        }

        // нік з оригінальним регістром береться з адреси профілю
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