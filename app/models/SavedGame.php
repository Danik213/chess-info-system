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
}