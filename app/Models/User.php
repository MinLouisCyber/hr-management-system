<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public static function count(): int
    {
        return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public static function byUsername(string $username): ?array
    {
        $stmt = db()->prepare(
            <<<'SQL'
            SELECT u.*,
            e.full_name,
            e.department_id
            FROM users u
            LEFT JOIN employees e ON e.id=u.employee_id
            WHERE u.username=? LIMIT 1
            SQL,
        );
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public static function all(): array
    {
        return db()
            ->query(
                <<<'SQL'
                SELECT u.id,
                u.username,
                u.role,
                u.employee_id,
                u.status,
                u.last_login_at,
                u.created_at,
                e.full_name
                FROM users u
                LEFT JOIN employees e ON e.id=u.employee_id
                ORDER BY u.id DESC
                SQL,
            )
            ->fetchAll();
    }

    public static function create(
        string $username,
        string $password,
        string $role,
        ?int $employeeId,
    ): int {
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            throw new \InvalidArgumentException(
                'Tên đăng nhập cần 3–50 ký tự chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.',
            );
        }
        if (strlen($password) < 8) {
            throw new \InvalidArgumentException('Mật khẩu cần ít nhất 8 ký tự.');
        }
        if (!in_array($role, ['admin', 'manager', 'employee'], true)) {
            throw new \InvalidArgumentException('Vai trò không hợp lệ.');
        }
        if ($role !== 'admin' && !$employeeId) {
            throw new \InvalidArgumentException('Tài khoản này cần liên kết với nhân viên.');
        }
        if ($role === 'manager') {
            $check = db()->prepare('SELECT COUNT(*) FROM departments WHERE manager_employee_id=?');
            $check->execute([$employeeId]);
            if ((int) $check->fetchColumn() === 0) {
                throw new \InvalidArgumentException(
                    'Hãy gán nhân viên làm trưởng phòng trước khi tạo tài khoản trưởng phòng.',
                );
            }
        }
        $stmt = db()->prepare(
            'INSERT INTO users (username,password,role,employee_id) VALUES (?,?,?,?)',
        );
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $employeeId]);
        return (int) db()->lastInsertId();
    }
}
