<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;

final class Report
{
    public static function monthly(int $year, int $month, ?int $departmentId = null): array
    {
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2200) {
            throw new \InvalidArgumentException('Kỳ báo cáo không hợp lệ.');
        }
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = new \DateTimeImmutable($start)->modify('last day of this month')->format('Y-m-d');
        $sql =
            <<<'SQL'
            SELECT e.id,
            e.employee_code,
            e.full_name,
            e.hire_date,
            e.resignation_date,
            e.department_id,
            d.department_name
            FROM employees e
            JOIN departments d ON d.id=e.department_id
            WHERE e.hire_date<=?
            AND (e.resignation_date IS NULL OR e.resignation_date>=?)
            SQL;
        $params = [$end, $start];
        if ($departmentId) {
            $sql .= ' AND e.department_id=?';
            $params[] = $departmentId;
        }
        if (Auth::role() === 'manager') {
            $sql .= ' AND d.manager_employee_id=?';
            $params[] = Auth::employeeId();
        }
        if (Auth::role() === 'employee') {
            $sql .= ' AND e.id=?';
            $params[] = Auth::employeeId() ?: 0;
        }
        $sql .= ' ORDER BY d.department_name,e.full_name';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $employees = $stmt->fetchAll();
        $sql =
            <<<'SQL'
            SELECT a.employee_id,
            a.work_date,
            a.record_type,
            a.status,
            a.leave_type,
            a.is_paid_leave,
            a.late_minutes,
            a.early_leave_minutes,
            a.overtime_minutes
            FROM attendance a
            JOIN employees e ON e.id=a.employee_id
            JOIN departments d ON d.id=e.department_id
            WHERE a.work_date BETWEEN ?
            AND ?
            SQL;
        $attParams = [$start, $end];
        if ($departmentId) {
            $sql .= ' AND e.department_id=?';
            $attParams[] = $departmentId;
        }
        if (Auth::role() === 'manager') {
            $sql .= ' AND d.manager_employee_id=?';
            $attParams[] = Auth::employeeId();
        }
        if (Auth::role() === 'employee') {
            $sql .= ' AND a.employee_id=?';
            $attParams[] = Auth::employeeId() ?: 0;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($attParams);
        $byEmployee = [];
        foreach ($stmt->fetchAll() as $attendance) {
            $byEmployee[(int) $attendance['employee_id']][] = $attendance;
        }
        $today = date('Y-m-d');
        $reportEnd = min($end, $today);
        $result = [];
        foreach ($employees as $employee) {
            $from = max($start, $employee['hire_date']);
            $to = min($reportEnd, $employee['resignation_date'] ?: $reportEnd);
            $standard = 0;
            if ($from <= $to) {
                for (
                    $day = new \DateTimeImmutable($from);
                    $day <= new \DateTimeImmutable($to);
                    $day = $day->modify('+1 day')
                ) {
                    if ((int) $day->format('N') <= 5) {
                        $standard++;
                    }
                };
            }
            $row = $employee + [
                'standard_days' => $standard,
                'worked_days' => 0,
                'paid_leave_days' => 0,
                'unpaid_leave_days' => 0,
                'maternity_days' => 0,
                'maternity_workdays' => 0,
                'late_count' => 0,
                'late_minutes' => 0,
                'early_minutes' => 0,
                'overtime_minutes' => 0,
                'absent_days' => 0,
            ];
            foreach ($byEmployee[(int) $employee['id']] ?? [] as $a) {
                if ($a['work_date'] > $reportEnd) {
                    continue;
                }
                $weekday = (int) new \DateTimeImmutable($a['work_date'])->format('N') <= 5;
                if ($a['record_type'] === 'work') {
                    if ($weekday) {
                        $row['worked_days']++;
                    }
                    if ($a['status'] === 'late') {
                        $row['late_count']++;
                    }
                    $row['late_minutes'] += (int) $a['late_minutes'];
                    $row['early_minutes'] += (int) $a['early_leave_minutes'];
                    $row['overtime_minutes'] += (int) $a['overtime_minutes'];
                } elseif ($a['status'] === 'leave_approved') {
                    if ($a['leave_type'] === 'maternity') {
                        $row['maternity_days']++;
                        if ($weekday) {
                            $row['maternity_workdays']++;
                        }
                    } elseif ($weekday && (int) $a['is_paid_leave'] === 1) {
                        $row['paid_leave_days']++;
                    } elseif ($weekday) {
                        $row['unpaid_leave_days']++;
                    }
                }
            }
            $row['absent_days'] = max(
                0,
                $standard -
                    $row['worked_days'] -
                    $row['paid_leave_days'] -
                    $row['unpaid_leave_days'] -
                    $row['maternity_workdays'],
            );
            $result[] = $row;
        }
        return $result;
    }

    public static function annualLeave(int $employeeId, int $year): array
    {
        $stmt = db()->prepare('SELECT annual_leave_quota FROM employees WHERE id=?');
        $stmt->execute([$employeeId]);
        $quota = (float) $stmt->fetchColumn();
        $stmt = db()->prepare(
            <<<'SQL'
            SELECT status,
            COUNT(*) AS days
            FROM attendance
            WHERE employee_id=?
            AND leave_type="annual"
            AND YEAR(work_date)=?
            AND DAYOFWEEK(work_date) BETWEEN 2
            AND 6
            AND status IN ("leave_pending",
            "leave_approved")
            GROUP BY status
            SQL,
        );
        $stmt->execute([$employeeId, $year]);
        $used = $pending = 0;
        foreach ($stmt->fetchAll() as $row) {
            if ($row['status'] === 'leave_approved') {
                $used += (int) $row['days'];
            } else {
                $pending += (int) $row['days'];
            }
        }
        return [
            'quota' => $quota,
            'used' => $used,
            'pending' => $pending,
            'remaining' => max(0, $quota - $used - $pending),
        ];
    }
}
