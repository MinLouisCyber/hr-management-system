<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;

final class Attendance
{
    public const MIN_OVERTIME_MINUTES = 30;

    // lấy bản ghi chấm công hôm nay của một nhân viên
    public static function today(?int $employeeId): ?array
    {
        if (!$employeeId) {
            return null;
        }
        $stmt = db()->prepare('SELECT * FROM attendance WHERE employee_id=? AND work_date=?');
        $stmt->execute([$employeeId, date('Y-m-d')]);
        return $stmt->fetch() ?: null;
    }

    public static function history(int $employeeId, int $year, int $month): array
    {
        $stmt = db()->prepare(
            <<<'SQL'
            SELECT *
            FROM attendance
            WHERE employee_id=?
            AND YEAR(work_date)=?
            AND MONTH(work_date)=?
            ORDER BY work_date DESC
            SQL,
        );
        $stmt->execute([$employeeId, $year, $month]);
        return $stmt->fetchAll();
    }

    public static function listForMonth(int $year, int $month, ?int $departmentId = null): array
    {
        $sql =
            <<<'SQL'
            SELECT a.*,
            e.employee_code,
            e.full_name,
            d.department_name
            FROM attendance a
            JOIN employees e ON e.id=a.employee_id
            JOIN departments d ON d.id=e.department_id
            WHERE YEAR(a.work_date)=?
            AND MONTH(a.work_date)=?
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
            $sql .= ' AND a.employee_id=?';
            $params[] = Auth::employeeId() ?: 0;
        }
        $sql .= ' ORDER BY a.work_date DESC,e.full_name';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function checkIn(int $employeeId): array
    {
        $employee = Employee::find($employeeId);
        if (!$employee || $employee['status'] !== 'working') {
            throw new \InvalidArgumentException('Nhân viên không ở trạng thái làm việc.');
        }
        $now = new \DateTimeImmutable();
        if ($now->format('Y-m-d') < $employee['hire_date']) {
            throw new \InvalidArgumentException('Chưa đến ngày vào làm.');
        }
        $existing = self::today($employeeId);
        if ($existing && $existing['record_type'] === 'work') {
            throw new \InvalidArgumentException('Bạn đã check-in hôm nay.');
        }
        if ($existing && $existing['status'] !== 'leave_rejected') {
            throw new \InvalidArgumentException('Ngày này đã có đơn nghỉ.');
        }
        $late = 0;
        if ($employee['shift_start']) {
            $scheduled = new \DateTimeImmutable(
                $now->format('Y-m-d') . ' ' . $employee['shift_start'],
            );
            $late = max(0, (int) floor(($now->getTimestamp() - $scheduled->getTimestamp()) / 60));
        }
        $status = $late > 0 ? 'late' : 'present';
        if ($existing) {
            $stmt = db()->prepare(
                <<<'SQL'
                UPDATE attendance
                SET record_type="work",
                check_in=?,
                check_out=NULL,
                status=?,
                late_minutes=?,
                early_leave_minutes=0,
                overtime_minutes=0,
                leave_request_code=NULL,
                leave_type=NULL,
                is_paid_leave=NULL,
                leave_reason=NULL,
                approved_by=NULL,
                approved_at=NULL
                WHERE id=?
                SQL,
            );
            $stmt->execute([$now->format('Y-m-d H:i:s'), $status, $late, $existing['id']]);
        } else {
            $stmt = db()->prepare(
                <<<'SQL'
                INSERT INTO attendance (employee_id,
                work_date,
                record_type,
                check_in,
                status,
                late_minutes)
                VALUES (?,
                ?,
                "work",
                ?,
                ?,
                ?)
                SQL,
            );
            $stmt->execute([
                $employeeId,
                $now->format('Y-m-d'),
                $now->format('Y-m-d H:i:s'),
                $status,
                $late,
            ]);
        }
        return self::today($employeeId) ?? [];
    }

