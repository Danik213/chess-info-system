<?php
declare(strict_types=1);

class Comment extends Model
{
    protected static string $table = 'comments';
    protected static array $fillable = ['game_id', 'user_id', 'body', 'status'];

    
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
}