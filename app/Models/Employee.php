<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use PDO;

final class Employee
{
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(
            <<<'SQL'
            SELECT e.*,
            d.department_name,
            p.position_name,
            u.username
            FROM employees e
            JOIN departments d ON d.id=e.department_id
            JOIN positions p ON p.id=e.position_id
            LEFT JOIN users u ON u.employee_id=e.id
            WHERE e.id=?
            SQL,
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function search(array $filters, int $page = 1, int $perPage = 10): array
    {
        $conditions = [];
        $params = [];
        if (!empty($filters['q'])) {
            $conditions[] = <<< 'SQL'
                (e.full_name LIKE ? OR e.employee_code LIKE ?
                OR e.email LIKE ? OR e.phone LIKE ?)
                SQL;
            $q = '%' . $filters['q'] . '%';
            array_push($params, $q, $q, $q, $q);
        }
        if (!empty($filters['department_id'])) {
            $conditions[] = 'e.department_id=?';
            $params[] = (int) $filters['department_id'];
        }
        if (!empty($filters['position_id'])) {
            $conditions[] = 'e.position_id=?';
            $params[] = (int) $filters['position_id'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'e.status=?';
            $params[] = $filters['status'];
        }
        if (Auth::role() === 'manager') {
            $conditions[] =
                'e.department_id IN (SELECT id FROM departments WHERE manager_employee_id=?)';
            $params[] = Auth::employeeId();
        } elseif (Auth::role() === 'employee') {
            $conditions[] = 'e.id=?';
            $params[] = Auth::employeeId() ?: 0;
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $count = db()->prepare('SELECT COUNT(*) FROM employees e' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $offset = max(0, $page - 1) * $perPage;
        $baseSql = <<<'SQL'
            SELECT e.id, e.employee_code, e.full_name, e.email, e.phone,
                   e.gender, e.birthday, e.hire_date, e.avatar,
                   e.department_id, e.position_id, e.status,
                   d.department_name, p.position_name
            FROM employees e
            JOIN departments d ON d.id=e.department_id
            JOIN positions p ON p.id=e.position_id
            SQL;
        $sql = $baseSql . $where
            . ' ORDER BY e.id DESC LIMIT ' . (int) $perPage
            . ' OFFSET ' . $offset;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function options(): array
    {
        $sql =
            <<<'SQL'
            SELECT id,
            employee_code,
            full_name,
            department_id,
            salary,
            hire_date,
            resignation_date
            FROM employees
            WHERE status="working"
            SQL;
        $params = [];
        if (Auth::role() === 'manager') {
            $sql .=
                ' AND department_id IN (SELECT id FROM departments WHERE manager_employee_id=?)';
            $params[] = Auth::employeeId();
        }
        $sql .= ' ORDER BY full_name';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function save(array $data, ?int $id = null): int
    {
        $allowed = [
            'employee_code',
            'full_name',
            'gender',
            'birthday',
            'phone',
            'email',
            'address',
            'department_id',
            'position_id',
            'hire_date',
            'status',
            'avatar',
            'identity_number',
            'emergency_contact',
            'employment_type',
            'shift_start',
            'shift_end',
            'salary',
            'annual_leave_quota',
            'contract_end_date',
            'resignation_date',
        ];
        $values = [];
        foreach ($allowed as $field) {
            $values[$field] = ($data[$field] ?? '') === '' ? null : trim((string) $data[$field]);
        }
        $requiredFields = [
            'employee_code',
            'full_name',
            'email',
            'department_id',
            'position_id',
            'hire_date',
        ];
        foreach ($requiredFields as $required) {
            if ($values[$required] === null) {
                throw new \InvalidArgumentException('Thiếu trường bắt buộc: ' . $required);
            }
        }
        $values['status'] ??= 'working';
        $values['employment_type'] ??= 'full_time';
        $values['salary'] ??= '0';
        $values['annual_leave_quota'] ??= '12';
        if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Email không hợp lệ.');
        }
        if ((float) $values['salary'] < 0) {
            throw new \InvalidArgumentException('Lương không được âm.');
        }
        if ($id) {
            $sets = implode(', ', array_map(static fn ($f) => "$f=?", $allowed));
            $stmt = db()->prepare("UPDATE employees SET $sets WHERE id=?");
            $stmt->execute([...array_values($values), $id]);
            return $id;
        }
        $cols = implode(', ', $allowed);
        $marks = implode(', ', array_fill(0, count($allowed), '?'));
        $stmt = db()->prepare("INSERT INTO employees ($cols) VALUES ($marks)");
        $stmt->execute(array_values($values));
        return (int) db()->lastInsertId();
    }
}
