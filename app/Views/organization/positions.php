<?php /** @var array $rows */ ?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">TỔ CHỨC</p>
        <h1>Chức vụ</h1>
        <p>Danh mục chức vụ và mức lương tham chiếu.</p>
    </div>
    <?php if (\App\Core\Auth::role() === 'admin'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#position-modal">+ Thêm chức vụ</button>
    <?php endif; ?>
</div>
<section class="surface-card">
    <div class="surface-card__header">
        <div>
            <h2 class="section-title">Danh sách chức vụ</h2>
            <p class="section-subtitle"><?= count($rows) ?> chức vụ</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Chức vụ</th>
                    <th>Mô tả</th>
                    <?php if (\App\Core\Auth::role() === 'admin'): ?>
                        <th>Lương tham chiếu</th>
                    <?php endif; ?>
                    <th>Nhân viên</th>
                    <?php if (\App\Core\Auth::role() === 'admin'): ?>
                        <th class="text-end">Thao tác</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['position_name']) ?></strong></td>
                        <td><?= e($row['description'] ?: '—') ?></td>
                        <?php if (\App\Core\Auth::role() === 'admin'): ?>
                            <td><?= money($row['base_salary']) ?></td>
                        <?php endif; ?>
                        <td><span class="code-chip"><?= (int)$row['employee_count'] ?></span></td>
                        <?php if (\App\Core\Auth::role() === 'admin'): ?>
                            <td class="text-end">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#position-modal"
                                    data-fill-modal="<?= e(json_encode($row, JSON_UNESCAPED_UNICODE)) ?>"
                                >
                                    Sửa
                                </button>
                                <form class="d-inline" method="post" action="<?= url('positions.delete') ?>" data-confirm="Xóa chức vụ này?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_route" value="positions" />
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>" />
                                    <button class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$rows): ?>
        <div class="empty-state">Chưa có chức vụ. Hãy thêm chức vụ trước khi thêm nhân viên.</div>
    <?php endif; ?>
</section>
<?php if (\App\Core\Auth::role() === 'admin'): ?>
    <div class="modal fade" id="position-modal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= url('positions.save') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_route" value="positions" />
                <input type="hidden" name="id" />
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Chức vụ</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tên chức vụ *</label>
                        <input class="form-control" name="position_name" required />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mô tả</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div>
                        <label class="form-label">Lương tham chiếu</label>
                        <input class="form-control" name="base_salary" type="number" min="0" step="1000" value="0" />
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button class="btn btn-primary">Lưu</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
