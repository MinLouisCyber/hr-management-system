<?php
/** @var array $stats */
/** @var array $departments */
/** @var int $pending */
/** @var array|null $today */
/** @var array $recent */
/** @var array $alerts */
/** @var array $trend */

$total = (int)($stats['active'] ?? 0);
$todayCount = (int)($stats['present_today'] ?? 0);
$percent = $total > 0 ? min(100, round($todayCount / $total * 100)) : 0;
$palette = ['#2e70ef', '#f8ad35', '#30c487', '#8b63d7', '#ec6c9b', '#28b6db', '#f47850', '#9ab2c9'];
$sum = max(1, array_sum(array_map(static fn ($d) => (int)$d['total'], $departments)));
$cursor = 0;
$segments = [];
foreach ($departments as $i => $item) {
    $next = $cursor + ((int)$item['total'] / $sum * 100);
    $segments[] = $palette[$i % count($palette)] . ' ' . $cursor . '% ' . $next . '%';
    $cursor = $next;
}
$role = \App\Core\Auth::role();
$flowMax = max(1, ...array_merge(array_column($trend, 'hires'), array_column($trend, 'resignations')));
$headMax = max(1, ...array_column($trend, 'headcount'));
$hiresPath = [];
$resignationsPath = [];
foreach ($trend as $i => $point) {
    $x = 24 + $i * (552 / max(1, count($trend) - 1));
    $hiresPath[] = round($x, 1) . ',' . round(125 - $point['hires'] / $flowMax * 95, 1);
    $resignationsPath[] = round($x, 1) . ',' . round(125 - $point['resignations'] / $flowMax * 95, 1);
}
?>
<div class="dashboard-tabs">
    <nav class="dashboard-tabs__links" aria-label="Tổng quan">
        <span class="dashboard-tabs__link dashboard-tabs__link--active">Báo cáo</span>
        <a class="dashboard-tabs__link" href="#dashboard-reminders">Nhắc việc</a>
    </nav>
    <div class="dashboard-tabs__tools">
        <span>
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            Tháng <?= e(date('m/Y')) ?>
        </span>
        <a href="<?= url('reports') ?>" class="btn btn-sm btn-outline-secondary">
            Xem báo cáo
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
        </a>
    </div>
</div>
<div class="dashboard-summary">
    <section class="dashboard-kpis" aria-label="Chỉ số nhân sự">
        <?php
    $cards = [
      ['Nhân viên mới', (int)($stats['new_this_month'] ?? 0), 'Tháng này', 'primary', 'bi-arrow-up-right', $hiresPath],
      ['Đi muộn', (int)($stats['late_today'] ?? 0), 'Hôm nay', 'warning', 'bi-clock-history', null],
      ['Nghỉ việc', (int)($stats['resigned_this_month'] ?? 0), 'Tháng này', 'danger', 'bi-arrow-down-right', $resignationsPath],
    ];
foreach ($cards as [$label, $value, $period, $tone, $icon, $points]): ?>
        <div class="dashboard-kpi dashboard-kpi--<?= $tone ?>">
            <div class="dashboard-kpi__heading">
                <span><?= e($label) ?></span>
                <small>
                    <?= e($period) ?>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </small>
            </div>
            <div class="dashboard-kpi__value">
                <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
                <strong><?= number_format($value, 0, ',', '.') ?></strong>
            </div>
            <?php if ($points): ?>
                <svg
                    class="dashboard-kpi__sparkline"
                    viewBox="0 0 600 145"
                    preserveAspectRatio="none"
                    role="img"
                    aria-label="Xu hướng 6 tháng"
                >
                    <polygon points="24,145 <?= e(implode(' ', $points)) ?> 576,145" />
                    <polyline points="<?= e(implode(' ', $points)) ?>" />
                </svg>
            <?php else: ?>
                <div class="dashboard-kpi__meter" role="img" aria-label="<?= $todayCount ? round($value / $todayCount * 100) : 0 ?>% số người đã chấm công">
                    <span style="width: <?= $todayCount ? min(100, round($value / $todayCount * 100)) : 0 ?>%"></span>
                </div>
                <small class="dashboard-kpi__context">Trong <?= $todayCount ?> người đã chấm công</small>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </section>
    <section class="dashboard-headcount">
        <h2>Tổng số nhân viên</h2>
        <strong class="dashboard-headcount__total"><?= number_format($total, 0, ',', '.') ?></strong>
        <div class="dashboard-headcount__row">
            <span>
                <i class="bi bi-person-check" aria-hidden="true"></i>
                Đang làm việc
            </span>
            <strong><?= number_format($total, 0, ',', '.') ?></strong>
        </div>
        <div class="dashboard-headcount__row">
            <span>
                <i class="bi bi-person-plus" aria-hidden="true"></i>
                Mới trong tháng
            </span>
            <strong><?= (int)($stats['new_this_month'] ?? 0) ?></strong>
        </div>
        <div class="dashboard-headcount__row">
            <span>
                <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                Nghỉ hôm nay
            </span>
            <strong><?= (int)($stats['leave_today'] ?? 0) ?></strong>
        </div>
    </section>
