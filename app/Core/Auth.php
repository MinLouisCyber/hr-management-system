<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    public static function employeeId(): ?int
    {
        return isset($_SESSION['user']['employee_id'])
            ? (int) $_SESSION['user']['employee_id']
            : null;
    }

    public static function role(): string
    {
        return (string) ($_SESSION['user']['role'] ?? 'guest');
    }

    public static function homeDestination(): array
    {
        if (self::role() === 'employee') {
            $employeeId = self::employeeId();
            return $employeeId ? ['employees.show', ['id' => $employeeId]] : ['profile', []];
        }

        return ['dashboard', []];
    }

    public static function redirectHome(): never
    {
        [$route, $params] = self::homeDestination();
        redirect($route, $params);
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('login');
        }
        $stmt = db()->prepare('SELECT status FROM users WHERE id=?');
        $stmt->execute([self::id()]);
        if ($stmt->fetchColumn() !== 'active') {
            self::logout();
            redirect('login');
        }
    }

    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) {
            throw new \RuntimeException('Bạn không có quyền thực hiện thao tác này.', 403);
        }
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'employee_id' => $user['employee_id'] ? (int) $user['employee_id'] : null,
            'full_name' => $user['full_name'] ?: $user['username'],
            'department_id' => $user['department_id'] ? (int) $user['department_id'] : null,
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function canAccessEmployee(int $employeeId): bool
    {
        if (self::role() === 'admin') {
            return true;
        }
        if (self::employeeId() === $employeeId) {
            return true;
        }
        if (self::role() !== 'manager' || !self::employeeId()) {
            return false;
        }
        $stmt = db()->prepare(
            <<<'SQL'
            SELECT 1
            FROM departments d
            JOIN employees e ON e.department_id = d.id
            WHERE d.manager_employee_id = ?
            AND e.id = ? LIMIT 1
            SQL,
        );
        $stmt->execute([self::employeeId(), $employeeId]);
        return (bool) $stmt->fetchColumn();
    }
}
