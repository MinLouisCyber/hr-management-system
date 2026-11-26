<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;

final class Payroll
{
    public static function list(int $year, int $month, ?int $departmentId = null): array
    {
        $sql =
            <<<'SQL'
            SELECT p.*,
            e.employee_code,
            e.full_name,
            d.department_name
            FROM payroll p
            JOIN employees e ON e.id=p.employee_id
            JOIN departments d ON d.id=e.department_id
            WHERE p.year=?
            AND p.month=?
            SQL;
        $params = [$year, $month];
        if ($departmentId) {
            $sql .= ' AND e.department_id=?';
            $params[] = $departmentId;
        }
        if (Auth::role() === 'manager') {
            $sql .= ' AND d.manager_employee_id=?';
            $params[] = Auth::employeeId();
        }
        if (Auth::role() === 'employee') {
            $sql .= ' AND p.employee_id=?';
            $params[] = Auth::employeeId() ?: 0;
        }
        $sql .= ' ORDER BY e.full_name';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(
            <<<'SQL'
            SELECT p.*,
            e.full_name,
            e.employee_code,
            e.department_id
            FROM payroll p
            JOIN employees e ON e.id=p.employee_id
            WHERE p.id=?
            SQL,
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function generate(int $year, int $month, int $employeeId): int
    {
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2200) {
            throw new \InvalidArgumentException('Kỳ lương không hợp lệ.');
        }
        $employee = Employee::find($employeeId);
        if (!$employee) {
            throw new \InvalidArgumentException('Không tìm thấy nhân viên.');
        }
        $periodStart = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $periodEnd = $periodStart->modify('last day of this month');
        if (
            $employee['hire_date'] > $periodEnd->format('Y-m-d') ||
            ($employee['resignation_date'] &&
                $employee['resignation_date'] < $periodStart->format('Y-m-d'))
        ) {
            throw new \InvalidArgumentException('Nhân viên không làm việc trong kỳ này.');
        }
        $existing = db()->prepare(
            'SELECT * FROM payroll WHERE employee_id=? AND year=? AND month=?',
        );
        $existing->execute([$employeeId, $year, $month]);
        $old = $existing->fetch();
        if ($old && $old['status'] !== 'draft') {
            throw new \InvalidArgumentException(
                'Bảng lương đã duyệt hoặc đã trả, không thể tính lại.',
            );
        }
        $standard = 0;
        for ($d = $periodStart; $d <= $periodEnd; $d = $d->modify('+1 day')) {
            if ((int) $d->format('N') <= 5) {
                $standard++;
            }
        }
        $stmt = db()->prepare(
            <<<'SQL'
            SELECT record_type,
            status,
            leave_type,
            is_paid_leave,
            COUNT(*) AS days,
            SUM(CASE WHEN DAYOFWEEK(work_date) BETWEEN 2
            AND 6 THEN 1 ELSE 0 END) AS workdays,
            SUM(overtime_minutes) AS overtime
            FROM attendance
            WHERE employee_id=?
            AND work_date BETWEEN ?
            AND ?
            GROUP BY record_type,
            status,
            leave_type,
            is_paid_leave
            SQL,
        );
        $stmt->execute([$employeeId, $periodStart->format('Y-m-d'), $periodEnd->format('Y-m-d')]);
        $work = $paid = $unpaid = $maternity = $overtime = 0;
        foreach ($stmt->fetchAll() as $row) {
            if ($row['record_type'] === 'work') {
                $work += (int) $row['workdays'];
                $overtime += (int) $row['overtime'];
            } elseif ($row['status'] === 'leave_approved') {
                if ($row['leave_type'] === 'maternity') {
                    $maternity += (int) $row['days'];
                } elseif ((int) $row['is_paid_leave'] === 1) {
                    $paid += (int) $row['workdays'];
                } else {
                    $unpaid += (int) $row['workdays'];
                }
            }
        }
        $base = (float) $employee['salary'];
        $overtimePay = $standard > 0 ? round(($base / $standard / 8 / 60) * $overtime * 1.5, 2) : 0;
        $values = [
            'base_salary' => $base,
            'standard_work_days' => $standard,
            'actual_work_days' => $work,
            'paid_leave_days' => $paid,
            'unpaid_leave_days' => $unpaid,
            'maternity_leave_days' => $maternity,
            'overtime_minutes' => $overtime,
            'overtime_pay' => $overtimePay,
            'maternity_pay' => (float) ($old['maternity_pay'] ?? 0),
            'reward_amount' => (float) ($old['reward_amount'] ?? 0),
            'allowances' => (float) ($old['allowances'] ?? 0),
            'deductions' => (float) ($old['deductions'] ?? 0),
        ];
        $values['net_salary'] = self::net($values);
        if ($old) {
            $stmt = db()->prepare(
                <<<'SQL'
                UPDATE payroll
                SET base_salary=?,
                standard_work_days=?,
                actual_work_days=?,
                paid_leave_days=?,
                unpaid_leave_days=?,
                maternity_leave_days=?,
                overtime_minutes=?,
                overtime_pay=?,
                net_salary=?
                WHERE id=?
                SQL,
            );
            $stmt->execute([
                $base,
                $standard,
                $work,
                $paid,
                $unpaid,
                $maternity,
                $overtime,
                $overtimePay,
                $values['net_salary'],
                $old['id'],
            ]);
            return (int) $old['id'];
        }
        $stmt = db()->prepare(
            <<<'SQL'
            INSERT INTO payroll (employee_id,
            month,
            year,
            base_salary,
            standard_work_days,
            actual_work_days,
            paid_leave_days,
            unpaid_leave_days,
            maternity_leave_days,
            overtime_minutes,
            overtime_pay,
            net_salary)
            VALUES (?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?)
            SQL,
        );
        $stmt->execute([
            $employeeId,
            $month,
            $year,
            $base,
            $standard,
            $work,
            $paid,
            $unpaid,
            $maternity,
            $overtime,
            $overtimePay,
            $values['net_salary'],
        ]);
        return (int) db()->lastInsertId();
    }

    public static function updateDraft(int $id, array $data): void
    {
        $row = self::find($id);
        if (!$row) {
            throw new \InvalidArgumentException('Không tìm thấy bảng lương.');
        }
        if ($row['status'] !== 'draft') {
            throw new \InvalidArgumentException('Chỉ sửa được bảng lương nháp.');
        }
        foreach (['reward_amount', 'allowances', 'deductions', 'maternity_pay'] as $field) {
            $row[$field] = (float) ($data[$field] ?? $row[$field]);
            if ($row[$field] < 0) {
                throw new \InvalidArgumentException('Các khoản tiền không được âm.');
            }
        }
        $score =
            ($data['performance_score'] ?? '') === '' ? null : (int) $data['performance_score'];
        if ($score !== null && ($score < 0 || $score > 100)) {
            throw new \InvalidArgumentException('Điểm đánh giá phải từ 0 đến 100.');
        }
        $rating =
            $score === null
                ? null
                : ($score >= 90
                    ? 'excellent'
                    : ($score >= 75
                        ? 'good'
                        : ($score >= 50
                            ? 'satisfactory'
                            : 'needs_improvement')));
        $level = $data['discipline_level'] ?? 'none';
        if (!in_array($level, ['none', 'warning', 'reprimand', 'other'], true)) {
            throw new \InvalidArgumentException('Mức kỷ luật không hợp lệ.');
        }
        $net = self::net($row);
        $stmt = db()->prepare(
            <<<'SQL'
            UPDATE payroll
            SET maternity_pay=?,
            reward_amount=?,
            reward_reason=?,
            allowances=?,
            deductions=?,
            net_salary=?,
            performance_score=?,
            performance_rating=?,
            evaluation_note=?,
            evaluated_by=?,
            evaluated_at=?,
            discipline_level=?,
            discipline_reason=?
            WHERE id=?
            SQL,
        );
        $stmt->execute([
            $row['maternity_pay'],
            $row['reward_amount'],
            trim((string) ($data['reward_reason'] ?? '')) ?: null,
            $row['allowances'],
            $row['deductions'],
            $net,
            $score,
            $rating,
            trim((string) ($data['evaluation_note'] ?? '')) ?: null,
            $score === null ? null : Auth::id(),
            $score === null ? null : date('Y-m-d H:i:s'),
            $level,
            trim((string) ($data['discipline_reason'] ?? '')) ?: null,
            $id,
        ]);
    }

    public static function changeStatus(int $id, string $status): void
    {
        if (!in_array($status, ['approved', 'paid'], true)) {
            throw new \InvalidArgumentException('Trạng thái không hợp lệ.');
        }
        $row = self::find($id);
        if (!$row) {
            throw new \InvalidArgumentException('Không tìm thấy bảng lương.');
        }
        if (
            ($status === 'approved' && $row['status'] !== 'draft') ||
            ($status === 'paid' && $row['status'] !== 'approved')
        ) {
            throw new \InvalidArgumentException('Thứ tự duyệt bảng lương không hợp lệ.');
        }
        $stmt = db()->prepare('UPDATE payroll SET status=?,paid_at=? WHERE id=?');
        $stmt->execute([$status, $status === 'paid' ? date('Y-m-d H:i:s') : null, $id]);
    }

    public static function net(array $row): float
    {
        $standard = (float) $row['standard_work_days'];
        $paidDays = (float) $row['actual_work_days'] + (float) $row['paid_leave_days'];
        $basic =
            $standard > 0
                ? ((float) $row['base_salary'] * min($paidDays, $standard)) / $standard
                : 0;
        return max(
            0,
            round(
                $basic +
                    (float) $row['overtime_pay'] +
                    (float) $row['maternity_pay'] +
                    (float) $row['reward_amount'] +
                    (float) $row['allowances'] -
                    (float) $row['deductions'],
                2,
            ),
        );
    }
}