</div>
<div class="dashboard-charts">
    <section class="surface-card dashboard-chart">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Cơ cấu nhân sự theo phòng ban</h2>
                <p class="section-subtitle">Nhân viên đang làm · <?= e(date('d/m/Y')) ?></p>
            </div>
            <a href="<?= url('departments') ?>" class="text-link">Xem phòng ban</a>
        </div>
        <div class="department-chart">
            <div class="department-chart__ring" style="background: conic-gradient(<?= e($segments ? implode(',', $segments) : '#e9edf5 0% 100%') ?>)">
                <div>
                    <strong><?= $total ?></strong>
                    <small>Nhân viên</small>
                </div>
            </div>
            <div class="department-chart__legend">
                <?php foreach ($departments as $i => $department): ?>
                    <div>
                        <span class="fact-dot" style="background: <?= e($palette[$i % count($palette)]) ?>"></span>
                        <span><?= e($department['department_name']) ?></span>
                        <strong><?= (int)$department['total'] ?></strong>
                    </div>
                <?php endforeach; ?>
                <?php if (!$departments): ?>
                    <p class="dashboard-chart__empty">Chưa có phòng ban.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="surface-card dashboard-chart">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Tình hình chấm công</h2>
                <p class="section-subtitle">Dữ liệu trong ngày · <?= e(date('d/m/Y')) ?></p>
            </div>
            <a href="<?= url('attendance') ?>" class="text-link">Xem bảng công</a>
        </div>
        <div class="attendance-overview">
            <div class="attendance-overview__ring" style="--ring: <?= $percent ?>%">
                <div>
                    <strong><?= $percent ?>%</strong>
                    <small>Có mặt</small>
                </div>
            </div>
            <div class="attendance-overview__facts">
                <div>
                    <span class="fact-dot fact-dot--blue"></span>
                    <span>Đã chấm công</span>
                    <strong><?= $todayCount ?></strong>
                </div>
                <div>
                    <span class="fact-dot fact-dot--orange"></span>
                    <span>Đi muộn</span>
                    <strong><?= (int)($stats['late_today'] ?? 0) ?></strong>
                </div>
                <div>
                    <span class="fact-dot fact-dot--purple"></span>
                    <span>Chưa check-out</span>
                    <strong><?= (int)($stats['not_checked_out'] ?? 0) ?></strong>
                </div>
                <div>
                    <span class="fact-dot fact-dot--green"></span>
                    <span>Đơn nghỉ chờ duyệt</span>
                    <strong><?= $pending ?></strong>
                </div>
            </div>
        </div>
    </section>
    <section class="surface-card dashboard-reminders" id="dashboard-reminders">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Nhắc việc</h2>
                <p class="section-subtitle">Thông tin cần theo dõi</p>
            </div>
        </div>
        <div class="dashboard-reminders__list">
            <?php if ($role !== 'employee'): ?>
                <a href="<?= url('leaves') ?>" class="dashboard-reminders__item">
                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                    <span>Đơn nghỉ chờ duyệt</span>
                    <strong><?= $pending ?></strong>
                </a>
            <?php endif; ?>
            <?php foreach ($alerts as $alert): ?>
                <a href="<?= url('employees.show', ['id' => $alert['employee']['id']]) ?>" class="dashboard-reminders__item">
                    <i class="bi <?= $alert['type'] === 'Sinh nhật sắp tới' ? 'bi-gift' : 'bi-file-earmark-text' ?>" aria-hidden="true"></i>
                    <span>
                        <?= e($alert['type']) ?>
                        <small><?= e($alert['employee']['full_name']) ?> · <?= date_vi($alert['date']) ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
            <?php if (!$alerts && $role === 'employee'): ?>
                <p class="dashboard-reminders__empty">Chưa có nhắc việc trong thời gian tới.</p>
            <?php endif; ?>
        </div>
    </section>
