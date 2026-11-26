<?php
/** @var string $title */
/** @var string $content */

use App\Core\Auth;

$guest = $guest ?? false;
$employeeRole = !$guest && Auth::role() === 'employee';
$current = (string)($_GET['route'] ?? 'dashboard');
$listHeaderPage = in_array(
    $current,
    ['employees', 'departments', 'positions', 'attendance', 'leaves', 'payroll', 'reports', 'users'],
    true
);
$listPage = $listHeaderPage && ($current !== 'attendance' || !Auth::employeeId());
$moduleGroups = [
    'attendance' => [['attendance', 'Bảng công'], ['leaves', 'Đơn nghỉ']],
    'leaves' => [['attendance', 'Bảng công'], ['leaves', 'Đơn nghỉ']],
    'departments' => [['departments', 'Phòng ban'], ['positions', 'Chức vụ']],
    'positions' => [['departments', 'Phòng ban'], ['positions', 'Chức vụ']],
    'payroll' => [['payroll', 'Bảng lương'], ['reports', 'Báo cáo công']],
    'reports' => [['payroll', 'Bảng lương'], ['reports', 'Báo cáo công']],
];
$moduleTabs = $current === 'payroll.show' || $employeeRole ? [] : ($moduleGroups[$current] ?? []);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$bodyClasses = ['app-body'];
[$homeRoute, $homeParams] = Auth::homeDestination();
$homeUrl = url($homeRoute, $homeParams);
if ($guest) {
    $bodyClasses[] = 'app-body--guest';
} else {
    $bodyClasses[] = $current === 'dashboard' ? 'app-body--dashboard' : 'app-body--module';
    if ($current === 'payroll.show') {
        $bodyClasses[] = 'app-body--payroll-detail';
    }
    if ($listHeaderPage) {
        $bodyClasses[] = 'app-body--list-header';
    }
    if ($listPage) {
        $bodyClasses[] = 'app-body--list';
    }
}
?>
<!doctype html>
<html lang="vi">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="<?= e(csrf_token()) ?>" />
        <title><?= e($title ?? 'QLNV') ?> · QLNV</title>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap"
            rel="stylesheet"
        />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
            rel="stylesheet"
        />
        <link rel="stylesheet" href="assets/css/app.css" />
        <link rel="stylesheet" href="assets/css/amis-theme.css?v=<?= (int)filemtime(dirname(__DIR__, 2).'/public/assets/css/amis-theme.css') ?>" />
    </head>
    <body class="<?= implode(' ', $bodyClasses) ?>">
        <?php if (!$guest): ?>
            <div class="app-shell">
                <aside class="sidebar" id="sidebar">
                    <a class="sidebar__brand" href="<?= $homeUrl ?>">
                        <span class="sidebar__brand-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                        <span>
                            QLNV
                            <small>Thông tin nhân sự</small>
                        </span>
                    </a>
                    <div class="sidebar__label">QUẢN LÝ NHÂN SỰ</div>
                    <nav class="sidebar__nav" aria-label="Điều hướng chính">
                        <?php
                        $links = [
                            ['employees', 'bi-person-lines-fill', 'Hồ sơ nhân viên'],
                            ['departments', 'bi-diagram-3', 'Phòng ban'],
                            ['positions', 'bi-person-gear', 'Chức vụ'],
                            ['attendance', 'bi-clock-history', 'Chấm công'],
                            ['leaves', 'bi-calendar2-check', 'Nghỉ phép'],
                            ['payroll', 'bi-wallet2', 'Bảng lương'],
                        ];
                        if (!$employeeRole) {
                            array_unshift($links, ['dashboard', 'bi-house-door', 'Tổng quan']);
                            $links[] = ['reports', 'bi-bar-chart-line', 'Báo cáo'];
                        }
                        if (Auth::role() === 'admin') {
                            $links[] = ['users', 'bi-people', 'Tài khoản'];
                        }
                        foreach ($links as [$route, $icon, $label]):
                            $active = $current === $route
                                || ($route === 'employees' && str_starts_with($current, 'employees.'))
                                || ($employeeRole && $route === 'employees' && $current === 'profile' && !Auth::employeeId())
                                || ($route === 'payroll' && str_starts_with($current, 'payroll.'));
                            $linkUrl = $employeeRole && $route === 'employees' ? $homeUrl : url($route);
                        ?>
                            <a class="sidebar__link<?= $active ? ' sidebar__link--active' : '' ?>" href="<?= $linkUrl ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                                <span class="sidebar__icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span>
                                <span class="sidebar__link-label"><?= e($label) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                    <button class="sidebar__collapse" type="button" data-sidebar-collapse aria-label="Thu gọn menu">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        <span>Thu gọn</span>
                    </button>
                </aside>
                <div class="app-shell__main">
                    <header class="topbar">
                        <button class="topbar__menu" type="button" data-sidebar-toggle aria-label="Mở menu">
                            <i class="bi bi-list" aria-hidden="true"></i>
                        </button>
                        <a class="topbar__apps" href="<?= $homeUrl ?>" title="<?= $employeeRole ? 'Hồ sơ của tôi' : 'Tổng quan' ?>" aria-label="<?= $employeeRole ? 'Hồ sơ của tôi' : 'Tổng quan' ?>">
                            <i class="bi bi-grid-3x3-gap-fill" aria-hidden="true"></i>
                        </a>
                        <div class="topbar__identity">
                            <span class="topbar__app-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                            <strong>Thông tin nhân sự</strong>
                        </div>
                        <?php if (!$employeeRole): ?>
                        <form class="topbar__search" action="<?= url('employees') ?>" method="get">
                            <input type="hidden" name="route" value="employees" />
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input name="q" placeholder="Tìm kiếm nhân viên..." aria-label="Tìm kiếm nhân viên" />
                        </form>
                        <?php endif; ?>
                        <div class="topbar__spacer"></div>
                        <?php if (Auth::role() === 'admin'): ?>
                            <a class="topbar__create" href="<?= url('employees.form') ?>">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                Thêm nhân viên
                            </a>
                        <?php endif; ?>
                        <a class="topbar__quick" href="<?= url('leaves') ?>" title="Đơn nghỉ" aria-label="Đơn nghỉ">
                            <i class="bi bi-bell" aria-hidden="true"></i>
                        </a>
                        <a class="topbar__quick" href="<?= url('profile') ?>" title="Hồ sơ của tôi" aria-label="Hồ sơ của tôi">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                        </a>
                        <a class="topbar__user" href="<?= Auth::employeeId() ? url('employees.show', ['id' => Auth::employeeId()]) : url('profile') ?>">
                            <strong><?= e(Auth::user()['full_name'] ?? '') ?></strong>
                            <small><?= e(['admin' => 'Quản trị viên','manager' => 'Trưởng phòng','employee' => 'Nhân viên'][Auth::role()] ?? '') ?></small>
                        </a>
                        <a class="topbar__avatar" href="<?= url('profile') ?>" title="Hồ sơ của tôi" aria-label="Hồ sơ của tôi">
                            <?= e(mb_strtoupper(mb_substr(Auth::user()['full_name'] ?? 'Q', 0, 1))) ?>
                        </a>
                        <form action="<?= url('logout') ?>" method="post" class="topbar__logout">
                            <?= csrf_field() ?>
                            <button type="submit" title="Đăng xuất" aria-label="Đăng xuất">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            </button>
                        </form>
                    </header>
                    <main class="page-content">
                        <?php if ($moduleTabs): ?>
                            <nav class="module-tabs" aria-label="Các mục trong phân hệ">
                                <?php foreach ($moduleTabs as [$moduleRoute, $moduleLabel]): ?>
                                    <?php $moduleActive = $current === $moduleRoute || ($moduleRoute === 'payroll' && $current === 'payroll.show'); ?>
                                    <a class="module-tabs__link<?= $moduleActive ? ' module-tabs__link--active' : '' ?>" href="<?= url($moduleRoute) ?>" <?= $moduleActive ? 'aria-current="page"' : '' ?>>
                                        <?= e($moduleLabel) ?>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        <?php endif; ?>
                        <?php if ($flash): ?>
                            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                                <?= e($flash['message']) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                            </div>
                        <?php endif; ?>
                        <?= $content ?>
                    </main>
                </div>
            </div>
        <?php else: ?>
            <main class="guest-page">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                <?php endif; ?>
                <?= $content ?>
            </main>
        <?php endif; ?>
        <div class="toast-container position-fixed bottom-0 end-0 p-3">
            <div id="app-toast" class="toast align-items-center border-0" role="status">
                <div class="d-flex">
                    <div class="toast-body"></div>
                    <button
                        type="button"
                        class="btn-close me-2 m-auto"
                        data-bs-dismiss="toast"
                        aria-label="Đóng"
                    ></button>
                </div>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
        <script src="assets/js/app.js?v=<?= (int)filemtime(dirname(__DIR__, 2).'/public/assets/js/app.js') ?>"></script>
    </body>
</html>
