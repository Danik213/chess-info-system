<?php
declare(strict_types=1);


final class ReportService
{
    public const TYPES = [
        'players'     => 'Рейтинг гравців',
        'openings'    => 'Статистика дебютів',
        'tournaments' => 'Підсумки турнірів',
    ];

   
    public static function build(string $type, int $limit): array
    {
        $limit = max(1, min(50000, $limit));

        return match ($type) {
            'players'     => self::players($limit),
            'openings'    => self::openings($limit),
            'tournaments' => self::tournaments($limit),
            default       => throw new InvalidArgumentException('Невідомий звіт.'),
        };
    }

    private static function players(int $limit): array
    {
        $data = Database::fetchAll(
            'SELECT platform, username, title, country, rating_bullet, rating_blitz, rating_rapid,
                    rating_classical, games_total, wins, draws, losses
             FROM players
             WHERE games_total > 0 OR rating_bullet IS NOT NULL OR rating_blitz IS NOT NULL
                OR rating_rapid IS NOT NULL OR rating_classical IS NOT NULL
             ORDER BY COALESCE(rating_rapid, rating_blitz, rating_bullet, rating_classical, 0) DESC, username ASC
             LIMIT ' . $limit
        );

        $rows = [];
        foreach ($data as $p) {
            $rows[] = [
                Player::PLATFORMS[$p['platform']] ?? $p['platform'],
                $p['username'],
                (string) ($p['title'] ?? ''),
                (string) ($p['country'] ?? ''),
                self::num($p['rating_bullet']),
                self::num($p['rating_blitz']),
                self::num($p['rating_rapid']),
                self::num($p['rating_classical']),
                (int) $p['games_total'],
                (int) $p['wins'],
                (int) $p['draws'],
                (int) $p['losses'],
                percent((int) $p['wins'], (int) $p['games_total']),
            ];
        }

        return [
            'title'   => self::TYPES['players'],
            'columns' => ['Платформа', 'Гравець', 'Титул', 'Країна', 'Куля', 'Бліц', 'Рапід', 'Класика',
                          'Партій', 'Перемог', 'Нічиїх', 'Поразок', '% перемог'],
            'rows'    => $rows,
        ];
    }

    private static function openings(int $limit): array
    {
        $data = Database::fetchAll(
            "SELECT o.eco, o.name, COUNT(g.id) AS games,
                    SUM(g.result = '1-0') AS white_wins,
                    SUM(g.result = '1/2-1/2') AS draws,
                    SUM(g.result = '0-1') AS black_wins
             FROM openings o
             JOIN games g ON g.opening_id = o.id
             GROUP BY o.id, o.eco, o.name
             ORDER BY games DESC, o.eco ASC
             LIMIT " . $limit
        );

        $rows = [];
        foreach ($data as $o) {
            $games = (int) $o['games'];
            $rows[] = [
                $o['eco'],
                $o['name'],
                $games,
                (int) $o['white_wins'],
                (int) $o['draws'],
                (int) $o['black_wins'],
                percent((int) $o['white_wins'], $games),
            ];
        }

        return [
            'title'   => self::TYPES['openings'],
            'columns' => ['ECO', 'Дебют', 'Партій', 'Перемоги білих', 'Нічиї', 'Перемоги чорних', '% перемог білих'],
            'rows'    => $rows,
        ];
    }

    private static function tournaments(int $limit): array
    {
        $data = Database::fetchAll(
            'SELECT t.name AS tournament, c.name AS club, t.start_date, t.status,
                    r.place, u.username, r.games_played, r.points
             FROM tournament_results r
             JOIN tournaments t ON t.id = r.tournament_id
             JOIN clubs c ON c.id = t.club_id
             JOIN users u ON u.id = r.user_id
             ORDER BY t.start_date DESC, t.id DESC, r.place ASC, u.username ASC
             LIMIT ' . $limit
        );

        $rows = [];
        foreach ($data as $r) {
            $rows[] = [
                $r['tournament'],
                $r['club'],
                format_date($r['start_date'], false),
                Tournament::STATUSES[$r['status']] ?? $r['status'],
                (int) $r['place'],
                $r['username'],
                (int) $r['games_played'],
                (float) $r['points'],
            ];
        }

        return [
            'title'   => self::TYPES['tournaments'],
            'columns' => ['Турнір', 'Клуб', 'Дата', 'Статус', 'Місце', 'Учасник', 'Партій', 'Очки'],
            'rows'    => $rows,
        ];
    }

    /** Значення для клітинки CSV: захист від формул Excel та десяткова кома */
    public static function csvCell(mixed $value): string|int
    {
        if (is_float($value)) {
            return str_replace('.', ',', (string) $value);
        }

        if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }

        return is_int($value) ? $value : (string) $value;
    }

    private static function num(mixed $value): int|string
    {
        return $value === null ? '' : (int) $value;
    }
}