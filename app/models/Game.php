<?php
declare(strict_types=1);

class Game extends Model
{
    protected static string $table = 'games';

    private const COLUMNS = [
        'platform', 'external_id', 'white_player_id', 'black_player_id', 'result', 'speed',
        'clock_initial', 'clock_increment', 'white_time_left', 'black_time_left',
        'white_rating', 'black_rating', 'opening_id', 'opening_name', 'eco',
        'moves', 'termination', 'played_at',
    ];

   
    public static function insertIgnore(array $game): bool
    {
        $sql = 'INSERT IGNORE INTO games (' . implode(', ', self::COLUMNS) . ') VALUES ('
             . implode(', ', array_fill(0, count(self::COLUMNS), '?')) . ')';

        $stmt = Database::run($sql, array_map(fn(string $c) => $game[$c] ?? null, self::COLUMNS));

        return $stmt->rowCount() > 0;
    }

    
    public static function search(array $f, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (in_array($f['speed'] ?? '', Player::SPEEDS, true)) {
            $where[] = 'g.speed = ?';
            $params[] = $f['speed'];
        }

        if (in_array($f['result'] ?? '', ['1-0', '0-1', '1/2-1/2'], true)) {
            $where[] = 'g.result = ?';
            $params[] = $f['result'];
        }

        if (isset(Player::PLATFORMS[$f['platform'] ?? ''])) {
            $where[] = 'g.platform = ?';
            $params[] = $f['platform'];
        }

        if (!empty($f['opening_id'])) {
            $where[] = 'g.opening_id = ?';
            $params[] = (int) $f['opening_id'];
        }

        if (!empty($f['player_id'])) {
            $where[] = '(g.white_player_id = ? OR g.black_player_id = ?)';
            $params[] = (int) $f['player_id'];
            $params[] = (int) $f['player_id'];
        }
        if (!empty($f['versus']) && is_array($f['versus']) && count($f['versus']) === 2) {
            [$x, $y] = array_map('intval', array_values($f['versus']));
            $where[] = '((g.white_player_id = ? AND g.black_player_id = ?) OR (g.white_player_id = ? AND g.black_player_id = ?))';
            array_push($params, $x, $y, $y, $x);
        }

        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(w.username LIKE ? OR b.username LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        $from = 'FROM games g
                 JOIN players w ON w.id = g.white_player_id
                 JOIN players b ON b.id = g.black_player_id
                 WHERE ' . implode(' AND ', $where);

        $total = (int) Database::fetchValue('SELECT COUNT(*) ' . $from, $params);
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::fetchAll(
            'SELECT g.id, g.platform, g.result, g.speed, g.opening_id, g.opening_name, g.eco, g.played_at,
                    g.white_rating, g.black_rating, g.white_player_id, g.black_player_id,
                    w.username AS white_name, b.username AS black_name '
            . $from
            . ' ORDER BY g.played_at DESC, g.id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return ['rows' => $rows, 'total' => $total];
    }

   
    public static function findFull(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT g.*, w.username AS white_name, w.title AS white_title,
                    b.username AS black_name, b.title AS black_title
             FROM games g
             JOIN players w ON w.id = g.white_player_id
             JOIN players b ON b.id = g.black_player_id
             WHERE g.id = ?
             LIMIT 1',
            [$id]
        );
    }
    public static function findByExternal(string $platform, string $externalId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM games WHERE platform = ? AND external_id = ? LIMIT 1',
            [$platform, $externalId]
        );
    }
 
    public static function headToHead(int $a, int $b): array
    {
        $row = Database::fetchOne(
            "SELECT COUNT(*) AS games,
                    SUM(CASE WHEN (white_player_id = ? AND result = '1-0')
                              OR (black_player_id = ? AND result = '0-1') THEN 1 ELSE 0 END) AS a_wins,
                    SUM(CASE WHEN result = '1/2-1/2' THEN 1 ELSE 0 END) AS draws,
                    SUM(CASE WHEN (white_player_id = ? AND result = '0-1')
                              OR (black_player_id = ? AND result = '1-0') THEN 1 ELSE 0 END) AS b_wins
             FROM games
             WHERE (white_player_id = ? AND black_player_id = ?)
                OR (white_player_id = ? AND black_player_id = ?)",
            [$a, $a, $a, $a, $a, $b, $b, $a]
        );

        return [
            'games'  => (int) ($row['games'] ?? 0),
            'a_wins' => (int) ($row['a_wins'] ?? 0),
            'draws'  => (int) ($row['draws'] ?? 0),
            'b_wins' => (int) ($row['b_wins'] ?? 0),
        ];
    }
}