<section class="auth-card">
    <div class="auth-card__brand">
        <span>▦</span>
        QLNV
    </div>
    <p class="auth-card__eyebrow">HỆ THỐNG QUẢN LÝ NHÂN SỰ</p>
    <h1>Chào mừng trở lại</h1>
    <p class="text-muted mb-4">Đăng nhập để quản lý công việc của bạn.</p>
    <form method="post" action="<?= url('login.submit') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return_route" value="login" />
        <div class="mb-3">
            <label class="form-label" for="username">Tên đăng nhập</label>
            <input
                class="form-control form-control-lg"
                id="username"
                name="username"
                required
                autofocus
                autocomplete="username"
            />
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">Mật khẩu</label>
            <input
                class="form-control form-control-lg"
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
            />
        </div>
        <button class="btn btn-primary btn-lg w-100" type="submit">Đăng nhập</button>
    </form>
</section>
