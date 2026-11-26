<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Employee;
use App\Models\Organization;

final class EmployeeController
{
    public function index(): void
    {
        Auth::requireLogin();
        if (Auth::role() === 'employee') {
            Auth::redirectHome();
        }
        $filters = [
            'q' => input('q'),
            'department_id' => input('department_id'),
            'position_id' => input('position_id'),
            'status' => input('status', 'working'),
        ];
        $page = max(1, (int) input('page', '1'));
        $perPage = (int) input('per_page', '10');
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 10;
        }
        $filters['per_page'] = $perPage;
        $result = Employee::search($filters, $page, $perPage);
        if (is_ajax()) {
            json_response($result);
        }
        $page = min($page, $result['pages']);
        if ($page > 1 && !$result['rows']) {
            $result = Employee::search($filters, $page, $perPage);
        }
        View::render('employees/index', [
            'title' => 'Nhân viên',
            'result' => $result,
            'filters' => $filters,
            'page' => $page,
            'perPage' => $perPage,
            'departments' => Organization::departments(),
            'positions' => Organization::positions(),
        ]);
    }

    public function form(): void
    {
        Auth::requireRole(['admin']);
        $id = (int) input('id', '0');
        $employee = $id ? Employee::find($id) : null;
        if ($id && !$employee) {
            throw new \InvalidArgumentException('Không tìm thấy nhân viên.');
        }
        View::render('employees/form', [
            'title' => $id ? 'Sửa nhân viên' : 'Thêm nhân viên',
            'employee' => $employee,
            'departments' => Organization::departments(),
            'positions' => Organization::positions(),
        ]);
    }

    public function save(): never
    {
        Auth::requireRole(['admin']);
        $id = (int) input('id', '0');
        $data = $_POST;
        $existing = $id ? Employee::find($id) : null;
        if ($id && !$existing) {
            throw new \InvalidArgumentException('Không tìm thấy nhân viên.');
        }
        $data['avatar'] = $existing['avatar'] ?? null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            if (
                $_FILES['avatar']['error'] !== UPLOAD_ERR_OK ||
                $_FILES['avatar']['size'] > 2 * 1024 * 1024
            ) {
                throw new \InvalidArgumentException('Ảnh phải nhỏ hơn 2 MB.');
            }
            $mime = new \finfo(FILEINFO_MIME_TYPE)->file($_FILES['avatar']['tmp_name']);
            $extension =
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ??
                null;
            if (!$extension) {
                throw new \InvalidArgumentException('Chỉ nhận ảnh JPG, PNG hoặc WebP.');
            }
            $name = bin2hex(random_bytes(12)) . '.' . $extension;
            $dir = dirname(__DIR__, 2) . '/public/uploads';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dir . '/' . $name)) {
                throw new \RuntimeException('Không lưu được ảnh.');
            }
            $data['avatar'] = 'uploads/' . $name;
        }
        $newId = Employee::save($data, $id ?: null);
        flash('success', $id ? 'Đã cập nhật nhân viên.' : 'Đã thêm nhân viên.');
        redirect('employees.show', ['id' => $newId]);
    }

    public function show(): void
    {
        Auth::requireLogin();
        $id = (int) input('id', '0');
        if (!Auth::canAccessEmployee($id)) {
            throw new \RuntimeException('Bạn không có quyền xem hồ sơ này.', 403);
        }
        $employee = Employee::find($id);
        if (!$employee) {
            throw new \InvalidArgumentException('Không tìm thấy nhân viên.');
        }
        View::render('employees/show', ['title' => 'Hồ sơ nhân viên', 'employee' => $employee]);
    }

    public function delete(): never
    {
        Auth::requireRole(['admin']);
        $id = (int) input('id', '0');
        $stmt = db()->prepare('DELETE FROM employees WHERE id=?');
        $stmt->execute([$id]);
        flash('success', 'Đã xóa nhân viên chưa có dữ liệu liên quan.');
        redirect('employees');
    }

    public function checkUnique(): never
    {
        Auth::requireRole(['admin']);
        $allowed = ['employee_code', 'email', 'identity_number'];
        $field = input('field');
        if (!in_array($field, $allowed, true)) {
            json_response(['error' => 'Trường không hợp lệ.'], 422);
        }
        $value = input('value');
        $id = (int) input('id', '0');
        $stmt = db()->prepare("SELECT COUNT(*) FROM employees WHERE $field=? AND id<>?");
        $stmt->execute([$value, $id]);
        json_response(['available' => $value === '' || (int) $stmt->fetchColumn() === 0]);
    }
}
