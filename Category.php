<?php
declare(strict_types=1);

/** Catégories de réclamations. */
final class Category extends Model
{
    protected static string $table = 'categories';
    protected static array $fillable = ['name', 'description', 'icon', 'color', 'department_id'];

    public static function allWithStats(): array
    {
        return static::fetchAll(
            'SELECT cat.*, d.name AS department_name, COUNT(c.id) AS complaints_count
             FROM categories cat
             LEFT JOIN departments d ON d.id = cat.department_id
             LEFT JOIN complaints c ON c.category_id = cat.id
             GROUP BY cat.id ORDER BY cat.name'
        );
    }

    public static function options(): array
    {
        return static::fetchAll('SELECT id, name, description, icon, color, department_id FROM categories ORDER BY id');
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (int) static::fetchValue('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?', [$name, $exceptId ?? 0]) > 0;
    }
}
