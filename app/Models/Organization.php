<?php

declare(strict_types=1);

namespace App\Models;

final class Organization
{
    public static function departments(): array
    {
        return db()
            ->query(
                <<<'SQL'
                SELECT d.*,
                e.full_name AS manager_name,
                COUNT(m.id) AS employee_count
                FROM departments d
                LEFT JOIN employees e ON e.id=d.manager_employee_id
                LEFT JOIN employees m ON m.department_id=d.id
                AND m.status="working"
                GROUP BY d.id
                ORDER BY d.department_name
                SQL,
            )
            ->fetchAll();
    }

    public static function positions(): array
    {
        return db()
            ->query(
                <<<'SQL'
                SELECT p.*,
                COUNT(e.id) AS employee_count
                FROM positions p
                LEFT JOIN employees e ON e.position_id=p.id
                AND e.status="working"
                GROUP BY p.id
                ORDER BY p.position_name
                SQL,
            )
            ->fetchAll();
    }

    public static function saveDepartment(array $data): void
    {
        $name = trim((string) ($data['department_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Tên phòng ban không được để trống.');
        }
        $manager = !empty($data['manager_employee_id']) ? (int) $data['manager_employee_id'] : null;
        if ($manager) {
            $check = db()->prepare('SELECT 1 FROM employees WHERE id=? AND department_id=?');
            $check->execute([(int) $manager, (int) ($data['id'] ?? 0)]);
            if (!$check->fetchColumn()) {
                throw new \InvalidArgumentException('Trưởng phòng phải thuộc phòng ban này.');
            }
        }
        if (!empty($data['id'])) {
            $stmt = db()->prepare(
                <<<'SQL'
                UPDATE departments
                SET department_name=?,
                description=?,
                manager_employee_id=?
                WHERE id=?
                SQL,
            );
            $stmt->execute([
                $name,
                $data['description'] ?? '' ?: null,
                $manager,
                (int) $data['id'],
            ]);
        } else {
            $stmt = db()->prepare(
                'INSERT INTO departments (department_name,description) VALUES (?,?)',
            );
            $stmt->execute([$name, $data['description'] ?? '' ?: null]);
        }
    }

    public static function savePosition(array $data): void
    {
        $name = trim((string) ($data['position_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Tên chức vụ không được để trống.');
        }
        $salary = (float) ($data['base_salary'] ?? 0);
        if ($salary < 0) {
            throw new \InvalidArgumentException('Lương tham chiếu không được âm.');
        }
        if (!empty($data['id'])) {
            $stmt = db()->prepare(
                'UPDATE positions SET position_name=?, description=?, base_salary=? WHERE id=?',
            );
            $stmt->execute([$name, $data['description'] ?? '' ?: null, $salary, (int) $data['id']]);
        } else {
            $stmt = db()->prepare(
                'INSERT INTO positions (position_name,description,base_salary) VALUES (?,?,?)',
            );
            $stmt->execute([$name, $data['description'] ?? '' ?: null, $salary]);
        }
    }
}
