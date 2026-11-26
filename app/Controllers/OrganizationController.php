<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Organization;
use App\Models\Employee;

final class OrganizationController
{
    public function departments(): void
    {
        Auth::requireLogin();
        View::render('organization/departments', [
            'title' => 'Phòng ban',
            'rows' => Organization::departments(),
            'employees' => Employee::options(),
        ]);
    }

    public function saveDepartment(): never
    {
        Auth::requireRole(['admin']);
        Organization::saveDepartment($_POST);
        flash('success', 'Đã lưu phòng ban.');
        redirect('departments');
    }

    public function deleteDepartment(): never
    {
        Auth::requireRole(['admin']);
        $stmt = db()->prepare('DELETE FROM departments WHERE id=?');
        $stmt->execute([(int) input('id')]);
        flash('success', 'Đã xóa phòng ban.');
        redirect('departments');
    }

    public function positions(): void
    {
        Auth::requireLogin();
        View::render('organization/positions', [
            'title' => 'Chức vụ',
            'rows' => Organization::positions(),
        ]);
    }

    public function savePosition(): never
    {
        Auth::requireRole(['admin']);
        Organization::savePosition($_POST);
        flash('success', 'Đã lưu chức vụ.');
        redirect('positions');
    }

    public function deletePosition(): never
    {
        Auth::requireRole(['admin']);
        $stmt = db()->prepare('DELETE FROM positions WHERE id=?');
        $stmt->execute([(int) input('id')]);
        flash('success', 'Đã xóa chức vụ.');
        redirect('positions');
    }
}
