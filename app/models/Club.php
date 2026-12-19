<?php
declare(strict_types=1);

class Club extends Model
{
    protected static string $table = 'clubs';
    protected static array $fillable = ['name', 'description', 'owner_id'];

    /**
     * Список клубів із кількістю учасників і турнірів.
     * @return array{rows: array, total: int}
     */
    public static function listing(string $search, int $page, int $perPage): array
    {
        $where = '1 = 1';
        $params = [];

        if ($search !== '') {
            $where = 'c.name LIKE ?';
            $params[] = '%' . addcslashes($search, '%_\\') . '%';
        }

        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM clubs c WHERE {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::fetchAll(
            "SELECT c.id, c.name, c.description, c.created_at, u.username AS owner_name,
                    (SELECT COUNT(*) FROM club_members m WHERE m.club_id = c.id) AS members,
                    (SELECT COUNT(*) FROM tournaments t WHERE t.club_id = c.id) AS tournaments
             FROM clubs c
             JOIN users u ON u.id = c.owner_id
             WHERE {$where}
             ORDER BY members DESC, c.created_at DESC, c.id DESC
             LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return ['rows' => $rows, 'total' => $total];
    }

   
    public static function findFull(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT c.*, u.username AS owner_name
             FROM clubs c
             JOIN users u ON u.id = c.owner_id
             WHERE c.id = ?
             LIMIT 1',
            [$id]
        );
    }

   
    public static function members(int $clubId): array
    {
        return Database::fetchAll(
            'SELECT u.id, u.username, u.lichess_username, u.chesscom_username, m.joined_at
             FROM club_members m
             JOIN users u ON u.id = m.user_id
             WHERE m.club_id = ?
             ORDER BY m.joined_at ASC, u.username ASC',
            [$clubId]
        );
    }

    public static function isMember(int $clubId, int $userId): bool
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM club_members WHERE club_id = ? AND user_id = ?',
            [$clubId, $userId]
        ) > 0;
    }

    public static function addMember(int $clubId, int $userId): void
    {
        Database::run('INSERT IGNORE INTO club_members (club_id, user_id) VALUES (?, ?)', [$clubId, $userId]);
    }

    public static function removeMember(int $clubId, int $userId): void
    {
        Database::run('DELETE FROM club_members WHERE club_id = ? AND user_id = ?', [$clubId, $userId]);
    }

    
    public static function nameExists(string $name, int $exceptId = 0): bool
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM clubs WHERE name = ? AND id <> ?',
            [$name, $exceptId]
        ) > 0;
    }

    
    public static function createWithOwner(string $name, ?string $description, int $ownerId): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $id = self::create(['name' => $name, 'description' => $description, 'owner_id' => $ownerId]);
            Database::run('INSERT INTO club_members (club_id, user_id) VALUES (?, ?)', [$id, $ownerId]);
            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT c.id, c.name, c.owner_id,
                    (SELECT COUNT(*) FROM club_members m2 WHERE m2.club_id = c.id) AS members
             FROM club_members m
             JOIN clubs c ON c.id = m.club_id
             WHERE m.user_id = ?
             ORDER BY c.name ASC',
            [$userId]
        );
    }
}