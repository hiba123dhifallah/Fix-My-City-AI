<?php
declare(strict_types=1);

/**
 * Connexion PDO unique (singleton) à MySQL/MariaDB.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $lastError = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]);
                self::$pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                self::$lastError = $e->getMessage();
                throw $e;
            }
        }
        return self::$pdo;
    }

    public static function isConnected(): bool
    {
        return self::$pdo !== null;
    }

    public static function lastError(): ?string
    {
        return self::$lastError;
    }
}
