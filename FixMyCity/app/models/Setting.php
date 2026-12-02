<?php
declare(strict_types=1);

/** Paramètres de la plateforme (clé / valeur). */
final class Setting extends Model
{
    protected static string $table = 'settings';

    public const KEYS = [
        'contact_email'   => 'E-mail de contact',
        'contact_phone'   => 'Téléphone',
        'contact_address' => 'Adresse',
        'about_text'      => 'Présentation (pied de page)',
        'facebook_url'    => 'Lien Facebook',
        'instagram_url'   => 'Lien Instagram',
        'twitter_url'     => 'Lien X / Twitter',
        'linkedin_url'    => 'Lien LinkedIn',
    ];

    private static ?array $cache = null;

    public static function allValues(): array
    {
        if (self::$cache === null) {
            $rows = static::fetchAll('SELECT setting_key, setting_value FROM settings');
            self::$cache = array_column($rows, 'setting_value', 'setting_key');
        }
        return self::$cache;
    }

    /** Variante tolérante aux erreurs (utilisée par les layouts et pages d'erreur). */
    public static function safeAll(): array
    {
        try {
            return static::allValues();
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function saveMany(array $values): void
    {
        static::transaction(static function () use ($values) {
            foreach ($values as $key => $value) {
                static::execute(
                    'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                    [$key, $value]
                );
            }
        });
        self::$cache = null;
    }
}
