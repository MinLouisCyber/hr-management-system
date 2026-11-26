<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Report;

final class AttendanceController
{
    public function index(): void
    {
        Auth::requireLogin();
        $year = (int)input('year', date('Y'));
        $month = (int)input('month', date('n'));
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2200) {
            throw new \InvalidArgumentException('Tháng hoặc năm không hợp lệ.');
        }
        $departmentId = (int)input('department_id', '0');
        // lấy danh sách chấm công hàng tháng
        $rows = Attendance::listForMonth($year, $month, $departmentId ?: null);
        $calendar = [];
        if (Auth::employeeId()) {
            foreach (Attendance::history(Auth::employeeId(), $year, $month) as $record) {
                $calendar[$record['work_date']] = $record;
            }
        }
        View::render('attendance/index', [
            'title' => 'Chấm công',
            'rows' => $rows,
            'year' => $year,
            'month' => $month,
            'departmentId' => $departmentId,
            'departments' => Organization::departments(),
            'employees' => Employee::options(),
            'today' => Attendance::today(Auth::employeeId()),
            'calendar' => $calendar,
        ]);
    }

    public function checkIn(): never
    {
        Auth::requireLogin();
        if (!Auth::employeeId()) {
            throw new \InvalidArgumentException('Tài khoản chưa gắn nhân viên.');
        }
        $row = Attendance::checkIn(Auth::employeeId());
        if (is_ajax()) {
            json_response([
                'ok' => true,
                'message' => 'Check-in thành công.',
                'time' => datetime_vi($row['check_in']),
                'status' => $row['status'],
            ]);
        }
        flash('success', 'Check-in thành công.');
        redirect('attendance');
    }

    public function checkOut(): never
    {
        Auth::requireLogin();
        if (!Auth::employeeId()) {
            throw new \InvalidArgumentException('Tài khoản chưa gắn nhân viên.');
        }
        $row = Attendance::checkOut(Auth::employeeId());
        if (is_ajax()) {
            json_response([
                'ok' => true,
                'message' => 'Check-out thành công.',
                'time' => datetime_vi($row['check_out']),
                'overtime_minutes' => $row['overtime_minutes'],
            ]);
        }
        flash('success', 'Check-out thành công.');
        redirect('attendance');
    }

    public function bulk(): never
    {
        Auth::requireRole(['admin', 'manager']);
        $date = input('work_date');
        if (!\DateTimeImmutable::createFromFormat('!Y-m-d', $date) || $date > date('Y-m-d')) {
            throw new \InvalidArgumentException('Ngày chấm công không hợp lệ.');
        }
        $ids = array_map('intval', (array)($_POST['employee_ids'] ?? []));
        $ids = array_values(array_unique($ids));
        $start = input('check_in_time', '08:00');
        $end = input('check_out_time', '17:00');
        if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
            throw new \InvalidArgumentException('Giờ chấm công không hợp lệ.');
        }
        $in = $date . ' ' . $start . ':00';
        $out = $date . ' ' . $end . ':00';
        if ($out <= $in) {
            throw new \InvalidArgumentException('Giờ ra phải sau giờ vào.');
        }
        $stmt = db()->prepare(<<<'SQL'
            INSERT INTO attendance (
                employee_id, work_date, record_type, check_in, check_out,
                status, late_minutes, early_leave_minutes, overtime_minutes,
                updated_by, note
            ) VALUES (?, ?, "work", ?, ?, ?, ?, ?, ?, ?, "Chấm công hàng loạt")
            SQL);
        $count = 0;
        foreach ($ids as $id) {
            if ($id <= 0 || !Auth::canAccessEmployee($id) || Auth::role() === 'employee') {
                continue;
            }
            $employee = Employee::find($id);
            if (
                !$employee
                || $employee['status'] !== 'working'
                || $date < $employee['hire_date']
                || ($employee['resignation_date'] && $date > $employee['resignation_date'])
            ) {
                continue;
            }
            $late = $early = $overtime = 0;
            if ($employee['shift_start']) {
                $shiftStart = strtotime($date . ' ' . $employee['shift_start']);
                $late = max(0, (int)floor((strtotime($in) - $shiftStart) / 60));
            }
            if ($employee['shift_end']) {
                $scheduled = strtotime($date . ' ' . $employee['shift_end']);
                if (
                    $employee['shift_start']
                    && $employee['shift_end'] <= $employee['shift_start']
                ) {
                    $scheduled += 86400;
                }
                $difference = (int)floor((strtotime($out) - $scheduled) / 60);
                $early = max(0, -$difference);
                $overtime = $difference >= Attendance::MIN_OVERTIME_MINUTES ? $difference : 0;
            }
            try {
                $stmt->execute([
                    $id,
                    $date,
                    $in,
                    $out,
                    $late ? 'late' : 'present',
                    $late,
                    $early,
                    $overtime,
                    Auth::id(),
                ]);
                $count++;
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }
        flash('success', "Đã chấm công cho $count nhân viên; ngày đã có dữ liệu được bỏ qua.");
        redirect('attendance', [
            'year' => (int)substr($date, 0, 4),
            'month' => (int)substr($date, 5, 2),
        ]);
    }

    public function correct(): never
    {
        Auth::requireRole(['admin']);
        $id = (int)input('id');
        $note = input('note');
        if ($note === '') {
            throw new \InvalidArgumentException('Cần ghi lý do sửa chấm công.');
        }
        $stmt = db()->prepare(<<<'SQL'
            SELECT a.*, e.shift_start, e.shift_end
            FROM attendance a
            JOIN employees e ON e.id = a.employee_id
            WHERE a.id = ?
            SQL);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || $row['record_type'] !== 'work') {
            throw new \InvalidArgumentException('Không tìm thấy dữ liệu chấm công.');
        }
        $in = input('check_in');
        $out = input('check_out');
        $inDate = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $in);
        $outDate = $out !== '' ? \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $out) : null;
        if (
            !$inDate
            || $inDate->format('Y-m-d') !== $row['work_date']
            || ($out !== '' && (!$outDate || $outDate <= $inDate))
        ) {
            throw new \InvalidArgumentException('Giờ sửa không hợp lệ.');
        }
        $late = $early = $overtime = 0;
        if ($row['shift_start']) {
            $shiftStart = new \DateTimeImmutable($row['work_date'] . ' ' . $row['shift_start']);
            $late = max(0, (int)floor(
                ($inDate->getTimestamp() - $shiftStart->getTimestamp()) / 60
            ));
        }
        if ($outDate && $row['shift_end']) {
            $scheduled = new \DateTimeImmutable($row['work_date'] . ' ' . $row['shift_end']);
            if ($row['shift_start'] && $row['shift_end'] <= $row['shift_start']) {
                $scheduled = $scheduled->modify('+1 day');
            }
            $diff = (int)floor(($outDate->getTimestamp() - $scheduled->getTimestamp()) / 60);
            $early = max(0, -$diff);
            $overtime = $diff >= Attendance::MIN_OVERTIME_MINUTES ? $diff : 0;
        }
        $stmt = db()->prepare(<<<'SQL'
            UPDATE attendance
            SET check_in = ?, check_out = ?, status = ?, late_minutes = ?,
                early_leave_minutes = ?, overtime_minutes = ?, updated_by = ?, note = ?
            WHERE id = ?
            SQL);
        $stmt->execute([
            $inDate->format('Y-m-d H:i:s'),
            $outDate?->format('Y-m-d H:i:s'),
            $late ? 'late' : 'present',
            $late,
            $early,
            $overtime,
            Auth::id(),
            $note,
            $id,
        ]);
        flash('success', 'Đã sửa chấm công.');
        redirect('attendance', [
            'year' => (int)substr($row['work_date'], 0, 4),
            'month' => (int)substr($row['work_date'], 5, 2),
        ]);
    }

    public function leaves(): void
    {
        Auth::requireLogin();
        View::render('attendance/leaves', [
            'title' => 'Nghỉ phép',
            'requests' => Attendance::leaveRequests(),
            'balance' => Auth::employeeId()
                ? Report::annualLeave(Auth::employeeId(), (int)date('Y'))
                : null,
        ]);
    }

    public function requestLeave(): never
    {
        Auth::requireLogin();
        if (!Auth::employeeId()) {
            throw new \InvalidArgumentException('Tài khoản chưa liên kết nhân viên.');
        }
        Attendance::requestLeave(
            Auth::employeeId(),
            input('start_date'),
            input('end_date'),
            input('leave_type'),
            input('leave_reason')
        );
        if (is_ajax()) {
            json_response(['ok' => true, 'message' => 'Đã gửi đơn nghỉ.']);
        }
        flash('success', 'Đã gửi đơn nghỉ.');
        redirect('leaves');
    }

    public function reviewLeave(): never
    {
        Auth::requireRole(['admin', 'manager']);
        $decision = input('decision');
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new \InvalidArgumentException('Quyết định không hợp lệ.');
        }
        Attendance::reviewLeave(
            input('code'),
            $decision === 'approve',
            input('is_paid_leave') === '1'
        );
        if (is_ajax()) {
            json_response(['ok' => true, 'message' => 'Đã xử lý đơn nghỉ.']);
        }
        flash('success', 'Đã xử lý đơn nghỉ.');
        redirect('leaves');
    }
}