</div>
<div class="dashboard-trends">
    <section class="surface-card dashboard-trend">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Biến động nhân sự</h2>
                <p class="section-subtitle">Số người vào làm và nghỉ việc trong 6 tháng</p>
            </div>
        </div>
        <div class="dashboard-trend__plot">
            <svg
                viewBox="0 0 600 145"
                role="img"
                aria-label="Biểu đồ nhân viên mới và nghỉ việc trong 6 tháng"
                preserveAspectRatio="none"
            >
                <line x1="0" y1="30" x2="600" y2="30" />
                <line x1="0" y1="78" x2="600" y2="78" />
                <line x1="0" y1="125" x2="600" y2="125" />
                <polyline class="dashboard-trend__line dashboard-trend__line--hires" points="<?= e(implode(' ', $hiresPath)) ?>" />
                <polyline class="dashboard-trend__line dashboard-trend__line--resignations" points="<?= e(implode(' ', $resignationsPath)) ?>" />
            </svg>
            <div class="dashboard-trend__labels">
                <?php foreach ($trend as $point): ?>
                    <span><?= e(substr($point['label'], 0, 2)) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="dashboard-trend__legend">
            <span>
                <i class="fact-dot fact-dot--blue"></i>
                Nhân viên mới
            </span>
            <span>
                <i class="fact-dot fact-dot--orange"></i>
                Nghỉ việc
            </span>
        </div>
    </section>
    <section class="surface-card dashboard-trend">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Số lượng nhân sự</h2>
                <p class="section-subtitle">Nhân viên theo từng tháng</p>
            </div>
            <strong class="dashboard-trend__total"><?= number_format($total, 0, ',', '.') ?></strong>
        </div>
        <div class="dashboard-trend__bars">
            <?php foreach ($trend as $point): ?>
                <div class="dashboard-trend__bar-group" title="<?= e($point['label']) ?>: <?= $point['headcount'] ?> nhân viên">
                    <span class="dashboard-trend__bar" style="height: <?= round($point['headcount'] / $headMax * 100, 1) ?>%"></span>
                    <small><?= e(substr($point['label'], 0, 2)) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<div class="dashboard-lower">
    <section class="surface-card">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Truy cập nhanh</h2>
                <p class="section-subtitle">Các nghiệp vụ thường dùng</p>
            </div>
        </div>
        <div class="quick-grid">
            <a class="quick-grid__item" href="<?= url('employees') ?>">
                <span><i class="bi bi-person-lines-fill" aria-hidden="true"></i></span>
                <strong>Hồ sơ nhân viên</strong>
                <small>Tra cứu thông tin</small>
            </a>
            <a class="quick-grid__item" href="<?= url('attendance') ?>">
                <span><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                <strong>Chấm công</strong>
                <small>Bảng công tháng</small>
            </a>
            <a class="quick-grid__item" href="<?= url('leaves') ?>">
                <span><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
                <strong>Nghỉ phép</strong>
                <small><?= $pending ?> đơn chờ duyệt</small>
            </a>
            <a class="quick-grid__item" href="<?= url('payroll') ?>">
                <span><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                <strong>Bảng lương</strong>
                <small>Phiếu lương tháng</small>
            </a>
        </div>
    </section>
    <section class="surface-card">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Chấm công của tôi</h2>
                <p class="section-subtitle">Hôm nay</p>
            </div>
        </div>
        <?php if (\App\Core\Auth::employeeId()): ?>
            <div class="my-attendance">
                <p class="my-attendance__status"><?= $today ? ($today['record_type'] === 'leave' ? 'Đang có đơn nghỉ' : ($today['check_out'] ? 'Đã hoàn thành' : 'Đã check-in')) : 'Chưa check-in' ?></p>
                <div class="my-attendance__times">
                    <div>
                        <small>Giờ vào</small>
                        <strong><?= $today && $today['check_in'] ? e(date('H:i', strtotime($today['check_in']))) : '--:--' ?></strong>
                    </div>
                    <div>
                        <small>Giờ ra</small>
                        <strong><?= $today && $today['check_out'] ? e(date('H:i', strtotime($today['check_out']))) : '--:--' ?></strong>
                    </div>
                </div>
                <?php if (!$today || ($today['record_type'] === 'leave' && $today['status'] === 'leave_rejected')): ?>
                    <form data-ajax-form action="<?= url('attendance.checkin') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary w-100">Check-in ngay</button>
                    </form>
                <?php elseif ($today['record_type'] === 'work' && !$today['check_out']): ?>
                    <form data-ajax-form action="<?= url('attendance.checkout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary w-100">Check-out</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="dashboard-reminders__empty">Tài khoản này chưa liên kết với hồ sơ nhân viên.</p>
        <?php endif; ?>
    </section>
</div>
