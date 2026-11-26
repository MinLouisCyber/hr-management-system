<?php
/** @var array $result */
/** @var array $filters */
/** @var int $page */
/** @var int $perPage */
/** @var array $departments */
/** @var array $positions */

$status = $filters['status'];
$statusLabel = ['working' => 'Đang làm việc', 'resigned' => 'Đã nghỉ việc'][$status] ?? 'Tất cả nhân viên';
$statusParams = $filters;
unset($statusParams['status'], $statusParams['page']);
?>
<div class="employee-list__heading">
    <div class="dropdown employee-list__status">
        <button class="employee-list__status-button" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <h1><?= e($statusLabel) ?></h1>
            <i class="bi bi-chevron-down" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu employee-list__status-menu">
            <?php foreach (['working' => 'Đang làm việc','resigned' => 'Đã nghỉ việc','' => 'Tất cả nhân viên'] as $value => $label): ?>
                <li><a class="dropdown-item<?= $status === $value ? ' active' : '' ?>" href="<?= url('employees', array_merge($statusParams, ['status' => $value])) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="employee-list__actions">
        <a class="employee-list__overview" href="<?= url('dashboard') ?>">
            <i class="bi bi-eye" aria-hidden="true"></i>
            Xem tổng quan
        </a>
        <?php if (\App\Core\Auth::role() === 'admin'): ?>
            <a class="btn btn-primary employee-list__add" href="<?= url('employees.form') ?>">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                Thêm nhân viên
            </a>
        <?php endif; ?>
        <?php if (\App\Core\Auth::role() !== 'employee'): ?>
            <div class="dropdown">
                <button
                    class="btn btn-light employee-list__more"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-label="Thao tác khác"
                    aria-expanded="false"
                >
                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="<?= url('report.employees') ?>">
                            <i class="bi bi-download" aria-hidden="true"></i>
                            Xuất danh sách CSV
                        </a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>
