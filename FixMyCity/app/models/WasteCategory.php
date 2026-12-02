<?php
declare(strict_types=1);

/** Catégories pédagogiques de tri (plastique, verre, papier...). */
final class WasteCategory extends Model
{
    protected static string $table = 'waste_categories';
    protected static array $fillable = ['name', 'description', 'items', 'instructions', 'bin_label', 'color', 'icon', 'is_recyclable', 'sort_order'];

    public static function ordered(): array
    {
        return static::fetchAll('SELECT * FROM waste_categories ORDER BY sort_order, name');
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (int) static::fetchValue('SELECT COUNT(*) FROM waste_categories WHERE name = ? AND id <> ?', [$name, $exceptId ?? 0]) > 0;
    }
}
