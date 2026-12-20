<?php
declare(strict_types=1);

class Opening extends Model
{
    protected static string $table = 'openings';
    protected static array $fillable = ['eco', 'name', 'moves', 'description'];

    /** ECO-групи: перша літера коду дебюту */
    public const GROUPS = [
        'A' => 'Фланговi та нетипові',
        'B' => 'Напіввідкриті',
        'C' => 'Відкриті',
        'D' => 'Закриті',
        'E' => 'Індійські захисти',
    ];

    
    public static function resolve(?string $eco, ?string $name): ?int
    {
        $eco = $eco !== null ? mb_substr(trim($eco), 0, 4) : '';
        $name = $name !== null ? mb_substr(trim($name), 0, 150) : '';

        if ($eco === '' || $name === '') {
            return null;
        }

        Database::run('INSERT IGNORE INTO openings (eco, name) VALUES (?, ?)', [$eco, $name]);

        $id = Database::fetchValue('SELECT id FROM openings WHERE eco = ? AND name = ? LIMIT 1', [$eco, $name]);

        return $id !== null ? (int) $id : null;
    }

    
    public static function listing(string $group, string $search, bool $playedOnly, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (isset(self::GROUPS[$group])) {
            $where[] = 'o.eco LIKE ?';
            $params[] = $group . '%';
        }

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where[] = '(o.name LIKE ? OR o.eco LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        if ($playedOnly) {
            $where[] = 'EXISTS (SELECT 1 FROM games x WHERE x.opening_id = o.id)';
        }

        $cond = implode(' AND ', $where);

        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM openings o WHERE {$cond}", $params);
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::fetchAll(
            "SELECT o.id, o.eco, o.name,
                    COUNT(g.id) AS games,
                    COALESCE(SUM(g.result = '1-0'), 0) AS white_wins,
                    COALESCE(SUM(g.result = '1/2-1/2'), 0) AS draws,
                    COALESCE(SUM(g.result = '0-1'), 0) AS black_wins
             FROM openings o
             LEFT JOIN games g ON g.opening_id = o.id
             WHERE {$cond}
             GROUP BY o.id, o.eco, o.name
             ORDER BY games DESC, o.eco ASC, o.name ASC
             LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return ['rows' => $rows, 'total' => $total];
    }

   
    public static function stats(int $id): array
    {
        $row = Database::fetchOne(
            "SELECT COUNT(*) AS games,
                    COALESCE(SUM(result = '1-0'), 0) AS white_wins,
                    COALESCE(SUM(result = '1/2-1/2'), 0) AS draws,
                    COALESCE(SUM(result = '0-1'), 0) AS black_wins
             FROM games WHERE opening_id = ?",
            [$id]
        );

        return [
            'games'      => (int) ($row['games'] ?? 0),
            'white_wins' => (int) ($row['white_wins'] ?? 0),
            'draws'      => (int) ($row['draws'] ?? 0),
            'black_wins' => (int) ($row['black_wins'] ?? 0),
        ];
    }

    
    public static function topPlayers(int $id, int $limit = 5): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.username, p.platform, COUNT(*) AS games,
                    SUM(CASE WHEN (g.white_player_id = p.id AND g.result = '1-0')
                              OR (g.black_player_id = p.id AND g.result = '0-1') THEN 1 ELSE 0 END) AS wins
             FROM games g
             JOIN players p ON p.id IN (g.white_player_id, g.black_player_id)
             WHERE g.opening_id = ?
             GROUP BY p.id, p.username, p.platform
             ORDER BY games DESC, p.username ASC
             LIMIT " . (int) $limit,
            [$id]
        );
    }
        
    public static function exists(string $eco, string $name, int $exceptId = 0): bool
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM openings WHERE eco = ? AND name = ? AND id <> ?',
            [$eco, $name, $exceptId]
        ) > 0;
    }
}