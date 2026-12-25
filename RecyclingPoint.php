<?php
declare(strict_types=1);

final class RecyclingPoint extends Model
{
    protected static string $table = 'recycling_points';
    protected static array $fillable = ['name', 'address', 'accepted_types', 'opening_hours', 'description', 'latitude', 'longitude', 'is_active'];

    public static function active(string $q = ''): array
    {
        if ($q !== '') {
            return static::fetchAll(
                'SELECT * FROM recycling_points WHERE is_active = 1 AND (name LIKE ? OR address LIKE ? OR accepted_types LIKE ?) ORDER BY name',
                ["%$q%", "%$q%", "%$q%"]
            );
        }
        return static::fetchAll('SELECT * FROM recycling_points WHERE is_active = 1 ORDER BY name');
    }
}
