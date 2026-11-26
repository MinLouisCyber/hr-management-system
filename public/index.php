<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\EmployeeController;
use App\Controllers\OrganizationController;
use App\Controllers\UserController;
use App\Controllers\AttendanceController;
use App\Controllers\PayrollController;
use App\Controllers\ReportController;

$route = (string) ($_GET['route'] ?? 'dashboard');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$routes = [
    'GET' => [
        'setup' => [AuthController::class, 'setupForm'],
        'login' => [AuthController::class, 'loginForm'],
        'dashboard' => [DashboardController::class, 'index'],
        'profile' => [AuthController::class, 'profile'],
        'employees' => [EmployeeController::class, 'index'],
        'employees.form' => [EmployeeController::class, 'form'],
        'employees.show' => [EmployeeController::class, 'show'],
        'employees.unique' => [EmployeeController::class, 'checkUnique'],
        'departments' => [OrganizationController::class, 'departments'],
        'positions' => [OrganizationController::class, 'positions'],
        'users' => [UserController::class, 'index'],
        'users.unique' => [UserController::class, 'checkUnique'],
        'attendance' => [AttendanceController::class, 'index'],
        'leaves' => [AttendanceController::class, 'leaves'],
        'payroll' => [PayrollController::class, 'index'],
        'payroll.show' => [PayrollController::class, 'show'],
        'reports' => [ReportController::class, 'index'],
        'report.employees' => [ReportController::class, 'employees'],
        'report.attendance' => [ReportController::class, 'attendance'],
        'report.monthly' => [ReportController::class, 'monthly'],
        'report.payroll' => [ReportController::class, 'payroll'],
    ],
    'POST' => [
        'setup.save' => [AuthController::class, 'setup'],
        'login.submit' => [AuthController::class, 'login'],
        'logout' => [AuthController::class, 'logout'],
        'profile.password' => [AuthController::class, 'changePassword'],
        'employees.save' => [EmployeeController::class, 'save'],
        'employees.delete' => [EmployeeController::class, 'delete'],
        'departments.save' => [OrganizationController::class, 'saveDepartment'],
        'departments.delete' => [OrganizationController::class, 'deleteDepartment'],
        'positions.save' => [OrganizationController::class, 'savePosition'],
        'positions.delete' => [OrganizationController::class, 'deletePosition'],
        'users.save' => [UserController::class, 'save'],
        'users.toggle' => [UserController::class, 'toggle'],
        'attendance.checkin' => [AttendanceController::class, 'checkIn'],
        'attendance.checkout' => [AttendanceController::class, 'checkOut'],
        'attendance.bulk' => [AttendanceController::class, 'bulk'],
        'attendance.correct' => [AttendanceController::class, 'correct'],
        'leaves.request' => [AttendanceController::class, 'requestLeave'],
        'leaves.review' => [AttendanceController::class, 'reviewLeave'],
        'payroll.generate' => [PayrollController::class, 'generate'],
        'payroll.update' => [PayrollController::class, 'update'],
        'payroll.status' => [PayrollController::class, 'changeStatus'],
    ],
];

try {
    if (!isset($routes[$method][$route])) {
        http_response_code(404);
        throw new RuntimeException('Không tìm thấy trang yêu cầu.', 404);
    }
    if ($method === 'POST') {
        verify_csrf();
    }
    [$class, $action] = $routes[$method][$route];
    new $class()->$action();
} catch (Throwable $error) {
    $code = $error->getCode();
    $status =
        is_int($code) && in_array($code, [403, 404, 419], true)
            ? $code
            : ($error instanceof InvalidArgumentException
                ? 422
                : 500);
    if ($error instanceof PDOException) {
        $message =
            $error->getCode() === '23000'
                ? 'Dữ liệu bị trùng hoặc đang được sử dụng; hãy kiểm tra lại.'
                : 'Lỗi cơ sở dữ liệu. Kiểm tra kết nối và cấu trúc bảng.';
    } else {
        $message = $error->getMessage();
    }
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => $message], $status);
    }
    if ($method === 'POST') {
        flash('danger', $message);
        $return = (string) ($_POST['return_route'] ?? 'dashboard');
        if (!isset($routes['GET'][$return])) {
            $return = 'dashboard';
        }
        redirect($return);
    }
    http_response_code($status);
    \App\Core\View::render('error', [
        'title' => 'Có lỗi',
        'message' => $message,
        'status' => $status,
        'guest' => !\App\Core\Auth::check(),
    ]);
}
