<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Attendance;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        if (Auth::role() === 'employee') {
            Auth::redirectHome();
        }

        $where = '';
        $params = [];

        if (Auth::role() === 'manager') {
            $where = ' AND e.department_id IN (
                SELECT id FROM departments WHERE manager_employee_id = ?
            )';

            $params[] = Auth::employeeId();
        } elseif (Auth::role() === 'employee') {
            $where = ' AND e.id = ?';
            $params[] = Auth::employeeId() ?: 0;
        }

        // Thống kê nhân sự
        $sql = 'SELECT
            COUNT(*) AS total,
            SUM(e.status = "working") AS active,
            SUM(e.hire_date >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")) AS new_this_month,
            SUM(
                e.status = "resigned"
                AND e.resignation_date >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
            ) AS resigned_this_month,
            SUM(
                e.birthday IS NOT NULL
                AND DATE_FORMAT(e.birthday, "%m-%d")
                    BETWEEN DATE_FORMAT(CURRENT_DATE(), "%m-%d")
                    AND DATE_FORMAT(DATE_ADD(CURRENT_DATE(), INTERVAL 7 DAY), "%m-%d")
            ) AS upcoming_birthdays
            FROM employees e
            WHERE 1 = 1' . $where;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        $stats = $stmt->fetch() ?: [];

        // Thống kê chấm công hôm nay
        $sql = 'SELECT
            COUNT(DISTINCT a.employee_id) AS present_today,
            COUNT(
                DISTINCT CASE
                    WHEN a.status = "late" THEN a.employee_id
                END
            ) AS late_today,
            COUNT(
                DISTINCT CASE
                    WHEN a.status = "leave_approved" THEN a.employee_id
                END
            ) AS leave_today,
            COUNT(
                DISTINCT CASE
                    WHEN a.record_type = "work"
                    AND a.check_out IS NULL THEN a.employee_id
                END
            ) AS not_checked_out
            FROM attendance a
            JOIN employees e ON e.id = a.employee_id
            WHERE a.work_date = CURRENT_DATE()' . $where;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        $stats = array_merge($stats, $stmt->fetch() ?: []);

        // Thống kê theo phòng ban
        $sql = 'SELECT
            d.department_name,
            COUNT(e.id) AS total
            FROM departments d
            LEFT JOIN employees e
                ON e.department_id = d.id
                AND e.status = "working"
            WHERE 1 = 1';

        $groupParams = [];

        if (Auth::role() === 'manager') {
            $sql .= ' AND d.manager_employee_id = ?';
            $groupParams[] = Auth::employeeId();
        } elseif (Auth::role() === 'employee') {
            $sql .= ' AND d.id = ?';
            $groupParams[] = Auth::user()['department_id'] ?: 0;
        }

        $sql .= ' GROUP BY d.id ORDER BY total DESC LIMIT 8';

        $stmt = db()->prepare($sql);
        $stmt->execute($groupParams);

        $departments = $stmt->fetchAll();

        // Số yêu cầu nghỉ phép đang chờ duyệt
        $pending = 0;

        if (Auth::role() !== 'employee') {
            $sql = 'SELECT
                COUNT(DISTINCT a.leave_request_code)
                FROM attendance a
                JOIN employees e ON e.id = a.employee_id
                WHERE a.status = "leave_pending"' . $where;

            $stmt = db()->prepare($sql);
            $stmt->execute($params);

            $pending = (int) $stmt->fetchColumn();
        }

        // Thông tin chấm công hôm nay
        $today = Attendance::today(Auth::employeeId());

        // Lịch sử chấm công gần đây
        $recent = [];

        if (Auth::employeeId()) {
            $recent = Attendance::history(
                Auth::employeeId(),
                (int) date('Y'),
                (int) date('n')
            );
        }

        // Thống kê xu hướng nhân sự trong 6 tháng
        $trend = [];

        $trendSql = 'SELECT
            SUM(e.hire_date BETWEEN ? AND ?) AS hires,
            SUM(e.resignation_date BETWEEN ? AND ?) AS resignations,
            SUM(
                e.hire_date <= ?
                AND (
                    e.resignation_date IS NULL
                    OR e.resignation_date > ?
                )
            ) AS headcount
            FROM employees e
            WHERE 1 = 1' . $where;

        $trendStmt = db()->prepare($trendSql);

        for ($i = 5; $i >= 0; $i--) {
            $start = (new \DateTimeImmutable('first day of this month'))
                ->modify("-$i months")
                ->format('Y-m-01');

            $end = (new \DateTimeImmutable($start))->format('Y-m-t');

            $trendStmt->execute([
                $start,
                $end,
                $start,
                $end,
                $end,
                $end,
                ...$params,
            ]);

            $point = $trendStmt->fetch() ?: [];

            $trend[] = [
                'label' => date('m/Y', strtotime($start)),
                'hires' => (int) ($point['hires'] ?? 0),
                'resignations' => (int) ($point['resignations'] ?? 0),
                'headcount' => (int) ($point['headcount'] ?? 0),
            ];
        }

        // Cảnh báo nhân sự
        $alerts = [];

        if (Auth::role() !== 'employee') {
            $alertSql = 'SELECT
                e.id,
                e.full_name,
                e.employee_code,
                e.birthday,
                e.contract_end_date
                FROM employees e
                WHERE e.status = "working"' . $where . '
                AND (
                    e.contract_end_date BETWEEN ? AND ?
                    OR e.birthday IS NOT NULL
                )
                ORDER BY e.full_name';

            $alertStmt = db()->prepare($alertSql);

            $alertStmt->execute([
                ...$params,
                date('Y-m-d'),
                date('Y-m-d', strtotime('+30 days')),
            ]);

            foreach ($alertStmt->fetchAll() as $row) {
                // Hợp đồng sắp hết hạn
                if (
                    $row['contract_end_date']
                    && $row['contract_end_date'] >= date('Y-m-d')
                    && $row['contract_end_date'] <= date('Y-m-d', strtotime('+30 days'))
                ) {
                    $alerts[] = [
                        'type' => 'Hợp đồng sắp hết hạn',
                        'employee' => $row,
                        'date' => $row['contract_end_date'],
                    ];
                }

                // Sinh nhật sắp tới
                if ($row['birthday']) {
                    $birth = (new \DateTimeImmutable($row['birthday']))
                        ->setDate(
                            (int) date('Y'),
                            (int) substr($row['birthday'], 5, 2),
                            (int) substr($row['birthday'], 8, 2)
                        );

                    if ($birth < new \DateTimeImmutable('today')) {
                        $birth = $birth->modify('+1 year');
                    }

                    if ($birth <= new \DateTimeImmutable('+7 days')) {
                        $alerts[] = [
                            'type' => 'Sinh nhật sắp tới',
                            'employee' => $row,
                            'date' => $birth->format('Y-m-d'),
                        ];
                    }
                }
            }

            // Sắp xếp cảnh báo theo ngày
            usort(
                $alerts,
                static fn ($a, $b) => strcmp($a['date'], $b['date'])
            );

            $alerts = array_slice($alerts, 0, 8);
        }

        // Render dashboard
        View::render('dashboard/index', [
            'title' => 'Tổng quan',
            'stats' => $stats,
            'departments' => $departments,
            'pending' => $pending,
            'today' => $today,
            'recent' => array_slice($recent, 0, 5),
            'alerts' => $alerts,
            'trend' => $trend,
        ]);
    }
}
