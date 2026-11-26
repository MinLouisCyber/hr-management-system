<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\User;

final class AuthController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            Auth::redirectHome();
        }

        if (User::count() === 0) {
            redirect('setup');
        }

        View::render('auth/login', [
            'title' => 'Đăng nhập',
            'guest' => true,
        ]);
    }

    public function login(): never
    {
        $user = User::byUsername(input('username'));

        if (
            !$user ||
            $user['status'] !== 'active' ||
            !password_verify(input('password'), $user['password'])
        ) {
            throw new \InvalidArgumentException(
                'Tên đăng nhập hoặc mật khẩu không đúng.'
            );
        }

        Auth::login($user);

        $stmt = db()->prepare(
            'UPDATE users SET last_login_at = NOW() WHERE id = ?'
        );

        $stmt->execute([$user['id']]);

        Auth::redirectHome();
    }

    public function logout(): never
    {
        Auth::logout();

        redirect('login');
    }

    public function setupForm(): void
    {
        if (User::count() > 0) {
            redirect('login');
        }

        View::render('auth/setup', [
            'title' => 'Tạo quản trị viên',
            'guest' => true,
        ]);
    }

    public function setup(): never
    {
        if (User::count() > 0) {
            throw new \RuntimeException('Hệ thống đã có tài khoản.');
        }

        $username = input('username');
        $password = input('password');

        if ($password !== input('password_confirm')) {
            throw new \InvalidArgumentException(
                'Mật khẩu xác nhận không khớp.'
            );
        }

        User::create($username, $password, 'admin', null);

        flash('success', 'Đã tạo quản trị viên. Hãy đăng nhập.');

        redirect('login');
    }

    public function profile(): void
    {
        Auth::requireLogin();

        $employee = Auth::employeeId()
            ? \App\Models\Employee::find(Auth::employeeId())
            : null;

        View::render('auth/profile', [
            'title' => 'Tài khoản của tôi',
            'employee' => $employee,
        ]);
    }

    public function changePassword(): never
    {
        Auth::requireLogin();

        $stmt = db()->prepare(
            'SELECT password FROM users WHERE id = ?'
        );

        $stmt->execute([Auth::id()]);

        if (!password_verify(
            input('current_password'),
            (string) $stmt->fetchColumn()
        )) {
            throw new \InvalidArgumentException(
                'Mật khẩu hiện tại không đúng.'
            );
        }

        $new = input('new_password');

        if (
            strlen($new) < 8 ||
            $new !== input('confirm_password')
        ) {
            throw new \InvalidArgumentException(
                'Mật khẩu mới cần ít nhất 8 ký tự và phải khớp xác nhận.'
            );
        }

        $stmt = db()->prepare(
            'UPDATE users SET password = ? WHERE id = ?'
        );

        $stmt->execute([
            password_hash($new, PASSWORD_DEFAULT),
            Auth::id(),
        ]);

        flash('success', 'Đổi mật khẩu thành công.');

        redirect('profile');
    }
}
