<?php
declare(strict_types=1);


abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    protected static array $fillable = [];

   
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM `' . static::$table . '` WHERE `' . static::$primaryKey . '` = ? LIMIT 1',
            [$id]
        );
    }

  
    public static function findBy(string $column, mixed $value): ?array
    {
        self::assertColumn($column);

        return Database::fetchOne(
            'SELECT * FROM `' . static::$table . '` WHERE `' . $column . '` = ? LIMIT 1',
            [$value]
        );
    }

  
    public static function all(string $orderBy = 'id', string $direction = 'ASC', ?int $limit = null): array
    {
        self::assertColumn($orderBy);
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $sql = 'SELECT * FROM `' . static::$table . '` ORDER BY `' . $orderBy . '` ' . $direction;
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        return Database::fetchAll($sql);
    }

   
    public static function count(): int
    {
        return (int) Database::fetchValue('SELECT COUNT(*) FROM `' . static::$table . '`');
    }

    
    public static function create(array $data): int
    {
        $data = static::filter($data);

        if ($data === []) {
            throw new InvalidArgumentException('Немає даних для створення запису.');
        }

        $columns = '`' . implode('`, `', array_keys($data)) . '`';
        $marks = implode(', ', array_fill(0, count($data), '?'));

        Database::run(
            'INSERT INTO `' . static::$table . '` (' . $columns . ') VALUES (' . $marks . ')',
            array_values($data)
        );

        return Database::lastInsertId();
    }

   
    public static function update(int $id, array $data): void
    {
        $data = static::filter($data);

        if ($data === []) {
            return;
        }

        $set = implode(', ', array_map(fn($c) => '`' . $c . '` = ?', array_keys($data)));

        Database::run(
            'UPDATE `' . static::$table . '` SET ' . $set . ' WHERE `' . static::$primaryKey . '` = ?',
            [...array_values($data), $id]
        );
    }

   
    public static function delete(int $id): void
    {
        Database::run(
            'DELETE FROM `' . static::$table . '` WHERE `' . static::$primaryKey . '` = ?',
            [$id]
        );
    }

    
    protected static function filter(array $data): array
    {
        return array_intersect_key($data, array_flip(static::$fillable));
    }

    
    private static function assertColumn(string $column): void
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            throw new InvalidArgumentException('Некоректна назва колонки: ' . $column);
        }
    }
}