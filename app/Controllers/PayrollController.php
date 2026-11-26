<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Payroll;

final class PayrollController
{
    public function index(): void
    {
        Auth::requireLogin();
        $year = (int) input('year', date('Y'));
        $month = (int) input('month', date('n'));
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2200) {
            throw new \InvalidArgumentException('Kỳ lương không hợp lệ.');
        }
        $departmentId = (int) input('department_id', '0');
        View::render('payroll/index', [
            'title' => 'Bảng lương',
            'rows' => Payroll::list($year, $month, $departmentId ?: null),
            'year' => $year,
            'month' => $month,
            'departmentId' => $departmentId,
            'departments' => Organization::departments(),
            'employees' => Employee::options(),
        ]);
    }

    public function generate(): never
    {
        Auth::requireRole(['admin']);
        $year = (int) input('year');
        $month = (int) input('month');
        $employeeId = (int) input('employee_id');
        $count = 0;
        if ($employeeId) {
            Payroll::generate($year, $month, $employeeId);
            $count = 1;
        } else {
            foreach (Employee::options() as $employee) {
                try {
                    Payroll::generate($year, $month, (int) $employee['id']);
                    $count++;
                } catch (\InvalidArgumentException $e) {
                    if (
                        !str_contains($e->getMessage(), 'không làm việc trong kỳ') &&
                        !str_contains($e->getMessage(), 'đã duyệt')
                    ) {
                        throw $e;
                    }
                }
            }
        }
        if (is_ajax()) {
            json_response(['ok' => true, 'message' => "Đã tạo/cập nhật $count bảng lương nháp."]);
        }
        flash('success', "Đã tạo/cập nhật $count bảng lương nháp.");
        redirect('payroll', ['year' => $year, 'month' => $month]);
    }

    public function show(): void
    {
        Auth::requireLogin();
        $row = Payroll::find((int) input('id'));
        if (!$row || !Auth::canAccessEmployee((int) $row['employee_id'])) {
            throw new \RuntimeException('Không có quyền xem bảng lương này.', 403);
        }
        View::render('payroll/show', ['title' => 'Phiếu lương', 'row' => $row]);
    }

    public function update(): never
    {
        Auth::requireRole(['admin', 'manager']);
        $row = Payroll::find((int) input('id'));
        if (!$row || !Auth::canAccessEmployee((int) $row['employee_id'])) {
            throw new \RuntimeException('Không có quyền sửa bảng lương này.', 403);
        }
        if (Auth::role() === 'manager') {
            $stmt = db()->prepare(
                <<<'SQL'
                SELECT reward_amount,
                reward_reason,
                allowances,
                deductions,
                maternity_pay
                FROM payroll
                WHERE id=?
                SQL,
            );
            $stmt->execute([$row['id']]);
            $current = $stmt->fetch();
            $_POST = array_merge($_POST, $current);
        }
        Payroll::updateDraft((int) $row['id'], $_POST);
        flash('success', 'Đã lưu đánh giá và bảng lương nháp.');
        redirect('payroll.show', ['id' => $row['id']]);
    }

    public function changeStatus(): never
    {
        Auth::requireRole(['admin']);
        Payroll::changeStatus((int) input('id'), input('status'));
        flash('success', 'Đã cập nhật trạng thái bảng lương.');
        redirect('payroll.show', ['id' => (int) input('id')]);
    }
}
