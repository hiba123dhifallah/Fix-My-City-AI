<?php
declare(strict_types=1);

/** Services municipaux. */
final class Department extends Model
{
    protected static string $table = 'departments';
    protected static array $fillable = ['name', 'description', 'email', 'phone'];

    public static function allWithStats(): array
    {
        return static::fetchAll(
            "SELECT d.*,
                (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.role = 'agent') AS agents_count,
                (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id) AS complaints_count
             FROM departments d ORDER BY d.name"
        );
    }

    public static function options(): array
    {
        return static::fetchAll('SELECT id, name FROM departments ORDER BY name');
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (int) static::fetchValue('SELECT COUNT(*) FROM departments WHERE name = ? AND id <> ?', [$name, $exceptId ?? 0]) > 0;
    }
}
