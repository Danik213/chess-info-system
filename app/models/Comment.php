<?php
declare(strict_types=1);

class Comment extends Model
{
    protected static string $table = 'comments';
    protected static array $fillable = ['game_id', 'user_id', 'body', 'status'];

    /** Видимі коментарі до партії від старих до нових */
    public static function forGame(int $gameId): array
    {
        return Database::fetchAll(
            "SELECT c.id, c.body, c.created_at, u.username
             FROM comments c
             JOIN users u ON u.id = c.user_id
             WHERE c.game_id = ? AND c.status = 'visible'
             ORDER BY c.created_at ASC, c.id ASC",
            [$gameId]
        );
    }

   
    public static function moderationList(string $status, int $page, int $perPage): array
    {
        $where = '1 = 1';
        $params = [];

        if (in_array($status, ['visible', 'hidden'], true)) {
            $where = 'c.status = ?';
            $params[] = $status;
        }

        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM comments c WHERE {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::fetchAll(
            "SELECT c.id, c.body, c.status, c.created_at, c.game_id,
                    u.username, w.username AS white_name, b.username AS black_name
             FROM comments c
             JOIN users u ON u.id = c.user_id
             JOIN games g ON g.id = c.game_id
             JOIN players w ON w.id = g.white_player_id
             JOIN players b ON b.id = g.black_player_id
             WHERE {$where}
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return ['rows' => $rows, 'total' => $total];
    }
}