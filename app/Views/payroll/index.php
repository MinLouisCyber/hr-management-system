<?php
/** @var array $rows */
/** @var int $year */
/** @var int $month */
/** @var int $departmentId */
/** @var array $departments */
/** @var array $employees */

$role = \App\Core\Auth::role();
$total = array_sum(array_map(static fn ($r) => (float)$r['net_salary'], $rows)); ?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">THU NHẬP</p>
        <h1>Bảng lương</h1>
        <p>Tháng <?= $month ?>/<?= $year ?> · <?= count($rows) ?> phiếu lương</p>
    </div>
    <div class="page-heading__actions">
        <?php if ($role === 'admin'): ?>
            <a class="btn btn-outline-secondary" href="<?= url('report.payroll', ['year' => $year,'month' => $month,'department_id' => $departmentId]) ?>">↓ Xuất CSV</a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generate-modal">
                + Tạo bảng lương
            </button>
        <?php endif; ?>
    </div>
</div>
<?php if ($role !== 'employee'): ?>
    <div class="row g-3 mb-3">
        <div class="<?= $role === 'admin' ? 'col-md-6' : 'col-12' ?>">
            <div class="metric-card metric-card--primary">
                <span class="metric-card__top">Số phiếu lương</span>
                <strong class="metric-card__value"><?= count($rows) ?></strong>
            </div>
        </div>
        <?php if ($role === 'admin'): ?>
            <div class="col-md-6">
                <div class="metric-card metric-card--success">
                    <span class="metric-card__top">Tổng lương thực nhận</span>
                    <strong class="metric-card__value"><?= money($total) ?></strong>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<section class="surface-card">
    <div class="surface-card__header">
        <div>
            <h2 class="section-title">Phiếu lương theo kỳ</h2>
            <p class="section-subtitle">Dữ liệu được giữ nguyên sau khi duyệt</p>
        </div>
    </div>
    <form class="filter-bar" method="get" action="<?= url('payroll') ?>">
        <input type="hidden" name="route" value="payroll" />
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
                    <th>Công thực tế</th>
                    <th>Phép có lương</th>
                    <th>Tăng ca</th>
                    <th>Thưởng</th>
                    <th>Thực nhận</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Chi tiết</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $payrollTone = [
                        'paid' => 'success',
                        'approved' => 'info',
                    ][$row['status']] ?? 'warning';
                    $payrollLabels = [
                        'draft' => 'Nháp',
                        'approved' => 'Đã duyệt',
                        'paid' => 'Đã trả',
                    ];
                    ?>
                    <tr>
                        <td>
                            <a class="employee-name-link" href="<?= url('employees.show', ['id' => $row['employee_id']]) ?>"><?= e($row['full_name']) ?></a>
                            <br />
                            <small class="text-muted"><?= e($row['employee_code']) ?></small>
                        </td>
                        <td><?= e($row['department_name']) ?></td>
                        <td><?= e($row['actual_work_days']) ?> / <?= e($row['standard_work_days']) ?></td>
                        <td><?= e($row['paid_leave_days']) ?></td>
                        <td><?= money($row['overtime_pay']) ?></td>
                        <td><?= money($row['reward_amount']) ?></td>
                        <td><strong class="text-primary"><?= money($row['net_salary']) ?></strong></td>
                        <td>
                            <span class="status-pill status-pill--<?= $payrollTone ?>">
                                <?= e($payrollLabels[$row['status']]) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="<?= url('payroll.show', ['id' => $row['id']]) ?>">Xem phiếu</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$rows): ?>
        <div class="empty-state">Chưa có bảng lương trong kỳ này.</div>
    <?php endif; ?>
</section>
<?php if ($role === 'admin'): ?>
    <div class="modal fade" id="generate-modal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= url('payroll.generate') ?>" data-ajax-form>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Tạo bảng lương nháp</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Tháng</label>
                            <select class="form-select" name="month">
                                <?php for ($i = 1;$i <= 12;$i++): ?>
                                    <option value="<?= $i ?>" <?= $i === $month ? 'selected' : '' ?>>Tháng <?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Năm</label>
                            <input
                                class="form-control"
                                name="year"
                                type="number"
                                min="2000"
                                max="2200"
                                value="<?= $year ?>"
                            />
                        </div>
                    </div>
                    <label class="form-label">Nhân viên</label>
                    <select class="form-select" name="employee_id">
                        <option value="">Tất cả nhân viên đang làm</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int)$employee['id'] ?>"><?= e($employee['employee_code'].' · '.$employee['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint mt-2">
                        Chỉ bảng lương nháp được tính lại. Mặc định công chuẩn là thứ Hai–thứ Sáu; hệ số tăng ca là 1,5.
                    </p>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">Tạo / tính lại</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>
