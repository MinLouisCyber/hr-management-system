<?php
/** @var array $rows */
/** @var int $year */
/** @var int $month */
/** @var int $departmentId */
/** @var array $departments */

$role = \App\Core\Auth::role();
$sum = [
    'worked_days' => 0,
    'paid_leave_days' => 0,
    'absent_days' => 0,
    'late_count' => 0,
];
foreach ($rows as $row) {
    foreach ($sum as $key => $_) {
        $sum[$key] += $row[$key];
    }
}
$reportMetrics = [
    ['Ngày làm', $sum['worked_days'], 'primary'],
    ['Nghỉ có lương', $sum['paid_leave_days'], 'success'],
    ['Vắng mặt', $sum['absent_days'], 'warning'],
    ['Lượt đi muộn', $sum['late_count'], 'info'],
];
?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">PHÂN TÍCH NHÂN SỰ</p>
        <h1>Báo cáo công tháng</h1>
        <p>Tổng hợp theo nhân viên và phòng ban, tính đến ngày hiện tại.</p>
    </div>
    <?php if ($role !== 'employee'): ?>
        <a class="btn btn-outline-secondary" href="<?= url('report.monthly', ['year' => $year,'month' => $month,'department_id' => $departmentId]) ?>">↓ Xuất CSV</a>
    <?php endif; ?>
</div>
<div class="row g-3 mb-3">
    <?php foreach ($reportMetrics as [$label, $value, $tone]): ?>
        <div class="col-6 col-xl-3">
            <div class="metric-card metric-card--<?= $tone ?>">
                <span class="metric-card__top"><?= $label ?></span>
                <strong class="metric-card__value"><?= $value ?></strong>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<section class="surface-card">
    <div class="surface-card__header">
        <div>
            <h2 class="section-title">Tổng hợp tháng <?= $month ?>/<?= $year ?></h2>
            <p class="section-subtitle"><?= count($rows) ?> nhân viên</p>
        </div>
    </div>
    <form class="filter-bar" method="get" action="<?= url('reports') ?>">
        <input type="hidden" name="route" value="reports" />
        <select class="form-select" name="month" aria-label="Tháng">
            <?php for ($i = 1;$i <= 12;$i++): ?>
                <option value="<?= $i ?>" <?= $i === $month ? 'selected' : '' ?>>Tháng <?= $i ?></option>
            <?php endfor; ?>
        </select>
        <input
            class="form-control"
            type="number"
            name="year"
            value="<?= $year ?>"
            min="2000"
            max="2200"
            aria-label="Năm"
        />
        <?php if ($role === 'admin'): ?>
            <select class="form-select" name="department_id">
                <option value="">Tất cả phòng ban</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $departmentId === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['department_name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button class="btn btn-outline-primary">Xem</button>
    </form>
    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nhân viên</th>
                    <th>Phòng ban</th>
                    <th>Công chuẩn</th>
                    <th>Đi làm</th>
                    <th>Nghỉ có lương</th>
                    <th>Nghỉ không lương</th>
                    <th>Thai sản</th>
                    <th>Vắng mặt</th>
                    <th>Đi muộn</th>
                    <th>Tăng ca</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <a class="employee-name-link" href="<?= url('employees.show', ['id' => $row['id']]) ?>"><?= e($row['full_name']) ?></a>
                            <br />
                            <small class="text-muted"><?= e($row['employee_code']) ?></small>
                        </td>
                        <td><?= e($row['department_name']) ?></td>
                        <td><?= (int)$row['standard_days'] ?></td>
                        <td><?= (int)$row['worked_days'] ?></td>
                        <td><?= (int)$row['paid_leave_days'] ?></td>
                        <td><?= (int)$row['unpaid_leave_days'] ?></td>
                        <td><?= (int)$row['maternity_days'] ?></td>
                        <td><?= (int)$row['absent_days'] ?></td>
                        <td><?= (int)$row['late_count'] ?> lần / <?= (int)$row['late_minutes'] ?> phút</td>
                        <td><?= (int)$row['overtime_minutes'] ?> phút</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$rows): ?>
        <div class="empty-state">Chưa có nhân viên trong kỳ này.</div>
    <?php endif; ?>
</section>
