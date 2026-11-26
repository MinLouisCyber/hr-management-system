<?php /** @var array|null $employee */ ?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">CÁ NHÂN</p>
        <h1>Tài khoản của tôi</h1>
        <p>Thông tin đăng nhập và hồ sơ nhân viên.</p>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="surface-card p-4">
            <h2 class="section-title">Thông tin tài khoản</h2>
            <dl class="row mb-0">
                <dt class="col-5">Tên đăng nhập</dt>
                <dd class="col-7"><?= e(\App\Core\Auth::user()['username']) ?></dd>
                <dt class="col-5">Vai trò</dt>
                <dd class="col-7"><?= e(\App\Core\Auth::role()) ?></dd>
                <dt class="col-5">Nhân viên</dt>
                <dd class="col-7">
                    <?php if ($employee): ?>
                        <a class="employee-name-link" href="<?= url('employees.show', ['id' => $employee['id']]) ?>"><?= e($employee['full_name']) ?></a>
                    <?php else: ?>
                        Chưa liên kết
                    <?php endif; ?>
                </dd>
            </dl>
            <?php if ($employee): ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= url('employees.show', ['id' => $employee['id']]) ?>">Xem hồ sơ</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="surface-card p-4">
            <h2 class="section-title">Đổi mật khẩu</h2>
            <form method="post" action="<?= url('profile.password') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_route" value="profile" />
                <div class="mb-3">
                    <label class="form-label">Mật khẩu hiện tại</label>
                    <input type="password" name="current_password" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" required />
                </div>
                <div class="mb-3">
                    <label class="form-label">Xác nhận mật khẩu mới</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="8" required />
                </div>
                <button class="btn btn-primary">Đổi mật khẩu</button>
            </form>
        </div>
    </div>
</div>