    public static function checkOut(int $employeeId): array
    {
        $row = self::today($employeeId);
        if (!$row || $row['record_type'] !== 'work' || !$row['check_in']) {
            throw new \InvalidArgumentException('Bạn chưa check-in hôm nay.');
        }
        if ($row['check_out']) {
            throw new \InvalidArgumentException('Bạn đã check-out hôm nay.');
        }
        $employee = Employee::find($employeeId);
        $now = new \DateTimeImmutable();
        if ($now->getTimestamp() <= strtotime($row['check_in'])) {
            throw new \InvalidArgumentException('Vui lòng chờ ít nhất một giây sau check-in.');
        }
        $early = $overtime = 0;
        if ($employee && $employee['shift_end']) {
            $end = new \DateTimeImmutable($now->format('Y-m-d') . ' ' . $employee['shift_end']);
            if ($employee['shift_start'] && $employee['shift_end'] <= $employee['shift_start']) {
                $end = $end->modify('+1 day');
            }
            $minutes = (int) floor(($now->getTimestamp() - $end->getTimestamp()) / 60);
            $early = max(0, -$minutes);
            $overtime = $minutes >= self::MIN_OVERTIME_MINUTES ? $minutes : 0;
        }
        $stmt = db()->prepare(
            'UPDATE attendance SET check_out=?,early_leave_minutes=?,overtime_minutes=? WHERE id=?',
        );
        $stmt->execute([$now->format('Y-m-d H:i:s'), $early, $overtime, $row['id']]);
        return self::today($employeeId) ?? [];
    }

