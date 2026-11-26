<?php
/** @var array $requests */
/** @var array|null $balance */

$role = \App\Core\Auth::role();
$types = ['annual' => 'Phép năm','sick' => 'Nghỉ ốm','maternity' => 'Thai sản','unpaid' => 'Không lương','personal' => 'Việc riêng','other' => 'Khác']; ?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">NGÀY NGHỈ</p>
        <h1>Nghỉ phép</h1>
        <p>Đăng ký, theo dõi và duyệt đơn nghỉ.</p>
    </div>
    <?php if (\App\Core\Auth::employeeId()): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#leave-modal">+ Xin nghỉ</button>
    <?php endif; ?>
</div>
<?php if ($balance): ?>
    <?php
    $balanceMetrics = [
        ['Chỉ tiêu phép năm', $balance['quota'], 'primary'],
        ['Đã nghỉ', $balance['used'], 'success'],
        ['Đang chờ duyệt', $balance['pending'], 'warning'],
        ['Còn có thể xin', $balance['remaining'], 'info'],
    ];
    ?>
    <div class="row g-3 mb-3">
        <?php foreach ($balanceMetrics as [$label, $value, $tone]): ?>
            <div class="col-6 col-xl-3">
                <div class="metric-card metric-card--<?= $tone ?>">
                    <span class="metric-card__top"><?= e($label) ?></span>
                    <strong class="metric-card__value"><?= e($value) ?></strong>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<section class="surface-card">
    <div class="surface-card__header">
        <div>
            <h2 class="section-title">Danh sách đơn nghỉ</h2>
            <p class="section-subtitle"><?= count($requests) ?> đơn</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nhân viên</th>
                    <th>Khoảng ngày</th>
                    <th>Số ngày</th>
                    <th>Loại nghỉ</th>
                    <th>Lý do</th>
                    <th>Trạng thái</th>
                    <?php if ($role !== 'employee'): ?>
                        <th class="text-end">Xử lý</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $request): ?>
                    <?php
                    $requestTone = $request['status'] === 'leave_approved'
                        ? 'success'
                        : ($request['status'] === 'leave_rejected' ? 'muted' : 'warning');
                    $requestLabels = [
                        'leave_pending' => 'Chờ duyệt',
                        'leave_approved' => 'Đã duyệt',
                        'leave_rejected' => 'Từ chối',
                    ];
                    $reviewData = [
                        'code' => $request['leave_request_code'],
                        'full_name' => $request['full_name'],
                        'leave_type' => $request['leave_type'],
                    ];
                    ?>
                    <tr>
                        <td>
                            <a class="employee-name-link" href="<?= url('employees.show', ['id' => $request['employee_id']]) ?>"><?= e($request['full_name']) ?></a>
                            <br />
                            <small class="text-muted"><?= e($request['department_name']) ?></small>
                        </td>
                        <td><?= date_vi($request['start_date']) ?> – <?= date_vi($request['end_date']) ?></td>
                        <td><?= (int)$request['total_days'] ?></td>
                        <td><?= e($types[$request['leave_type']] ?? $request['leave_type']) ?></td>
                        <td class="text-wrap" style="min-width: 180px"><?= e($request['leave_reason']) ?></td>
                        <td>
                            <span class="status-pill status-pill--<?= $requestTone ?>">
                                <?= e($requestLabels[$request['status']] ?? $request['status']) ?>
                            </span>
                            <?php if ($request['status'] === 'leave_approved'): ?>
                                <br />
                                <small><?= $request['is_paid_leave'] ? 'Có lương' : 'Không lương / chi trả riêng' ?></small>
                            <?php endif; ?>
                        </td>
                        <?php if ($role !== 'employee'): ?>
                            <td class="text-end">
                                <?php if ($request['status'] === 'leave_pending' && (int)$request['employee_id'] !== \App\Core\Auth::employeeId()): ?>
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#review-modal"
                                        data-fill-modal="<?= e(json_encode($reviewData, JSON_UNESCAPED_UNICODE)) ?>"
                                    >
                                        Duyệt
                                    </button>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$requests): ?>
        <div class="empty-state">Chưa có đơn nghỉ nào.</div>
    <?php endif; ?>
</section>
<?php if (\App\Core\Auth::employeeId()): ?>
    <div class="modal fade" id="leave-modal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= url('leaves.request') ?>" data-ajax-form>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Xin nghỉ phép</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Từ ngày</label>
                            <input class="form-control" type="date" name="start_date" min="<?= e(date('Y-m-d')) ?>" required />
                        </div>
                        <div class="col-6">
                            <label class="form-label">Đến ngày</label>
                            <input class="form-control" type="date" name="end_date" min="<?= e(date('Y-m-d')) ?>" required />
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Loại nghỉ</label>
                        <select class="form-select" name="leave_type">
                            <?php foreach ($types as $value => $label): ?>
                                <option value="<?= e($value) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Lý do *</label>
                        <textarea class="form-control" name="leave_reason" rows="3" required></textarea>
                    </div>
                    <small class="form-hint">Đơn nhiều ngày được lưu theo từng ngày và duyệt cùng lúc.</small>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">Gửi đơn</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?php if ($role !== 'employee'): ?>
    <div class="modal fade" id="review-modal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= url('leaves.review') ?>" data-ajax-form>
                <?= csrf_field() ?>
                <input type="hidden" name="code" />
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Duyệt đơn nghỉ</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>
                        Nhân viên:
                        <strong data-review-name></strong>
                    </p>
                    <div class="mb-3">
                        <label class="form-label">Quyết định</label>
                        <select class="form-select" name="decision">
                            <option value="approve">Duyệt</option>
                            <option value="reject">Từ chối</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Cách tính lương</label>
                        <select class="form-select" name="is_paid_leave">
                            <option value="0">Không tính vào công có lương</option>
                            <option value="1">Tính vào công có lương</option>
                        </select>
                        <small class="form-hint">Thai sản được thống kê riêng; khoản chi trả nhập ở bảng lương.</small>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">Xác nhận</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>
