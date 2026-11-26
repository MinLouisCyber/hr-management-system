<?php
/** @var array $employee */

$canSeeSalary = \App\Core\Auth::role() === 'admin'
    || \App\Core\Auth::employeeId() === (int)$employee['id'];
?>
<?php if (\App\Core\Auth::role() !== 'employee'): ?>
<div class="employee-detail__toolbar">
    <a class="employee-detail__back" href="<?= url('employees') ?>">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Danh sách hồ sơ
    </a>
    <div class="employee-detail__actions">
        <?php if (\App\Core\Auth::role() === 'admin'): ?>
            <a class="btn btn-primary" href="<?= url('employees.form', ['id' => $employee['id']]) ?>">
                <i class="bi bi-pencil" aria-hidden="true"></i>
                Sửa
            </a>
            <div class="dropdown">
                <button
                    class="btn btn-outline-secondary"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-label="Thao tác khác"
                >
                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <form
                        method="post"
                        action="<?= url('employees.delete') ?>"
                        data-confirm="Chỉ xóa được nhân viên chưa có tài khoản, chấm công hoặc bảng lương. Tiếp tục?"
                    >
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_route" value="employees" />
                        <input type="hidden" name="id" value="<?= (int)$employee['id'] ?>" />
                        <button class="dropdown-item text-danger" type="submit">
                            <i class="bi bi-trash" aria-hidden="true"></i>
                            Xóa hồ sơ
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<header class="employee-detail__hero">
    <div class="employee-detail__identity">
        <div class="employee-detail__avatar">
            <?php if ($employee['avatar']): ?>
                <img src="<?= e($employee['avatar']) ?>" alt="Ảnh nhân viên" />
            <?php else: ?>
                <?= e(mb_substr($employee['full_name'], 0, 1)) ?>
            <?php endif; ?>
        </div>
        <div>
            <h1><?= e($employee['full_name']) ?></h1>
            <p>
                <?= e($employee['employee_code']) ?>
                <span class="status-pill status-pill--<?= $employee['status'] === 'working' ? 'success' : 'muted' ?>"><?= $employee['status'] === 'working' ? 'Đang làm việc' : 'Đã nghỉ việc' ?></span>
            </p>
        </div>
    </div>
    <div class="employee-detail__summary">
        <div>
            <small>Đơn vị công tác</small>
            <strong><?= e($employee['department_name']) ?></strong>
        </div>
        <div>
            <small>Vị trí công việc</small>
            <strong><?= e($employee['position_name']) ?></strong>
        </div>
        <div>
            <small>Ngày vào làm</small>
            <strong><?= date_vi($employee['hire_date']) ?></strong>
        </div>
        <div>
            <small>Điện thoại</small>
            <strong><?= e($employee['phone'] ?: '—') ?></strong>
        </div>
        <div>
            <small>Email</small>
            <strong><?= e($employee['email']) ?></strong>
        </div>
    </div>
</header>
<div class="employee-detail__body">
    <nav class="employee-detail__nav" aria-label="Các mục hồ sơ">
        <a class="employee-detail__nav-link employee-detail__nav-link--active" href="#employee-basic">
            <i class="bi bi-person" aria-hidden="true"></i>
            Thông tin cơ bản
        </a>
        <a class="employee-detail__nav-link" href="#employee-work">
            <i class="bi bi-briefcase" aria-hidden="true"></i>
            Thông tin công việc
        </a>
        <a class="employee-detail__nav-link" href="#employee-contact">
            <i class="bi bi-telephone" aria-hidden="true"></i>
            Thông tin liên hệ
        </a>
        <a class="employee-detail__nav-link" href="#employee-account">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>
            Tài khoản
        </a>
    </nav>
    <div class="employee-detail__sections">
        <section class="employee-detail__section" id="employee-basic">
            <h2>Thông tin cơ bản</h2>
            <h3>Thông tin chung</h3>
            <dl class="employee-detail__fields">
                <div>
                    <dt>Mã nhân viên</dt>
                    <dd><?= e($employee['employee_code']) ?></dd>
                </div>
                <div>
                    <dt>Họ và tên</dt>
                    <dd><?= e($employee['full_name']) ?></dd>
                </div>
                <div>
                    <dt>Giới tính</dt>
                    <dd><?= e(['male' => 'Nam','female' => 'Nữ','other' => 'Khác'][$employee['gender']] ?? '—') ?></dd>
                </div>
                <div>
                    <dt>Ngày sinh</dt>
                    <dd><?= date_vi($employee['birthday']) ?></dd>
                </div>
                <div>
                    <dt>CCCD</dt>
                    <dd><?= e($employee['identity_number'] ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Trạng thái</dt>
                    <dd><?= $employee['status'] === 'working' ? 'Đang làm việc' : 'Đã nghỉ việc' ?></dd>
                </div>
            </dl>
        </section>
        <section class="employee-detail__section" id="employee-work">
            <h2>Thông tin công việc</h2>
            <h3>Quá trình công tác hiện tại</h3>
            <dl class="employee-detail__fields">
                <div>
                    <dt>Phòng ban</dt>
                    <dd><?= e($employee['department_name']) ?></dd>
                </div>
                <div>
                    <dt>Chức vụ</dt>
                    <dd><?= e($employee['position_name']) ?></dd>
                </div>
                <div>
                    <dt>Loại lao động</dt>
                    <dd><?= $employee['employment_type'] === 'part_time' ? 'Bán thời gian' : 'Toàn thời gian' ?></dd>
                </div>
                <div>
                    <dt>Ngày vào làm</dt>
                    <dd><?= date_vi($employee['hire_date']) ?></dd>
                </div>
                <div>
                    <dt>Hết hạn hợp đồng</dt>
                    <dd><?= date_vi($employee['contract_end_date']) ?></dd>
                </div>
                <div>
                    <dt>Ngày nghỉ việc</dt>
                    <dd><?= date_vi($employee['resignation_date']) ?></dd>
                </div>
                <div>
                    <dt>Ca làm</dt>
                    <dd><?= e($employee['shift_start'] ? substr($employee['shift_start'], 0, 5) : '—') ?> – <?= e($employee['shift_end'] ? substr($employee['shift_end'], 0, 5) : '—') ?></dd>
                </div>
                <div>
                    <dt>Phép năm</dt>
                    <dd><?= e($employee['annual_leave_quota']) ?> ngày</dd>
                </div>
                <?php if ($canSeeSalary): ?>
                    <div>
                        <dt>Lương cơ bản</dt>
                        <dd><?= money($employee['salary']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>
        <section class="employee-detail__section" id="employee-contact">
            <h2>Thông tin liên hệ</h2>
            <dl class="employee-detail__fields">
                <div>
                    <dt>Điện thoại</dt>
                    <dd><?= e($employee['phone'] ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd><?= e($employee['email']) ?></dd>
                </div>
                <div>
                    <dt>Địa chỉ</dt>
                    <dd><?= e($employee['address'] ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Liên hệ khẩn cấp</dt>
                    <dd><?= e($employee['emergency_contact'] ?: '—') ?></dd>
                </div>
            </dl>
        </section>
        <section class="employee-detail__section" id="employee-account">
            <h2>Tài khoản</h2>
            <dl class="employee-detail__fields">
                <div>
                    <dt>Tên đăng nhập</dt>
                    <dd><?= e($employee['username'] ?: 'Chưa có tài khoản') ?></dd>
                </div>
            </dl>
        </section>
    </div>
</div>
