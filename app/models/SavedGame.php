<?php
declare(strict_types=1);

class SavedGame extends Model
{
    protected static string $table = 'saved_games';
    protected static array $fillable = ['user_id', 'game_id', 'note'];

    public static function findFor(int $userId, int $gameId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM saved_games WHERE user_id = ? AND game_id = ? LIMIT 1',
            [$userId, $gameId]
        );
    }

    /** Зберегти партію в особисті або оновити нотатку */
    public static function upsert(int $userId, int $gameId, ?string $note): void
    {
        Database::run(
            'INSERT INTO saved_games (user_id, game_id, note) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE note = VALUES(note)',
            [$userId, $gameId, $note]
        );
    }

    public static function remove(int $userId, int $gameId): void
    {
        Database::run('DELETE FROM saved_games WHERE user_id = ? AND game_id = ?', [$userId, $gameId]);
    }

    /**
     * Збережені партії користувача з нотатками.
     * @return array{rows: array, total: int}
     */
    public static function forUser(int $userId, int $page, int $perPage): array
    {
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM saved_games WHERE user_id = ?', [$userId]);
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::fetchAll(
            'SELECT s.game_id, s.note, s.created_at AS saved_at,
                    g.result, g.speed, g.opening_name, g.played_at, g.platform,
                    w.username AS white_name, b.username AS black_name
             FROM saved_games s
             JOIN games g ON g.id = s.game_id
             JOIN players w ON w.id = g.white_player_id
             JOIN players b ON b.id = g.black_player_id
             WHERE s.user_id = ?
             ORDER BY s.created_at DESC, s.game_id DESC
             LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            [$userId]
        );

        return ['rows' => $rows, 'total' => $total];
    }
}