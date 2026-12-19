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

    /** Додати партію; якщо така вже є (платформа + зовнішній id), нічого не робить. true = додано. */
    public static function insertIgnore(array $game): bool
    {
        $sql = 'INSERT IGNORE INTO games (' . implode(', ', self::COLUMNS) . ') VALUES ('
             . implode(', ', array_fill(0, count(self::COLUMNS), '?')) . ')';

        $stmt = Database::run($sql, array_map(fn(string $c) => $game[$c] ?? null, self::COLUMNS));

        return $stmt->rowCount() > 0;
    }
}