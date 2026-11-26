<?php
/** @var array|null $employee */
/** @var array $departments */
/** @var array $positions */

$isEdit = (bool)$employee;
?>
<div class="page-heading page-heading--employee-form">
    <div><h1><?= $isEdit ? 'Chỉnh sửa' : 'Thêm' ?> nhân viên</h1></div>
    <a class="btn btn-outline-secondary" href="<?= url('employees') ?>">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Danh sách
    </a>
</div>
<form
    method="post"
    action="<?= url('employees.save') ?>"
    enctype="multipart/form-data"
    class="employee-form"
    data-employee-form
>
    <?= csrf_field() ?>
    <input type="hidden" name="return_route" value="employees.form" />
    <input type="hidden" name="id" value="<?= (int)($employee['id'] ?? 0) ?>" />
    <div class="surface-card p-4 mb-3">
        <h2 class="section-title mb-4">Thông tin cá nhân</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Mã nhân viên *</label>
                <input
                    class="form-control"
                    name="employee_code"
                    required
                    value="<?= e($employee['employee_code'] ?? '') ?>"
                    data-unique-field="employee_code"
                />
                <small class="form-hint" data-unique-message="employee_code"></small>
            </div>
            <div class="col-md-8">
                <label class="form-label">Họ và tên *</label>
                <input class="form-control" name="full_name" required value="<?= e($employee['full_name'] ?? '') ?>" />
            </div>
            <div class="col-md-4">
                <label class="form-label">Giới tính</label>
                <select class="form-select" name="gender">
                    <option value="">Chọn</option>
                    <?php foreach (['male' => 'Nam','female' => 'Nữ','other' => 'Khác'] as $value => $label): ?>
                        <option
                            value="<?= $value ?>"
                            <?= ($employee['gender'] ?? '') === $value ? 'selected' : '' ?>
                        ><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Ngày sinh</label>
                <input class="form-control" name="birthday" type="date" value="<?= e($employee['birthday'] ?? '') ?>" />
            </div>
            <div class="col-md-4">
                <label class="form-label">CCCD</label>
                <input
                    class="form-control"
                    name="identity_number"
                    value="<?= e($employee['identity_number'] ?? '') ?>"
                    data-unique-field="identity_number"
                />
                <small class="form-hint" data-unique-message="identity_number"></small>
            </div>
            <div class="col-md-4">
                <label class="form-label">Điện thoại</label>
                <input class="form-control" name="phone" value="<?= e($employee['phone'] ?? '') ?>" />
            </div>
            <div class="col-md-4">
                <label class="form-label">Email *</label>
                <input
                    class="form-control"
                    name="email"
                    type="email"
                    required
                    value="<?= e($employee['email'] ?? '') ?>"
                    data-unique-field="email"
                />
                <small class="form-hint" data-unique-message="email"></small>
            </div>
            <div class="col-md-4">
                <label class="form-label">Liên hệ khẩn cấp</label>
                <input
                    class="form-control"
                    name="emergency_contact"
                    value="<?= e($employee['emergency_contact'] ?? '') ?>"
                />
            </div>
            <div class="col-md-8">
                <label class="form-label">Địa chỉ</label>
                <input class="form-control" name="address" value="<?= e($employee['address'] ?? '') ?>" />
            </div>
            <div class="col-md-4">
                <label class="form-label">Ảnh đại diện</label>
                <input class="form-control" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" />
                <small class="form-hint">JPG, PNG hoặc WebP · tối đa 2 MB</small>
            </div>
        </div>
    </div>
    <div class="surface-card p-4 mb-3">
        <h2 class="section-title mb-4">Công việc</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Phòng ban *</label>
                <select class="form-select" name="department_id" required>
                    <option value="">Chọn phòng ban</option>
                    <?php foreach ($departments as $d): ?>
                        <option
                            value="<?= (int)$d['id'] ?>"
                            <?= (string)($employee['department_id'] ?? '') === (string)$d['id'] ? 'selected' : '' ?>
                        ><?= e($d['department_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Chức vụ *</label>
                <select class="form-select" name="position_id" required>
                    <option value="">Chọn chức vụ</option>
                    <?php foreach ($positions as $p): ?>
                        <option
                            value="<?= (int)$p['id'] ?>"
                            <?= (string)($employee['position_id'] ?? '') === (string)$p['id'] ? 'selected' : '' ?>
                        ><?= e($p['position_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Loại lao động</label>
                <select class="form-select" name="employment_type">
                    <option
                        value="full_time"
                        <?= ($employee['employment_type'] ?? 'full_time') === 'full_time' ? 'selected' : '' ?>
                    >Toàn thời gian</option>
                    <option
                        value="part_time"
                        <?= ($employee['employment_type'] ?? '') === 'part_time' ? 'selected' : '' ?>
                    >Bán thời gian</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Ngày vào làm *</label>
                <input
                    class="form-control"
                    type="date"
                    name="hire_date"
                    required
                    value="<?= e($employee['hire_date'] ?? date('Y-m-d')) ?>"
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">Hết hạn hợp đồng</label>
                <input
                    class="form-control"
                    type="date"
                    name="contract_end_date"
                    value="<?= e($employee['contract_end_date'] ?? '') ?>"
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">Trạng thái</label>
                <select class="form-select" name="status">
                    <option
                        value="working"
                        <?= ($employee['status'] ?? 'working') === 'working' ? 'selected' : '' ?>
                    >Đang làm</option>
                    <option
                        value="resigned"
                        <?= ($employee['status'] ?? '') === 'resigned' ? 'selected' : '' ?>
                    >Đã nghỉ</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Ngày nghỉ việc</label>
                <input
                    class="form-control"
                    type="date"
                    name="resignation_date"
                    value="<?= e($employee['resignation_date'] ?? '') ?>"
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">Giờ vào ca</label>
                <input
                    class="form-control"
                    type="time"
                    name="shift_start"
                    value="<?= e(isset($employee['shift_start']) ? substr($employee['shift_start'], 0, 5) : '08:00') ?>"
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">Giờ kết thúc ca</label>
                <input
                    class="form-control"
                    type="time"
                    name="shift_end"
                    value="<?= e(isset($employee['shift_end']) ? substr($employee['shift_end'], 0, 5) : '17:00') ?>"
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">Lương cơ bản/tháng</label>
                <input
                    class="form-control"
                    type="number"
                    name="salary"
                    min="0"
                    step="1000"
                    value="<?= e($employee['salary'] ?? '0') ?>"
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">Phép năm (ngày)</label>
                <input
                    class="form-control"
                    type="number"
                    name="annual_leave_quota"
                    min="0"
                    step="0.5"
                    value="<?= e($employee['annual_leave_quota'] ?? '12') ?>"
                />
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 justify-content-end">
        <a class="btn btn-outline-secondary" href="<?= url('employees') ?>">Hủy</a>
        <button class="btn btn-primary" type="submit">Lưu nhân viên</button>
    </div>
</form>
