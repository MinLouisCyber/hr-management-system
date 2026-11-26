<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Employee;
use App\Models\User;

final class UserController
{
    public function index(): void
    {
        Auth::requireRole(['admin']);
        View::render('users/index', [
            'title' => 'Tài khoản',
            'rows' => User::all(),
            'employees' => Employee::options(),
        ]);
    }

    public function save(): never
    {
        Auth::requireRole(['admin']);
        $employeeId = input('employee_id') !== '' ? (int) input('employee_id') : null;
        User::create(input('username'), input('password'), input('role'), $employeeId);
        flash('success', 'Đã tạo tài khoản.');
        redirect('users');
    }

    public function toggle(): never
    {
        Auth::requireRole(['admin']);
        $id = (int) input('id');
        if ($id === Auth::id()) {
            throw new \InvalidArgumentException('Không thể khóa tài khoản của chính mình.');
        }
        $stmt = db()->prepare(
            'UPDATE users SET status=IF(status="active","locked","active") WHERE id=?',
        );
        $stmt->execute([$id]);
        flash('success', 'Đã đổi trạng thái tài khoản.');
        redirect('users');
    }

    public function checkUnique(): never
    {
        Auth::requireRole(['admin']);
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username=?');
        $stmt->execute([input('username')]);
        json_response(['available' => (int) $stmt->fetchColumn() === 0]);
    }
}
