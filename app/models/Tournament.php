<?php
declare(strict_types=1);

class Tournament extends Model
{
    protected static string $table = 'tournaments';
    protected static array $fillable = ['club_id', 'name', 'start_date', 'status', 'created_by'];

    public const STATUSES = [
        'planned'  => 'Запланований',
        'ongoing'  => 'Триває',
        'finished' => 'Завершений',
    ];

    /** Турніри клубу, найновіші першими */
    public static function forClub(int $clubId): array
    {
        return Database::fetchAll(
            'SELECT id, name, start_date, status
             FROM tournaments
             WHERE club_id = ?
             ORDER BY start_date DESC, id DESC',
            [$clubId]
        );
    }

    /** Турнір з назвою клубу та id його власника (для перевірки прав) */
    public static function findFull(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT t.*, c.name AS club_name, c.owner_id AS club_owner_id
             FROM tournaments t
             JOIN clubs c ON c.id = t.club_id
             WHERE t.id = ?
             LIMIT 1',
            [$id]
        );
    }

   
    public static function results(int $tournamentId): array
    {
        return Database::fetchAll(
            'SELECT r.user_id, r.games_played, r.points, r.place, u.username
             FROM tournament_results r
             JOIN users u ON u.id = r.user_id
             WHERE r.tournament_id = ?
             ORDER BY r.place ASC, u.username ASC',
            [$tournamentId]
        );
    }

   
    public static function saveResults(int $tournamentId, array $rows): void
    {
        uasort($rows, fn(array $a, array $b): int => $b['points'] <=> $a['points']);

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            Database::run('DELETE FROM tournament_results WHERE tournament_id = ?', [$tournamentId]);

            $position = 0;
            $place = 0;
            $previous = null;

            foreach ($rows as $userId => $row) {
                $position++;

                if ($previous === null || $row['points'] !== $previous) {
                    $place = $position;
                    $previous = $row['points'];
                }

                Database::run(
                    'INSERT INTO tournament_results (tournament_id, user_id, games_played, points, place)
                     VALUES (?, ?, ?, ?, ?)',
                    [$tournamentId, (int) $userId, $row['games'], $row['points'], $place]
                );
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}