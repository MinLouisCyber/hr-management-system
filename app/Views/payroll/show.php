<?php
/** @var array $row */

$role = \App\Core\Auth::role();
$editable = $row['status'] === 'draft' && $role !== 'employee';
$basic = 0;
if ($row['standard_work_days'] > 0) {
    $paidDays = min(
        (float)$row['actual_work_days'] + (float)$row['paid_leave_days'],
        (float)$row['standard_work_days']
    );
    $basic = (float)$row['base_salary'] * $paidDays / (float)$row['standard_work_days'];
}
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
<div class="page-heading">
    <div>
        <h1>Phiếu lương <span class="payroll-detail__heading-separator">·</span> <a class="employee-name-link" href="<?= url('employees.show', ['id' => $row['employee_id']]) ?>"><?= e($row['full_name']) ?></a></h1>
        <p><?= e($row['employee_code']) ?> · Tháng <?= (int)$row['month'] ?>/<?= (int)$row['year'] ?></p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-outline-secondary" href="<?= url('payroll', ['year' => $row['year'],'month' => $row['month']]) ?>">← Bảng lương</a>
        <span class="status-pill status-pill--<?= $payrollTone ?>">
            <?= e($payrollLabels[$row['status']]) ?>
        </span>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-7">
        <section class="surface-card payroll-slip">
            <div class="payroll-slip__banner">
                <span>PHIẾU LƯƠNG THÁNG <?= (int)$row['month'] ?>/<?= (int)$row['year'] ?></span>
                <strong><?= money($row['net_salary']) ?></strong>
                <small>Thực nhận</small>
            </div>
            <div class="payroll-slip__section">
                <h2 class="section-title">Tổng hợp công</h2>
                <div class="payroll-slip__line">
                    <span>Công chuẩn</span>
                    <strong><?= e($row['standard_work_days']) ?> ngày</strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Công thực tế</span>
                    <strong><?= e($row['actual_work_days']) ?> ngày</strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Nghỉ có lương</span>
                    <strong><?= e($row['paid_leave_days']) ?> ngày</strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Nghỉ không lương</span>
                    <strong><?= e($row['unpaid_leave_days']) ?> ngày</strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Nghỉ thai sản</span>
                    <strong><?= e($row['maternity_leave_days']) ?> ngày</strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Tăng ca</span>
                    <strong><?= (int)$row['overtime_minutes'] ?> phút</strong>
                </div>
            </div>
            <div class="payroll-slip__section">
                <h2 class="section-title">Chi tiết thu nhập</h2>
                <div class="payroll-slip__line">
                    <span>Lương cơ bản (lưu tại kỳ)</span>
                    <strong><?= money($row['base_salary']) ?></strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Lương theo công</span>
                    <strong><?= money($basic) ?></strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Tiền tăng ca</span>
                    <strong><?= money($row['overtime_pay']) ?></strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Chi trả thai sản</span>
                    <strong><?= money($row['maternity_pay']) ?></strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Thưởng</span>
                    <strong><?= money($row['reward_amount']) ?></strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Phụ cấp</span>
                    <strong><?= money($row['allowances']) ?></strong>
                </div>
                <div class="payroll-slip__line">
                    <span>Khoản trừ</span>
                    <strong>− <?= money($row['deductions']) ?></strong>
                </div>
                <div class="payroll-slip__line payroll-slip__line--total">
                    <span>Thực nhận</span>
                    <strong><?= money($row['net_salary']) ?></strong>
                </div>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="surface-card p-4 mb-3">
            <h2 class="section-title">Đánh giá & ghi nhận</h2>
            <dl class="detail-grid detail-grid--single">
                <div>
                    <dt>Điểm đánh giá</dt>
                    <dd><?= $row['performance_score'] !== null ? (int)$row['performance_score'].' / 100' : 'Chưa đánh giá' ?></dd>
                </div>
                <div>
                    <dt>Xếp loại</dt>
                    <dd><?= e(['excellent' => 'Xuất sắc','good' => 'Tốt','satisfactory' => 'Đạt','needs_improvement' => 'Cần cải thiện'][$row['performance_rating']] ?? '—') ?></dd>
                </div>
                <div>
                    <dt>Nhận xét</dt>
                    <dd><?= nl2br(e($row['evaluation_note'] ?: '—')) ?></dd>
                </div>
                <div>
                    <dt>Khen thưởng</dt>
                    <dd><?= e($row['reward_reason'] ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Kỷ luật</dt>
                    <dd>
                        <?= e(['none' => 'Không','warning' => 'Nhắc nhở','reprimand' => 'Khiển trách','other' => 'Khác'][$row['discipline_level']] ?? '—') ?>
                        <?php if ($row['discipline_reason']): ?>
                            <br />
                            <?= nl2br(e($row['discipline_reason'])) ?>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>
        <?php if ($editable): ?>
            <section class="surface-card p-4">
                <h2 class="section-title mb-3">Cập nhật bản nháp</h2>
                <form method="post" action="<?= url('payroll.update') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_route" value="payroll.show" />
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>" />
                    <?php if ($role === 'admin'): ?>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Thưởng</label>
                                <input
                                    class="form-control"
                                    type="number"
                                    name="reward_amount"
                                    min="0"
                                    step="1000"
                                    value="<?= e($row['reward_amount']) ?>"
                                />
                            </div>
                            <div class="col-6">
                                <label class="form-label">Phụ cấp</label>
                                <input
                                    class="form-control"
                                    type="number"
                                    name="allowances"
                                    min="0"
                                    step="1000"
                                    value="<?= e($row['allowances']) ?>"
                                />
                            </div>
                            <div class="col-6">
                                <label class="form-label">Khoản trừ</label>
                                <input
                                    class="form-control"
                                    type="number"
                                    name="deductions"
                                    min="0"
                                    step="1000"
                                    value="<?= e($row['deductions']) ?>"
                                />
                            </div>
                            <div class="col-6">
                                <label class="form-label">Chi trả thai sản</label>
                                <input
                                    class="form-control"
                                    type="number"
                                    name="maternity_pay"
                                    min="0"
                                    step="1000"
                                    value="<?= e($row['maternity_pay']) ?>"
                                />
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Lý do thưởng</label>
                        <input class="form-control" name="reward_reason" value="<?= e($row['reward_reason']) ?>" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Điểm đánh giá (0–100)</label>
                        <input
                            class="form-control"
                            type="number"
                            name="performance_score"
                            min="0"
                            max="100"
                            value="<?= e($row['performance_score']) ?>"
                        />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nhận xét</label>
                        <textarea class="form-control" name="evaluation_note" rows="3"><?= e($row['evaluation_note']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mức kỷ luật</label>
                        <select class="form-select" name="discipline_level">
                            <?php foreach (['none' => 'Không','warning' => 'Nhắc nhở','reprimand' => 'Khiển trách','other' => 'Khác'] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $row['discipline_level'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lý do kỷ luật</label>
                        <textarea class="form-control" name="discipline_reason" rows="2"><?= e($row['discipline_reason']) ?></textarea>
                    </div>
                    <button class="btn btn-primary w-100">Lưu bản nháp</button>
                </form>
            </section>
        <?php endif; ?>
        <?php if ($role === 'admin' && $row['status'] !== 'paid'): ?>
            <section class="surface-card p-4 mt-3">
                <h2 class="section-title">Quy trình duyệt</h2>
                <p class="form-hint">Sau khi duyệt, số liệu kỳ này sẽ không tính lại.</p>
                <form method="post" action="<?= url('payroll.status') ?>" data-confirm="Xác nhận chuyển trạng thái bảng lương?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_route" value="payroll.show" />
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>" />
                    <input type="hidden" name="status" value="<?= $row['status'] === 'draft' ? 'approved' : 'paid' ?>" />
                    <button class="btn btn-success w-100"><?= $row['status'] === 'draft' ? 'Duyệt bảng lương' : 'Đánh dấu đã trả' ?></button>
                </form>
            </section>
        <?php endif; ?>
    </div>
</div>
