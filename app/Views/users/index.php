<?php
/** @var array $rows */
/** @var array $employees */
?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">HỆ THỐNG</p>
        <h1>Tài khoản</h1>
        <p>Quản lý đăng nhập và phân quyền.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#user-modal">+ Tạo tài khoản</button>
</div>
<section class="surface-card">
    <div class="surface-card__header">
        <div>
            <h2 class="section-title">Danh sách tài khoản</h2>
            <p class="section-subtitle"><?= count($rows) ?> tài khoản</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Tên đăng nhập</th>
                    <th>Nhân viên</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Đăng nhập gần nhất</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['username']) ?></strong></td>
                        <td>
                            <?php if ($row['employee_id']): ?>
                                <a class="employee-name-link" href="<?= url('employees.show', ['id' => $row['employee_id']]) ?>"><?= e($row['full_name']) ?></a>
                            <?php else: ?>
                                Quản trị độc lập
                            <?php endif; ?>
                        </td>
                        <td><?= e(['admin' => 'Quản trị', 'manager' => 'Trưởng phòng', 'employee' => 'Nhân viên'][$row['role']] ?? $row['role']) ?></td>
                        <td><span class="status-pill status-pill--<?= $row['status'] === 'active' ? 'success' : 'muted' ?>"><?= $row['status'] === 'active' ? 'Hoạt động' : 'Đã khóa' ?></span></td>
                        <td><?= datetime_vi($row['last_login_at']) ?></td>
                        <td class="text-end">
                            <?php if ((int)$row['id'] !== \App\Core\Auth::id()): ?>
                                <form method="post" action="<?= url('users.toggle') ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_route" value="users" />
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>" />
                                    <button class="btn btn-sm btn-outline-secondary"><?= $row['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<div class="modal fade" id="user-modal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= url('users.save') ?>" data-user-form>
            <?= csrf_field() ?>
            <input type="hidden" name="return_route" value="users" />
            <div class="modal-header">
                <h2 class="modal-title fs-5">Tạo tài khoản</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Tên đăng nhập *</label>
                    <input class="form-control" name="username" required minlength="3" data-username-check />
                    <small class="form-hint" data-username-message></small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu tạm *</label>
                    <input class="form-control" name="password" type="password" required minlength="8" />
                </div>
                <div class="mb-3">
                    <label class="form-label">Vai trò *</label>
                    <select class="form-select" name="role">
                        <option value="employee">Nhân viên</option>
                        <option value="manager">Trưởng phòng</option>
                        <option value="admin">Quản trị</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Liên kết nhân viên</label>
                    <select class="form-select" name="employee_id">
                        <option value="">Không liên kết (chỉ dùng cho admin)</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int)$employee['id'] ?>"><?= e($employee['employee_code'] . ' · ' . $employee['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button class="btn btn-primary">Tạo tài khoản</button>
            </div>
        </form>
    </div>
</div>
