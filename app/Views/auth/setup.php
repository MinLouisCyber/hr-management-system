<section class="auth-card">
    <div class="auth-card__brand">
        <span>▦</span>
        QLNV
    </div>
    <p class="auth-card__eyebrow">THIẾT LẬP LẦN ĐẦU</p>
    <h1>Tạo quản trị viên</h1>
    <p class="text-muted mb-4">Trang này chỉ xuất hiện khi CSDL chưa có tài khoản.</p>
    <form method="post" action="<?= url('setup.save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return_route" value="setup" />
        <div class="mb-3">
            <label class="form-label">Tên đăng nhập</label>
            <input class="form-control" name="username" minlength="3" required autocomplete="username" />
        </div>
        <div class="mb-3">
            <label class="form-label">Mật khẩu</label>
            <input
                class="form-control"
                name="password"
                type="password"
                minlength="8"
                required
                autocomplete="new-password"
            />
        </div>
        <div class="mb-4">
            <label class="form-label">Xác nhận mật khẩu</label>
            <input
                class="form-control"
                name="password_confirm"
                type="password"
                minlength="8"
                required
                autocomplete="new-password"
            />
        </div>
        <button class="btn btn-primary w-100" type="submit">Tạo tài khoản</button>
    </form>
</section>
