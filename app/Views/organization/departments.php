<?php
/** @var array $rows */
/** @var array $employees */
?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">TỔ CHỨC</p>
        <h1>Phòng ban</h1>
        <p>Cơ cấu và người phụ trách các phòng ban.</p>
    </div>
    <?php if (\App\Core\Auth::role() === 'admin'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#department-modal">+ Thêm phòng ban</button>
    <?php endif; ?>
</div>
<section class="surface-card">
    <div class="surface-card__header">
        <div>
            <h2 class="section-title">Danh sách phòng ban</h2>
            <p class="section-subtitle"><?= count($rows) ?> phòng ban</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Phòng ban</th>
                    <th>Mô tả</th>
                    <th>Trưởng phòng</th>
                    <th>Nhân viên</th>
                    <?php if (\App\Core\Auth::role() === 'admin'): ?>
                        <th class="text-end">Thao tác</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['department_name']) ?></strong></td>
                        <td><?= e($row['description'] ?: '—') ?></td>
                        <td>
                            <?php if ($row['manager_employee_id'] && \App\Core\Auth::canAccessEmployee((int)$row['manager_employee_id'])): ?>
                                <a class="employee-name-link" href="<?= url('employees.show', ['id' => $row['manager_employee_id']]) ?>"><?= e($row['manager_name']) ?></a>
                            <?php else: ?>
                                <?= e($row['manager_name'] ?: 'Chưa gán') ?>
                            <?php endif; ?>
                        </td>
                        <td><span class="code-chip"><?= (int)$row['employee_count'] ?></span></td>
                        <?php if (\App\Core\Auth::role() === 'admin'): ?>
                            <td class="text-end">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#department-modal"
                                    data-fill-modal="<?= e(json_encode($row, JSON_UNESCAPED_UNICODE)) ?>"
                                >
                                    Sửa
                                </button>
                                <form class="d-inline" method="post" action="<?=url('departments.delete') ?>" data-confirm="Xóa phòng ban này?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_route" value="departments" />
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
        <div class="empty-state">Chưa có phòng ban. Hãy thêm phòng ban trước khi thêm nhân viên.</div>
    <?php endif; ?>
</section>
<?php if (\App\Core\Auth::role() === 'admin'): ?>
    <div class="modal fade" id="department-modal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= url('departments.save') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_route" value="departments" />
                <input type="hidden" name="id" />
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Phòng ban</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tên phòng ban *</label>
                        <input class="form-control" name="department_name" required />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mô tả</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div>
                        <label class="form-label">Trưởng phòng</label>
                        <select class="form-select" name="manager_employee_id">
                            <option value="">Chưa phân công</option>
                            <?php foreach ($employees as $employee): ?>
                                <option
                                    value="<?= (int)$employee['id'] ?>"
                                    data-department-id="<?= (int)$employee['department_id'] ?>"
                                >
                                    <?= e($employee['employee_code'] . ' · ' . $employee['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-hint">Chỉ chọn nhân viên thuộc phòng ban này.</small>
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