    public static function requestLeave(
        int $employeeId,
        string $start,
        string $end,
        string $type,
        string $reason,
    ): string {
        if (
            !in_array($type, ['annual', 'sick', 'maternity', 'unpaid', 'personal', 'other'], true)
        ) {
            throw new \InvalidArgumentException('Loại nghỉ không hợp lệ.');
        }
        $from = \DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        $to = \DateTimeImmutable::createFromFormat('!Y-m-d', $end);
        if (
            !$from ||
            !$to ||
            $from->format('Y-m-d') !== $start ||
            $to->format('Y-m-d') !== $end ||
            $to < $from
        ) {
            throw new \InvalidArgumentException('Khoảng ngày nghỉ không hợp lệ.');
        }
        if ($from < new \DateTimeImmutable('today')) {
            throw new \InvalidArgumentException('Ngày bắt đầu nghỉ không được trong quá khứ.');
        }
        if ($from->diff($to)->days > 200) {
            throw new \InvalidArgumentException('Đơn nghỉ tối đa 201 ngày.');
        }
        if (trim($reason) === '') {
            throw new \InvalidArgumentException('Cần nhập lý do nghỉ.');
        }
        $employee = Employee::find($employeeId);
        if (!$employee || $employee['status'] !== 'working') {
            throw new \InvalidArgumentException('Nhân viên không hợp lệ.');
        }
        if ($type === 'annual') {
            $newByYear = [];
            for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
                if ((int) $day->format('N') <= 5) {
                    $newByYear[$day->format('Y')] = ($newByYear[$day->format('Y')] ?? 0) + 1;
                }
            }
            $used = db()->prepare(
                <<<'SQL'
                SELECT COUNT(*)
                FROM attendance
                WHERE employee_id=?
                AND leave_type="annual"
                AND status IN ("leave_pending",
                "leave_approved")
                AND YEAR(work_date)=?
                AND DAYOFWEEK(work_date) BETWEEN 2
                AND 6
                SQL,
            );
            foreach ($newByYear as $year => $days) {
                $used->execute([$employeeId, $year]);
                if ((int) $used->fetchColumn() + $days > (float) $employee['annual_leave_quota']) {
                    throw new \InvalidArgumentException("Số ngày phép năm $year vượt quá hạn mức.");
                }
            }
        }
        $code = self::uuid();
        db()->beginTransaction();
        try {
            $check = db()->prepare(
                <<<'SQL'
                SELECT id,
                record_type,
                status
                FROM attendance
                WHERE employee_id=?
                AND work_date=? FOR UPDATE
                SQL,
            );
            $insert = db()->prepare(
                <<<'SQL'
                INSERT INTO attendance (employee_id,
                work_date,
                record_type,
                status,
                leave_request_code,
                leave_type,
                leave_reason)
                VALUES (?,
                ?,
                "leave",
                "leave_pending",
                ?,
                ?,
                ?)
                SQL,
            );
            $replace = db()->prepare(
                <<<'SQL'
                UPDATE attendance
                SET status="leave_pending",
                leave_request_code=?,
                leave_type=?,
                leave_reason=?,
                is_paid_leave=NULL,
                approved_by=NULL,
                approved_at=NULL
                WHERE id=?
                AND record_type="leave"
                AND status="leave_rejected"
                SQL,
            );
            $day = $from;
            while ($day <= $to) {
                if ($day->format('Y-m-d') < $employee['hire_date']) {
                    throw new \InvalidArgumentException('Ngày nghỉ không thể trước ngày vào làm.');
                }
                $check->execute([$employeeId, $day->format('Y-m-d')]);
                $existing = $check->fetch();
                if (
                    $existing &&
                    ($existing['record_type'] !== 'leave' ||
                        $existing['status'] !== 'leave_rejected')
                ) {
                    throw new \InvalidArgumentException(
                        'Một ngày trong đơn đã có chấm công hoặc đơn nghỉ khác.',
                    );
                }
                if ($existing) {
                    $replace->execute([$code, $type, $reason, $existing['id']]);
                } else {
                    $insert->execute([$employeeId, $day->format('Y-m-d'), $code, $type, $reason]);
                }
                $day = $day->modify('+1 day');
            }
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollBack();
            throw $e;
        }
        return $code;
    }

    public static function leaveRequests(): array
    {
        $sql =
            <<<'SQL'
            SELECT a.leave_request_code,
            MIN(a.work_date) AS start_date,
            MAX(a.work_date) AS end_date,
            COUNT(*) AS total_days,
            MAX(a.id) AS latest_id,
            a.employee_id,
            a.leave_type,
            a.leave_reason,
            a.status,
            a.is_paid_leave,
            e.full_name,
            e.employee_code,
            d.department_name
            FROM attendance a
            JOIN employees e ON e.id=a.employee_id
            JOIN departments d ON d.id=e.department_id
            WHERE a.record_type="leave"
            SQL;
        $params = [];
        if (Auth::role() === 'manager') {
            $sql .= ' AND d.manager_employee_id=?';
            $params[] = Auth::employeeId();
        }
        if (Auth::role() === 'employee') {
            $sql .= ' AND a.employee_id=?';
            $params[] = Auth::employeeId() ?: 0;
        }
        $sql .= ' ' . <<<'SQL'
            GROUP BY a.leave_request_code, a.employee_id, a.leave_type,
                     a.leave_reason, a.status, a.is_paid_leave,
                     e.full_name, e.employee_code, d.department_name
            ORDER BY latest_id DESC
            SQL;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function reviewLeave(string $code, bool $approve, bool $paid): void
    {
        $stmt = db()->prepare(
            'SELECT employee_id,status FROM attendance WHERE leave_request_code=? FOR UPDATE',
        );
        db()->beginTransaction();
        try {
            $stmt->execute([$code]);
            $rows = $stmt->fetchAll();
            if (
                !$rows ||
                count(array_unique(array_column($rows, 'employee_id'))) !== 1 ||
                count(array_unique(array_column($rows, 'status'))) !== 1 ||
                $rows[0]['status'] !== 'leave_pending'
            ) {
                throw new \InvalidArgumentException('Đơn nghỉ không còn chờ duyệt.');
            }
            if (
                !Auth::canAccessEmployee((int) $rows[0]['employee_id']) ||
                Auth::employeeId() === (int) $rows[0]['employee_id']
            ) {
                throw new \RuntimeException('Bạn không có quyền duyệt đơn này.', 403);
            }
            $update = db()->prepare(
                <<<'SQL'
                UPDATE attendance
                SET status=?,
                is_paid_leave=?,
                approved_by=?,
                approved_at=NOW()
                WHERE leave_request_code=?
                AND status="leave_pending"
                SQL,
            );
            $update->execute([
                $approve ? 'leave_approved' : 'leave_rejected',
                $approve ? ($paid ? 1 : 0) : null,
                Auth::id(),
                $code,
            ]);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }

    private static function uuid(): string
    {
        $hex = bin2hex(random_bytes(16));
        return substr($hex, 0, 8) .
            '-' .
            substr($hex, 8, 4) .
            '-4' .
            substr($hex, 13, 3) .
            '-' .
            dechex((hexdec($hex[16]) & 3) | 8) .
            substr($hex, 17, 3) .
            '-' .
            substr($hex, 20, 12);
    }
}
