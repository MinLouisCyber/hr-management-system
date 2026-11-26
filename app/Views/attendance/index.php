<?php
/** @var array $rows */
/** @var int $year */
/** @var int $month */
/** @var int $departmentId */
/** @var array $departments */
/** @var array $employees */
/** @var array|null $today */
/** @var array $calendar */

$role = \App\Core\Auth::role();
?>
<div class="page-heading">
    <div>
        <p class="page-heading__eyebrow">THỜI GIAN LÀM VIỆC</p>
        <h1>Chấm công</h1>
        <p>Kiểm tra giờ vào, giờ ra và các trường hợp cần xử lý.</p>
    </div>
    <div class="page-heading__actions">
        <?php if ($role !== 'employee'): ?>
            <a class="btn btn-outline-secondary" href="<?= url('report.attendance', ['year' => $year,'month' => $month,'department_id' => $departmentId]) ?>">↓ Xuất CSV</a>
            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bulk-modal">
                Chấm công hàng loạt
            </button>
        <?php endif; ?>
    </div>
</div>
<?php if (\App\Core\Auth::employeeId()): ?>
    <?php
    $todayStatus = 'Bắt đầu ngày làm việc';
    if ($today) {
        $todayStatus = $today['record_type'] === 'leave'
            ? 'Đã đăng ký nghỉ'
            : ($today['check_out'] ? 'Đã hoàn thành chấm công' : 'Đã check-in');
    }
    $checkInTime = $today && $today['check_in']
        ? e(date('H:i', strtotime($today['check_in'])))
        : '--:--';
    $checkOutTime = $today && $today['check_out']
        ? e(date('H:i', strtotime($today['check_out'])))
        : '--:--';
    ?>
    <section class="surface-card checkin-panel mb-3">
        <div>
            <p class="checkin-panel__eyebrow">HÔM NAY · <?= e(date('d/m/Y')) ?></p>
            <h2><?= $todayStatus ?></h2>
            <p>Giờ vào: <?= $checkInTime ?> · Giờ ra: <?= $checkOutTime ?></p>
        </div>
        <?php if (!$today || ($today['record_type'] === 'leave' && $today['status'] ===       'leave_rejected')): ?>
            <form data-ajax-form method="post" action="<?= url('attendance.checkin') ?>">
                <?= csrf_field() ?>
                <button class="btn btn-primary btn-lg">◷ Check-in</button>
            </form>
        <?php elseif ($today['record_type'] === 'work' && !$today['check_out']): ?>
            <form data-ajax-form method="post" action="<?= url('attendance.checkout') ?>">
                <?= csrf_field() ?>
                <button class="btn btn-primary btn-lg">Check-out</button>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if (\App\Core\Auth::employeeId()): ?>
    <?php $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $days = (int)$first->format('t');
        $offset = (int)$first->format('N') - 1; ?>
    <section class="surface-card calendar-card mb-3">
        <div class="surface-card__header">
            <div>
                <h2 class="section-title">Lịch công của tôi</h2>
                <p class="section-subtitle">Tháng <?= $month ?>/<?= $year ?></p>
            </div>
            <div class="calendar-card__legend">
                <span>
                    <i class="calendar-card__dot calendar-card__dot--work"></i>
                    Đi làm
                </span>
                <span>
                    <i class="calendar-card__dot calendar-card__dot--late"></i>
                    Đi muộn
                </span>
                <span>
                    <i class="calendar-card__dot calendar-card__dot--leave"></i>
                    Nghỉ
                </span>
            </div>
        </div>
        <div class="calendar-grid">
            <?php foreach (['T2','T3','T4','T5','T6','T7','CN'] as $label): ?>
                <div class="calendar-grid__weekday"><?= $label ?></div>
            <?php endforeach; ?>
            <?php for ($i = 0;$i < $offset;$i++): ?>
                <div class="calendar-grid__empty"></div>
            <?php endfor; ?>
            <?php for ($day = 1;$day <= $days;$day++): ?>
                <?php
                $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $record = $calendar[$date] ?? null;
                $state = 'none';
                $dayTitle = 'Chưa có dữ liệu';
                $dayLabel = '';
                if ($record) {
                    if ($record['record_type'] === 'work') {
                        $state = $record['status'] === 'late' ? 'late' : 'work';
                        $dayTitle = 'Đi làm · ' . ($record['check_in']
                            ? date('H:i', strtotime($record['check_in']))
                            : '');
                        $dayLabel = $record['status'] === 'late' ? 'Muộn' : 'Đi làm';
                    } else {
                        $state = $record['status'] === 'leave_rejected' ? 'rejected' : 'leave';
                        $dayTitle = 'Đơn nghỉ · ' . $record['status'];
                        $dayLabel = [
                            'leave_pending' => 'Chờ duyệt',
                            'leave_rejected' => 'Từ chối',
                        ][$record['status']] ?? 'Nghỉ';
                    }
                }
                $todayClass = $date === date('Y-m-d') ? ' calendar-grid__day--today' : '';
                ?>
                <div class="calendar-grid__day calendar-grid__day--<?= $state ?><?= $todayClass ?>" title="<?= e($dayTitle) ?>">
                    <strong><?= $day ?></strong>
                    <small><?= $dayLabel ?></small>
                </div>
            <?php endfor; ?>
        </div>
    </section>
