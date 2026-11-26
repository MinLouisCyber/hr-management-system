<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Organization;
use App\Models\Report;
use App\Core\View;

final class ReportController
{
    public function index(): void
    {
        Auth::requireLogin();
        $year = (int) input('year', date('Y'));
        $month = (int) input('month', date('n'));
        $departmentId = (int) input('department_id', '0');
        View::render('reports/index', [
            'title' => 'Báo cáo',
            'rows' => Report::monthly($year, $month, $departmentId ?: null),
            'year' => $year,
            'month' => $month,
            'departmentId' => $departmentId,
            'departments' => Organization::departments(),
        ]);
    }

    private function csv(string $filename, array $headers, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ',', '"', '');
        foreach ($rows as $row) {
            $safe = array_map(static function ($value): string {
                $text = (string) ($value ?? '');
                return preg_match('/^[=+@\-\t\r]/u', $text) ? "'" . $text : $text;
            }, $row);
            fputcsv($out, $safe, ',', '"', '');
        }
        fclose($out);
        exit();
    }

    public function employees(): never
    {
        Auth::requireRole(['admin', 'manager']);
        if (array_key_exists('ids', $_GET)) {
            $raw = $_GET['ids'];
            if (!is_string($raw) || !preg_match('/^\d+(,\d+)*$/', $raw)) {
                throw new \InvalidArgumentException('Danh sách nhân viên được chọn không hợp lệ.');
            }
            $ids = array_values(array_unique(array_map('intval', explode(',', $raw))));
            if (count($ids) > 100 || in_array(0, $ids, true)) {
                throw new \InvalidArgumentException('Chỉ xuất tối đa 100 nhân viên mỗi lần.');
            }
            $employees = [];
            foreach ($ids as $id) {
                if (!Auth::canAccessEmployee($id)) {
                    throw new \RuntimeException('Bạn không có quyền xuất hồ sơ này.', 403);
                }
                $employee = Employee::find($id);
                if (!$employee) {
                    throw new \InvalidArgumentException('Không tìm thấy nhân viên được chọn.');
                }
                $employees[] = $employee;
            }
            $filename = 'nhan-vien-da-chon.csv';
        } else {
            $result = Employee::search(
                ['q' => '', 'department_id' => '', 'position_id' => '', 'status' => ''],
                1,
                100000,
            );
            $employees = $result['rows'];
            $filename = 'nhan-vien.csv';
        }
        $rows = array_map(
            static fn ($r) => [
                $r['employee_code'],
                $r['full_name'],
                $r['department_name'],
                $r['position_name'],
                $r['email'],
                $r['phone'],
                $r['hire_date'],
                $r['status'],
            ],
            $employees,
        );
        $this->csv(
            $filename,
            [
                'Mã NV',
                'Họ tên',
                'Phòng ban',
                'Chức vụ',
                'Email',
                'Điện thoại',
                'Ngày vào',
                'Trạng thái',
            ],
            $rows,
        );
    }

    public function attendance(): never
    {
        Auth::requireRole(['admin', 'manager']);
        $year = (int) input('year', date('Y'));
        $month = (int) input('month', date('n'));
        $rows = array_map(
            static fn ($r) => [
                $r['employee_code'],
                $r['full_name'],
                $r['department_name'],
                $r['work_date'],
                $r['record_type'],
                $r['check_in'],
                $r['check_out'],
                $r['status'],
                $r['late_minutes'],
                $r['early_leave_minutes'],
                $r['overtime_minutes'],
                $r['leave_type'],
            ],
            Attendance::listForMonth($year, $month, (int) input('department_id') ?: null),
        );
        $this->csv(
            "cham-cong-$year-$month.csv",
            [
                'Mã NV',
                'Họ tên',
                'Phòng ban',
                'Ngày',
                'Loại',
                'Giờ vào',
                'Giờ ra',
                'Trạng thái',
                'Phút muộn',
                'Phút về sớm',
                'Phút tăng ca',
                'Loại nghỉ',
            ],
            $rows,
        );
    }

    public function monthly(): never
    {
        Auth::requireRole(['admin', 'manager']);
        $year = (int) input('year', date('Y'));
        $month = (int) input('month', date('n'));
        $rows = array_map(
            static fn ($r) => [
                $r['employee_code'],
                $r['full_name'],
                $r['department_name'],
                $r['standard_days'],
                $r['worked_days'],
                $r['paid_leave_days'],
                $r['unpaid_leave_days'],
                $r['maternity_days'],
                $r['absent_days'],
                $r['late_count'],
                $r['late_minutes'],
                $r['early_minutes'],
                $r['overtime_minutes'],
            ],
            Report::monthly($year, $month, (int) input('department_id') ?: null),
        );
        $this->csv(
            "tong-hop-cong-$year-$month.csv",
            [
                'Mã NV',
                'Họ tên',
                'Phòng ban',
                'Công chuẩn đến hiện tại',
                'Ngày làm',
                'Nghỉ có lương',
                'Nghỉ không lương',
                'Ngày thai sản',
                'Vắng mặt',
                'Số lần đi muộn',
                'Phút đi muộn',
                'Phút về sớm',
                'Phút tăng ca',
            ],
            $rows,
        );
    }

    public function payroll(): never
    {
        Auth::requireRole(['admin']);
        $year = (int) input('year', date('Y'));
        $month = (int) input('month', date('n'));
        $rows = array_map(
            static fn ($r) => [
                $r['employee_code'],
                $r['full_name'],
                $r['department_name'],
                $r['base_salary'],
                $r['standard_work_days'],
                $r['actual_work_days'],
                $r['paid_leave_days'],
                $r['maternity_leave_days'],
                $r['overtime_pay'],
                $r['maternity_pay'],
                $r['reward_amount'],
                $r['allowances'],
                $r['deductions'],
                $r['net_salary'],
                $r['status'],
            ],
            Payroll::list($year, $month, (int) input('department_id') ?: null),
        );
        $this->csv(
            "bang-luong-$year-$month.csv",
            [
                'Mã NV',
                'Họ tên',
                'Phòng ban',
                'Lương cơ bản',
                'Công chuẩn',
                'Công làm',
                'Nghỉ có lương',
                'Nghỉ thai sản',
                'Tiền tăng ca',
                'Chi trả thai sản',
                'Thưởng',
                'Phụ cấp',
                'Khoản trừ',
                'Thực nhận',
                'Trạng thái',
            ],
            $rows,
        );
    }
}
