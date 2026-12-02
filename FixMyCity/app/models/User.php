<?php
declare(strict_types=1);

final class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'full_name', 'email', 'phone', 'address', 'password_hash', 'role', 'department_id',
        'is_active', 'last_login_at', 'reset_token_hash', 'reset_expires_at',
    ];

    public static function findByEmail(string $email): ?array
    {
        return static::fetchOne('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = ?';
        $params = [mb_strtolower(trim($email))];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (int) static::fetchValue($sql, $params) > 0;
    }

    /** Inscription publique : le rôle est toujours « citoyen ». */
    public static function registerCitizen(array $data): int
    {
        return static::create([
            'full_name'     => $data['full_name'],
            'email'         => mb_strtolower($data['email']),
            'phone'         => $data['phone'],
            'address'       => $data['address'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'          => 'citizen',
        ]);
    }

    public static function updatePassword(int $id, string $password): void
    {
        static::update($id, ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
    }

    public static function touchLogin(int $id): void
    {
        static::execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    /** Enregistre l'empreinte d'un jeton de réinitialisation (le jeton brut n'est jamais stocké). */
    public static function setResetToken(int $id, string $token): void
    {
        static::execute(
            'UPDATE users SET reset_token_hash = ?, reset_expires_at = ? WHERE id = ?',
            [hash('sha256', $token), date('Y-m-d H:i:s', time() + PASSWORD_RESET_TTL), $id]
        );
    }

    public static function findByResetToken(string $token): ?array
    {
        return static::fetchOne(
            'SELECT * FROM users WHERE reset_token_hash = ? AND reset_expires_at > NOW() AND is_active = 1',
            [hash('sha256', $token)]
        );
    }

    public static function clearResetToken(int $id): void
    {
        static::execute('UPDATE users SET reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?', [$id]);
    }

    /** Liste paginée pour l'administration. */
    public static function paginateAdmin(array $filters, int $page): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['role'])) {
            $where[] = 'u.role = ?';
            $params[] = $filters['role'];
        }
        if (($filters['active'] ?? '') !== '') {
            $where[] = 'u.is_active = ?';
            $params[] = (int) $filters['active'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        $from = 'FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE ' . implode(' AND ', $where);
        return static::paginate('u.*, d.name AS department_name', $from, $params, $page, 'u.created_at DESC');
    }

    public static function agents(): array
    {
        return static::fetchAll(
            "SELECT u.id, u.full_name, u.department_id, d.name AS department_name
             FROM users u LEFT JOIN departments d ON d.id = u.department_id
             WHERE u.role = 'agent' AND u.is_active = 1 ORDER BY u.full_name"
        );
    }

    public static function idsByRole(string $role): array
    {
        return array_map('intval', array_column(
            static::fetchAll('SELECT id FROM users WHERE role = ? AND is_active = 1', [$role]),
            'id'
        ));
    }

    /** Agents d'un service (pour notifier une nouvelle réclamation). */
    public static function agentIdsForDepartment(?int $departmentId): array
    {
        if ($departmentId === null) {
            return static::idsByRole('agent');
        }
        $rows = static::fetchAll(
            "SELECT id FROM users WHERE role = 'agent' AND is_active = 1 AND department_id = ?",
            [$departmentId]
        );
        return $rows ? array_map('intval', array_column($rows, 'id')) : static::idsByRole('agent');
    }

    public static function countByRole(): array
    {
        $rows = static::fetchAll('SELECT role, COUNT(*) AS total FROM users GROUP BY role');
        $result = ['citizen' => 0, 'agent' => 0, 'admin' => 0];
        foreach ($rows as $row) {
            $result[$row['role']] = (int) $row['total'];
        }
        return $result;
    }

    public static function recent(int $limit = 5): array
    {
        return static::fetchAll('SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT ' . (int) $limit);
    }
}
