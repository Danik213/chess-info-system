<?php
declare(strict_types=1);

class Opening extends Model
{
    protected static string $table = 'openings';
    protected static array $fillable = ['eco', 'name', 'moves', 'description'];

    /**
     * Знайти дебют за кодом ECO і назвою, а якщо його ще немає в довіднику, додати.
     * Повертає id або null, якщо дебют у партії не визначено.
     */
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
}