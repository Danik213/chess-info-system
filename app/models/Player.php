<?php
declare(strict_types=1);

class Player extends Model
{
    protected static string $table = 'players';
        protected static array $fillable = [
        'platform', 'external_id', 'username', 'title', 'country',
        'rating_bullet', 'rating_blitz', 'rating_rapid', 'rating_classical',
        'games_total', 'wins', 'draws', 'losses', 'user_id',
    ];

    public const SPEEDS = ['bullet', 'blitz', 'rapid', 'classical'];
    public const PLATFORMS = ['lichess' => 'Lichess', 'chesscom' => 'Chess.com'];
   
        /** Рейтинг гравців для обраного контролю часу, з пошуком, платформою і пагінацією */
    public static function ranking(string $speed, string $search, int $page, int $perPage, string $platform = ''): array
    {
        $speed = in_array($speed, self::SPEEDS, true) ? $speed : 'rapid';
        $col = 'rating_' . $speed; // назва колонки береться лише з білого списку

        $where = "`{$col}` IS NOT NULL";
        $params = [];

        if (isset(self::PLATFORMS[$platform])) {
            $where .= ' AND platform = ?';
            $params[] = $platform;
        }

        if ($search !== '') {
            $where .= ' AND username LIKE ?';
            $params[] = '%' . addcslashes($search, '%_\\') . '%';
        }

        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM players WHERE {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::fetchAll(
            "SELECT id, platform, username, title, country, `{$col}` AS rating, games_total, wins, draws, losses
             FROM players
             WHERE {$where}
             ORDER BY `{$col}` DESC, id ASC
             LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return ['rows' => $rows, 'total' => $total, 'speed' => $speed, 'offset' => $offset];
    }

    /** Створити гравця або оновити наявного (за платформою й зовнішнім id). Повертає id. */
    public static function upsertFromPlatform(array $d): int
    {
        Database::run(
            'INSERT INTO players
                (platform, external_id, username, title, country, rating_bullet, rating_blitz, rating_rapid,
                 rating_classical, games_total, wins, draws, losses)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                username = VALUES(username), title = VALUES(title), country = VALUES(country),
                rating_bullet = VALUES(rating_bullet), rating_blitz = VALUES(rating_blitz),
                rating_rapid = VALUES(rating_rapid), rating_classical = VALUES(rating_classical),
                games_total = VALUES(games_total), wins = VALUES(wins),
                draws = VALUES(draws), losses = VALUES(losses),
                updated_at = CURRENT_TIMESTAMP',
            [
                $d['platform'], $d['external_id'], $d['username'], $d['title'], $d['country'],
                $d['rating_bullet'], $d['rating_blitz'], $d['rating_rapid'], $d['rating_classical'],
                $d['games_total'], $d['wins'], $d['draws'], $d['losses'],
            ]
        );

        return (int) Database::fetchValue(
            'SELECT id FROM players WHERE platform = ? AND external_id = ?',
            [$d['platform'], $d['external_id']]
        );
    }

   
    public static function openingStats(int $id, int $limit = 6): array
    {
        return Database::fetchAll(
            "SELECT COALESCE(opening_name, 'Не визначено') AS name, eco,
                    COUNT(*) AS games,
                    SUM(CASE WHEN (white_player_id = ? AND result = '1-0')
                              OR (black_player_id = ? AND result = '0-1') THEN 1 ELSE 0 END) AS wins,
                    SUM(CASE WHEN result = '1/2-1/2' THEN 1 ELSE 0 END) AS draws
             FROM games
             WHERE white_player_id = ? OR black_player_id = ?
             GROUP BY opening_name, eco
             ORDER BY games DESC, name ASC
             LIMIT " . (int) $limit,
            [$id, $id, $id, $id]
        );
    }

   
    public static function recentGames(int $id, int $limit = 10): array
    {
        return Database::fetchAll(
            'SELECT g.id, g.result, g.speed, g.opening_name, g.played_at,
                    g.white_player_id, g.black_player_id,
                    w.username AS white_name, b.username AS black_name
             FROM games g
             JOIN players w ON w.id = g.white_player_id
             JOIN players b ON b.id = g.black_player_id
             WHERE g.white_player_id = ? OR g.black_player_id = ?
             ORDER BY g.played_at DESC
             LIMIT ' . (int) $limit,
            [$id, $id]
        );
    }


    public static function ratingHistory(int $id): array
    {
        $rows = Database::fetchAll(
            'SELECT played_at, speed, white_player_id, white_rating, black_rating
             FROM games
             WHERE white_player_id = ? OR black_player_id = ?
             ORDER BY played_at ASC',
            [$id, $id]
        );

        $history = [];
        foreach ($rows as $r) {
            $rating = (int) $r['white_player_id'] === $id ? $r['white_rating'] : $r['black_rating'];
            if ($rating !== null) {
                $history[] = [
                    'played_at' => $r['played_at'],
                    'speed'     => $r['speed'],
                    'rating'    => (int) $rating,
                ];
            }
        }

        return $history;
    }
        
    public static function saveRatingHistory(int $playerId, array $points): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            Database::run('DELETE FROM rating_history WHERE player_id = ?', [$playerId]);

            foreach (array_chunk($points, 500) as $chunk) {
                $marks = implode(', ', array_fill(0, count($chunk), '(?, ?, ?, ?)'));
                $params = [];

                foreach ($chunk as $p) {
                    array_push($params, $playerId, $p['speed'], $p['date'], $p['rating']);
                }

                Database::run(
                    "INSERT IGNORE INTO rating_history (player_id, speed, recorded_on, rating) VALUES {$marks}",
                    $params
                );
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function chartSeries(int $id): array
    {
        $rows = Database::fetchAll(
            'SELECT speed, recorded_on, rating FROM rating_history WHERE player_id = ? ORDER BY recorded_on ASC',
            [$id]
        );

        $series = [];
        foreach ($rows as $r) {
            $series[$r['speed']][] = [$r['recorded_on'], (int) $r['rating']];
        }

        if ($series !== []) {
            return $series;
        }

        foreach (self::ratingHistory($id) as $h) {
            if (in_array($h['speed'], self::SPEEDS, true)) {
                $series[$h['speed']][] = [$h['played_at'], $h['rating']];
            }
        }

        return $series;
    }
        
    public static function ensureStub(string $platform, string $externalId, string $username, ?string $title): int
    {
        Database::run(
            'INSERT INTO players (platform, external_id, username, title) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = COALESCE(title, VALUES(title))',
            [
                $platform,
                mb_substr($externalId, 0, 40),
                mb_substr($username, 0, 40),
                $title !== null ? mb_substr($title, 0, 10) : null,
            ]
        );

        return (int) Database::fetchValue(
            'SELECT id FROM players WHERE platform = ? AND external_id = ?',
            [$platform, mb_substr($externalId, 0, 40)]
        );
    }
       
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT id, platform, username, title, rating_bullet, rating_blitz, rating_rapid, games_total
             FROM players
             WHERE user_id = ?
             ORDER BY platform ASC, username ASC',
            [$userId]
        );
    }

    /** Прив'язати гравця до акаунта (якщо він ще не прив'язаний до когось іншого) */
    public static function linkToUser(int $playerId, int $userId): void
    {
        Database::run(
            'UPDATE players SET user_id = ? WHERE id = ? AND (user_id IS NULL OR user_id = ?)',
            [$userId, $playerId, $userId]
        );
    }
        /** Гравці для вибору у формі порівняння (з рейтингом, плюс обов'язково вказані id) */
    public static function selectable(array $includeIds = []): array
    {
        $ids = array_values(array_filter(array_map('intval', $includeIds), fn(int $i): bool => $i > 0));
        $extra = $ids ? ' OR id IN (' . implode(',', $ids) . ')' : '';

        return Database::fetchAll(
            'SELECT id, username, platform
             FROM players
             WHERE rating_bullet IS NOT NULL OR rating_blitz IS NOT NULL
                OR rating_rapid IS NOT NULL OR rating_classical IS NOT NULL' . $extra . '
             ORDER BY username ASC
             LIMIT 500'
        );
    }

    public static function localStats(int $id): array
    {
        $row = Database::fetchOne(
            "SELECT
                SUM(CASE WHEN white_player_id = ? THEN 1 ELSE 0 END) AS white_games,
                SUM(CASE WHEN white_player_id = ?
                         THEN (CASE result WHEN '1-0' THEN 1 WHEN '1/2-1/2' THEN 0.5 ELSE 0 END) ELSE 0 END) AS white_points,
                SUM(CASE WHEN black_player_id = ? THEN 1 ELSE 0 END) AS black_games,
                SUM(CASE WHEN black_player_id = ?
                         THEN (CASE result WHEN '0-1' THEN 1 WHEN '1/2-1/2' THEN 0.5 ELSE 0 END) ELSE 0 END) AS black_points
             FROM games
             WHERE white_player_id = ? OR black_player_id = ?",
            [$id, $id, $id, $id, $id, $id]
        );

        return [
            'white_games'  => (int) ($row['white_games'] ?? 0),
            'white_points' => (float) ($row['white_points'] ?? 0),
            'black_games'  => (int) ($row['black_games'] ?? 0),
            'black_points' => (float) ($row['black_points'] ?? 0),
        ];
    }
       
    public static function stale(string $scope, string $platform, int $limit): array
    {
        $empty = 'games_total = 0 AND rating_bullet IS NULL AND rating_blitz IS NULL
                  AND rating_rapid IS NULL AND rating_classical IS NULL';

        $where = $scope === 'stubs' ? $empty : "NOT ({$empty})";
        $params = [];

        if (isset(self::PLATFORMS[$platform])) {
            $where .= ' AND platform = ?';
            $params[] = $platform;
        }

        return Database::fetchAll(
            "SELECT id, platform, external_id, username FROM players
             WHERE {$where}
             ORDER BY updated_at ASC, id ASC
             LIMIT " . max(1, (int) $limit),
            $params
        );
    }

    /** Позначити, що гравця перевіряли (щоб не вибирати його знову одразу) */
    public static function touch(int $id): void
    {
        Database::run('UPDATE players SET updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
    }
}