<?php endif; ?>
<section class="surface-card">
    <div class="surface-card__header">
        <div>
            <h2 class="section-title">Bảng công tháng <?= $month ?>/<?= $year ?></h2>
            <p class="section-subtitle"><?= count($rows) ?> lượt chấm công</p>
        </div>
    </div>
    <form class="filter-bar" method="get" action="<?= url('attendance') ?>">
        <input type="hidden" name="route" value="attendance" />
        <select class="form-select" name="month" aria-label="Tháng">
            <?php for ($i = 1;$i <= 12;$i++): ?>
                <option value="<?= $i ?>" <?= $month === $i ? 'selected' : '' ?>>Tháng <?= $i ?></option>
            <?php endfor; ?>
        </select>
        <input
            class="form-control"
            type="number"
            name="year"
            value="<?= $year ?>"
            min="2000"
            max="2200"
            aria-label="Năm"
        />
        <?php if ($role === 'admin'): ?>
            <select class="form-select" name="department_id">
                <option value="">Tất cả phòng ban</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $departmentId === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['department_name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button class="btn btn-outline-primary">Xem</button>
    </form>
    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Ngày</th>
                    <th>Nhân viên</th>
                    <th>Phòng ban</th>
                    <th>Giờ vào</th>
                    <th>Giờ ra</th>
                    <th>Đi muộn</th>
                    <th>Tăng ca</th>
                    <th>Trạng thái</th>
                    <?php if ($role === 'admin'): ?>
                        <th class="text-end">Sửa</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $statusTone = $row['status'] === 'late'
                        ? 'warning'
                        : ($row['record_type'] === 'leave' ? 'info' : 'success');
                    $statusLabels = [
                        'present' => 'Có mặt',
                        'late' => 'Đi muộn',
                        'leave_pending' => 'Nghỉ chờ duyệt',
                        'leave_approved' => 'Nghỉ đã duyệt',
                        'leave_rejected' => 'Nghỉ bị từ chối',
                    ];
                    $modalData = [
                        'id' => $row['id'],
                        'check_in' => $row['check_in']
                            ? str_replace(' ', 'T', substr($row['check_in'], 0, 16))
                            : '',
                        'check_out' => $row['check_out']
                            ? str_replace(' ', 'T', substr($row['check_out'], 0, 16))
                            : '',
                        'note' => $row['note'],
                    ];
                    ?>
                    <tr>
                        <td><?= date_vi($row['work_date']) ?></td>
                        <td>
                            <a class="employee-name-link" href="<?= url('employees.show', ['id' => $row['employee_id']]) ?>"><?= e($row['full_name']) ?></a>
                            <br />
                            <small class="text-muted"><?= e($row['employee_code']) ?></small>
                        </td>
                        <td><?= e($row['department_name']) ?></td>
                        <td><?= $row['check_in'] ? e(date('H:i', strtotime($row['check_in']))) : '—' ?></td>
                        <td><?= $row['check_out'] ? e(date('H:i', strtotime($row['check_out']))) : '—' ?></td>
                        <td><?= (int)$row['late_minutes'] ?> phút</td>
                        <td><?= (int)$row['overtime_minutes'] ?> phút</td>
                        <td>
                            <span class="status-pill status-pill--<?= $statusTone ?>">
                                <?= e($statusLabels[$row['status']] ?? $row['status']) ?>
                            </span>
                        </td>
                        <?php if ($role === 'admin'): ?>
                            <td class="text-end">
                                <?php if ($row['record_type'] === 'work'): ?>
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#correct-modal"
                                        data-fill-modal="<?= e(json_encode($modalData, JSON_UNESCAPED_UNICODE)) ?>"
                                    >
                                        Sửa
                                    </button>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$rows): ?>
        <div class="empty-state">Chưa có dữ liệu chấm công trong kỳ này.</div>
    <?php endif; ?>
</section>
<?php if ($role !== 'employee'): ?>
    <div class="modal fade" id="bulk-modal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form class="modal-content" method="post" action="<?= url('attendance.bulk') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_route" value="attendance" />
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Chấm công hàng loạt</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Ngày</label>
                            <input
                                class="form-control"
                                type="date"
                                name="work_date"
                                value="<?= e(date('Y-m-d')) ?>"
                                max="<?= e(date('Y-m-d')) ?>"
                                required
                            />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Giờ vào</label>
                            <input class="form-control" type="time" name="check_in_time" value="08:00" required />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Giờ ra</label>
                            <input class="form-control" type="time" name="check_out_time" value="17:00" required />
                        </div>
                    </div>
                    <label class="form-label">Chọn nhân viên</label>
                    <div class="bulk-list">
                        <?php foreach ($employees as $employee): ?>
                            <label>
                                <input type="checkbox" name="employee_ids[]" value="<?= (int)$employee['id'] ?>" />
                                <?= e($employee['employee_code'].' · '.$employee['full_name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <small class="form-hint">Ngày đã có dữ liệu chấm công sẽ được bỏ qua.</small>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">Lưu chấm công</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?php if ($role === 'admin'): ?>
    <div class="modal fade" id="correct-modal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= url('attendance.correct') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_route" value="attendance" />
                <input type="hidden" name="id" />
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Sửa chấm công</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Giờ vào</label>
                        <input
                            class="form-control"
                            type="datetime-local"
                            name="check_in"
                            required
                        />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Giờ ra</label>
                        <input
                            class="form-control"
                            type="datetime-local"
                            name="check_out"
                        />
                    </div>
                    <div>
                        <label class="form-label">Lý do sửa *</label>
                        <textarea class="form-control" name="note" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