<section class="surface-card employee-list__card">
    <form class="filter-bar employee-list__filters" method="get" action="<?= url('employees') ?>" data-employee-filter>
        <input type="hidden" name="route" value="employees" />
        <input type="hidden" name="status" value="<?= e($status) ?>" />
        <input type="hidden" name="per_page" value="<?= (int)$perPage ?>" data-employee-page-size-field />
        <div class="filter-bar__search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input name="q" value="<?= e($filters['q']) ?>" placeholder="Tìm kiếm hồ sơ" aria-label="Tìm kiếm hồ sơ" />
        </div>
        <div class="employee-list__filter-spacer"></div>
        <select class="form-select" name="department_id" aria-label="Phòng ban">
            <option value="">Tất cả đơn vị</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= (int)$department['id'] ?>" <?= (string)$filters['department_id'] === (string)$department['id'] ? 'selected' : '' ?>><?= e($department['department_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-select" name="position_id" aria-label="Chức vụ">
            <option value="">Tất cả vị trí</option>
            <?php foreach ($positions as $position): ?>
                <option value="<?= (int)$position['id'] ?>" <?= (string)$filters['position_id'] === (string)$position['id'] ? 'selected' : '' ?>><?= e($position['position_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button
            class="btn btn-outline-secondary employee-list__filter-button"
            type="submit"
            title="Áp dụng bộ lọc"
            aria-label="Áp dụng bộ lọc"
        >
            <i class="bi bi-funnel" aria-hidden="true"></i>
        </button>
    </form>
    <div class="employee-list__selection" data-employee-selection hidden>
        <span>
            Đã chọn
            <strong data-employee-selected-count>0</strong>
            nhân viên trên trang
        </span>
        <div class="employee-list__selection-actions">
            <a class="btn btn-sm btn-outline-primary" data-employee-open-selected href="#" hidden>
                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                Xem hồ sơ
            </a>
            <?php if (\App\Core\Auth::role() !== 'employee'): ?>
                <a class="btn btn-sm btn-primary" data-employee-export-selected href="#">
                    <i class="bi bi-download" aria-hidden="true"></i>
                    Xuất CSV mục đã chọn
                </a>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-employee-clear-selection>
                Bỏ chọn
            </button>
        </div>
    </div>
    <div class="table-responsive employee-list__table-wrap">
        <table class="table data-table employee-list__table align-middle mb-0">
            <thead>
                <tr>
                    <th class="employee-list__check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            data-employee-select-all
                            aria-label="Chọn tất cả nhân viên trên trang"
                        />
                    </th>
                    <th>Mã nhân viên</th>
                    <th>Họ và tên</th>
                    <th>Giới tính</th>
                    <th>Ngày sinh</th>
                    <th>ĐT di động</th>
                    <th>Email</th>
                    <th>Đơn vị công tác</th>
                    <th>Chức vụ</th>
                </tr>
            </thead>
            <tbody id="employee-table-body">
                <?php foreach ($result['rows'] as $row): ?>
                    <tr
                        class="employee-list__row"
                        data-employee-href="<?= url('employees.show', ['id' => $row['id']]) ?>"
                        tabindex="0"
                        aria-label="Xem hồ sơ <?= e($row['full_name']) ?>"
                    >
                        <td class="employee-list__check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                data-employee-select
                                value="<?= (int)$row['id'] ?>"
                                aria-label="Chọn <?= e($row['full_name']) ?>"
                            />
                        </td>
                        <td><a class="employee-list__code" href="<?= url('employees.show', ['id' => $row['id']]) ?>"><?= e($row['employee_code']) ?></a></td>
                        <td>
                            <a class="person-cell employee-list__person" href="<?= url('employees.show', ['id' => $row['id']]) ?>">
                                <span
                                    class="person-cell__avatar employee-list__avatar employee-list__avatar--tone<?= (int)$row['id'] % 6 ?>"
                                >
                                    <?php if ($row['avatar']): ?>
                                        <img src="<?= e($row['avatar']) ?>" alt="" />
                                    <?php else: ?>
                                        <?= e(mb_substr($row['full_name'], 0, 1)) ?>
                                    <?php endif; ?>
                                </span>
                                <strong><?= e($row['full_name']) ?></strong>
                            </a>
                        </td>
                        <td><?= e(['male' => 'Nam','female' => 'Nữ','other' => 'Khác'][$row['gender']] ?? '—') ?></td>
                        <td><?= date_vi($row['birthday']) ?></td>
                        <td><?= e($row['phone'] ?: '—') ?></td>
                        <td>
                            <?php if ($row['email']): ?>
                                <a class="employee-list__email" href="mailto:<?= e($row['email']) ?>" title="<?= e($row['email']) ?>">
                                    <?= e($row['email']) ?>
                                </a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['department_name']) ?></td>
                        <td><?= e($row['position_name']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="empty-state" id="employee-empty" <?= $result['rows'] ? 'hidden' : '' ?>>Chưa có nhân viên phù hợp.</div>
    <div class="pagination-wrap employee-list__pagination">
        <div class="table-pagination__summary">
            <span>
                Tổng số:
                <strong id="employee-total"><?= (int)$result['total'] ?></strong>
            </span>
            <label class="table-pagination__size">
                Hiển thị
                <select data-employee-page-size aria-label="Số dòng mỗi trang">
                    <?php foreach ([10,20,50,100] as $size): ?>
                        <option value="<?= $size ?>" <?= $perPage === $size ? 'selected' : '' ?>><?= $size ?> dòng</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="table-pagination__navigation">
            <span data-employee-page-status>Trang <?= $page ?> / <?= $result['pages'] ?></span>
            <div class="table-pagination__buttons">
                <a
                    class="table-pagination__button <?= $page <= 1 ? 'table-pagination__button--disabled' : '' ?>"
                    data-employee-prev
                    href="<?= url('employees', array_merge($filters, ['page' => max(1, $page - 1)])) ?>"
                    aria-label="Trang trước"
                    <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>
                >
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </a>
                <a
                    class="table-pagination__button <?= $page >= $result['pages'] ? 'table-pagination__button--disabled' : '' ?>"
                    data-employee-next
                    href="<?= url('employees', array_merge($filters, ['page' => min($result['pages'], $page + 1)])) ?>"
                    aria-label="Trang sau"
                    <?= $page >= $result['pages'] ? 'aria-disabled="true" tabindex="-1"' : '' ?>
                >
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</section>
