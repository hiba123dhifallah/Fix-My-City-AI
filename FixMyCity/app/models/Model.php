<?php
declare(strict_types=1);

/**
 * Classe de base des modèles : CRUD générique et utilitaires SQL (PDO préparé).
 * Chaque modèle enfant définit sa table et ses colonnes modifiables ($fillable).
 */
abstract class Model
{
    protected static string $table = '';
    /** @var string[] Colonnes autorisées en création/mise à jour */
    protected static array $fillable = [];

    protected static function db(): PDO
    {
        return Database::connection();
    }

    public static function find(int $id): ?array
    {
        return static::fetchOne('SELECT * FROM `' . static::$table . '` WHERE id = ?', [$id]);
    }

    public static function all(string $orderBy = 'id DESC'): array
    {
        return static::fetchAll('SELECT * FROM `' . static::$table . '` ORDER BY ' . $orderBy);
    }

    /** Insère une ligne (colonnes filtrées par $fillable) et retourne son identifiant. */
    public static function create(array $data): int
    {
        $data = static::onlyFillable($data);
        $columns = array_keys($data);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            static::$table,
            implode(', ', array_map(static fn ($c) => "`$c`", $columns)),
            implode(', ', array_fill(0, count($columns), '?'))
        );
        static::execute($sql, array_values($data));
        return (int) static::db()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $data = static::onlyFillable($data);
        if ($data === []) {
            return false;
        }
        $set = implode(', ', array_map(static fn ($c) => "`$c` = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $id;
        static::execute('UPDATE `' . static::$table . "` SET $set WHERE id = ?", $params);
        return true;
    }

    public static function delete(int $id): bool
    {
        return static::execute('DELETE FROM `' . static::$table . '` WHERE id = ?', [$id]) > 0;
    }

    public static function count(string $where = '1=1', array $params = []): int
    {
        return (int) static::fetchValue('SELECT COUNT(*) FROM `' . static::$table . "` WHERE $where", $params);
    }

    /** Exécute $callback dans une transaction (rollback automatique en cas d'exception). */
    public static function transaction(callable $callback)
    {
        $pdo = static::db();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // --- Utilitaires -------------------------------------------------------

    protected static function onlyFillable(array $data): array
    {
        return array_intersect_key($data, array_flip(static::$fillable));
    }

    protected static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    protected static function fetchValue(string $sql, array $params = [])
    {
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    protected static function execute(string $sql, array $params = []): int
    {
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Pagination générique.
     * @param string $select  colonnes (sans SELECT)
     * @param string $from    clause FROM ... WHERE ... (sans ORDER/LIMIT)
     * @return array{items:array,total:int,page:int,pages:int,per_page:int}
     */
    protected static function paginate(string $select, string $from, array $params, int $page, string $orderBy, int $perPage = ITEMS_PER_PAGE): array
    {
        $total = (int) static::fetchValue("SELECT COUNT(*) $from", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $items = static::fetchAll("SELECT $select $from ORDER BY $orderBy LIMIT $perPage OFFSET $offset", $params);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
    }

    /** Génère une référence lisible unique, ex. REC-2026-00042. */
    protected static function nextReference(string $prefix): string
    {
        $year = date('Y');
        $last = (string) static::fetchValue(
            'SELECT reference FROM `' . static::$table . '` WHERE reference LIKE ? ORDER BY id DESC LIMIT 1',
            ["$prefix-$year-%"]
        );
        $number = $last !== '' ? ((int) substr($last, -5)) + 1 : 1;
        return sprintf('%s-%s-%05d', $prefix, $year, $number);
    }
}
