<?php

declare(strict_types=1);

// Run manually with QLNV_DB_PASSWORD set. All names and contact details below are fictional.
require dirname(__DIR__) . '/app/Core/bootstrap.php';

use App\Models\Payroll;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$pdo = db();
$today = new DateTimeImmutable('today');
$currentStart = $today->modify('first day of this month');
$previousStart = $currentStart->modify('-1 month');
$periods = [$previousStart, $currentStart];

$departments = [
    ['Phòng Kỹ thuật', 'Phát triển và vận hành hệ thống công nghệ.'],
    ['Phòng Kinh doanh', 'Phát triển khách hàng và doanh thu.'],
    ['Phòng Nhân sự', 'Tuyển dụng, hồ sơ và chính sách nhân sự.'],
    ['Phòng Tài chính - Kế toán', 'Kế toán, ngân sách và quản trị chi phí.'],
    ['Phòng Marketing', 'Thương hiệu, truyền thông và chiến dịch.'],
    ['Phòng Chăm sóc khách hàng', 'Tiếp nhận và hỗ trợ khách hàng.'],
    ['Phòng Vận hành', 'Điều phối hoạt động và quy trình nội bộ.'],
    ['Ban Quản lý dự án', 'Theo dõi tiến độ và chất lượng dự án.'],
];
$positions = [
    ['Lập trình viên', 16000000],
    ['Chuyên viên kinh doanh', 11000000],
    ['Chuyên viên nhân sự', 12000000],
    ['Kế toán viên', 12500000],
    ['Chuyên viên marketing', 12000000],
    ['Chuyên viên CSKH', 9000000],
    ['Chuyên viên vận hành', 10500000],
    ['Quản lý dự án', 26000000],
    ['Trưởng phòng', 30000000],
    ['Kiểm thử phần mềm', 14000000],
    ['Thiết kế UI/UX', 17000000],
    ['Chuyên viên phân tích dữ liệu', 19000000],
];
$deptInsert = $pdo->prepare(
    'INSERT IGNORE INTO departments (department_name, description) VALUES (?, ?)',
);
$positionInsert = $pdo->prepare(
    'INSERT IGNORE INTO positions (position_name, base_salary) VALUES (?, ?)',
);
foreach ($departments as [$name, $description]) {
    $deptInsert->execute([$name, $description]);
}
foreach ($positions as [$name, $salary]) {
    $positionInsert->execute([$name, $salary]);
}
$deptIds = [];
foreach ($pdo->query('SELECT id, department_name FROM departments') as $row) {
    $deptIds[$row['department_name']] = (int) $row['id'];
}
$positionIds = [];
foreach ($pdo->query('SELECT id, position_name FROM positions') as $row) {
    $positionIds[$row['position_name']] = (int) $row['id'];
}

$people = [
    ['Trần Minh Khôi', 'male'],
    ['Nguyễn Thị Thanh Hà', 'female'],
    ['Lê Quốc Bảo', 'male'],
    ['Phạm Ngọc Anh', 'female'],
    ['Võ Hoàng Nam', 'male'],
    ['Đặng Thu Huyền', 'female'],
    ['Bùi Đức Long', 'male'],
    ['Hoàng Mai Phương', 'female'],
    ['Đỗ Nhật Minh', 'male'],
    ['Vũ Khánh Linh', 'female'],
    ['Phan Gia Huy', 'male'],
    ['Trương Bảo Ngọc', 'female'],
    ['Nguyễn Hữu Phúc', 'male'],
    ['Lê Thị Diệu My', 'female'],
    ['Trần Thảo Vy', 'female'],
    ['Phạm Tuấn Kiệt', 'male'],
    ['Võ Ngọc Trâm', 'female'],
    ['Đặng Minh Quân', 'male'],
    ['Bùi Phương Nhi', 'female'],
    ['Hoàng Đức Anh', 'male'],
    ['Đỗ Thị Thu Trang', 'female'],
    ['Vũ Quang Hưng', 'male'],
    ['Phan Mỹ Duyên', 'female'],
    ['Trương Thành Đạt', 'male'],
    ['Nguyễn Hải Yến', 'female'],
    ['Lê Minh Tâm', 'male'],
    ['Trần Hà My', 'female'],
    ['Phạm Khánh Duy', 'male'],
    ['Võ Thị Như Quỳnh', 'female'],
    ['Đặng Quốc Việt', 'male'],
    ['Bùi Ngọc Mai', 'female'],
    ['Hoàng Anh Thư', 'female'],
    ['Đỗ Thanh Tâm', 'female'],
    ['Vũ Hoài Nam', 'male'],
    ['Phan Thuỳ Dương', 'female'],
    ['Trương Minh Triết', 'male'],
    ['Nguyễn Thị Bích Ngọc', 'female'],
    ['Lê Thành Công', 'male'],
    ['Trần Ngọc Ánh', 'female'],
    ['Phạm Đình Huy', 'male'],
    ['Võ Minh Châu', 'female'],
    ['Đặng Quốc Khánh', 'male'],
    ['Bùi Trúc Linh', 'female'],
    ['Hoàng Tấn Phát', 'male'],
    ['Đỗ Yến Nhi', 'female'],
    ['Vũ Hữu Nghĩa', 'male'],
    ['Phan Thanh Thảo', 'female'],
    ['Trương Quang Vinh', 'male'],
    ['Nguyễn Ngọc Bảo Châu', 'female'],
    ['Lê Đức Thịnh', 'male'],
];
$addresses = [
    'Quận Cầu Giấy, Hà Nội',
    'Quận Nam Từ Liêm, Hà Nội',
    'Quận Đống Đa, Hà Nội',
    'Quận Thanh Xuân, Hà Nội',
    'Quận Hai Bà Trưng, Hà Nội',
    'Quận Hà Đông, Hà Nội',
    'Quận Long Biên, Hà Nội',
    'Quận Ba Đình, Hà Nội',
];
$positionByDept = [
    ['Lập trình viên', 'Kiểm thử phần mềm', 'Thiết kế UI/UX', 'Chuyên viên phân tích dữ liệu'],
    ['Chuyên viên kinh doanh', 'Trưởng phòng'],
    ['Chuyên viên nhân sự', 'Trưởng phòng'],
    ['Kế toán viên', 'Trưởng phòng'],
    ['Chuyên viên marketing', 'Thiết kế UI/UX', 'Trưởng phòng'],
    ['Chuyên viên CSKH', 'Trưởng phòng'],
    ['Chuyên viên vận hành', 'Trưởng phòng'],
    ['Quản lý dự án', 'Chuyên viên phân tích dữ liệu'],
];
$findEmployee = $pdo->prepare('SELECT id FROM employees WHERE employee_code=?');
$insertEmployee = $pdo->prepare(
    <<<'SQL'
    INSERT INTO employees (
        employee_code, full_name, gender, birthday, phone, email, address,
        department_id, position_id, hire_date, status, employment_type,
        shift_start, shift_end, salary, annual_leave_quota,
        contract_end_date, resignation_date
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    SQL,
);
$employeeIds = [];
$newEmployees = 0;
$resignedIndices = [12, 27, 39, 48];

foreach ($people as $offset => [$name, $gender]) {
    $index = $offset + 1;
    $code = sprintf('NV%04d', $index);
    $deptIndex = $index === 1 ? 0 : ($index * 5 + intdiv($index, 8)) % count($departments);
    $departmentName = $departments[$deptIndex][0];
    $positionOptions = $positionByDept[$deptIndex];
    $positionName =
        $index === 1 ? 'Lập trình viên' : $positionOptions[$index % count($positionOptions)];
    $baseSalary =
        (int) $positions[array_search($positionName, array_column($positions, 0), true)][1];
    $partTime = in_array($index, [9, 23, 34, 46], true);
    $salary = $partTime
        ? (int) round(($baseSalary * 0.58) / 100000) * 100000
        : $baseSalary + (($index % 5) - 2) * 500000;
    $hireDate =
        $index === 1
            ? $currentStart->format('Y-m-01')
            : $today->modify('-' . (90 + (($index * 79) % 1850)) . ' days')->format('Y-m-d');
    if (in_array($index, [5, 18, 31, 44], true)) {
        $hireDate = $currentStart->modify('+' . (2 + ($index % 9)) . ' days')->format('Y-m-d');
    }
    $resigned = in_array($index, $resignedIndices, true);
    $resignationDate = $resigned
        ? (
            $index % 2
            ? $previousStart->modify('+' . (18 + ($index % 7)) . ' days')
            : $currentStart->modify('+' . (8 + ($index % 9)) . ' days')
        )->format('Y-m-d')
        : null;
    if ($resignationDate && $hireDate > $resignationDate) {
        $hireDate = $previousStart->modify('-1 year')->format('Y-m-d');
    }
    $email = strtolower($code) . '@example.test';
    $birthday = sprintf(
        '%04d-%02d-%02d',
        1984 + (($index * 3) % 17),
        1 + ($index % 12),
        1 + (($index * 7) % 27),
    );
    $phone = sprintf('090%07d', $index);
    $record = [
        $code,
        $name,
        $gender,
        $birthday,
        $phone,
        $email,
        $addresses[$index % count($addresses)],
        $deptIds[$departmentName],
        $positionIds[$positionName],
        $hireDate,
        $resigned ? 'resigned' : 'working',
        $partTime ? 'part_time' : 'full_time',
        '08:00:00',
        $partTime ? '12:00:00' : '17:00:00',
        $salary,
        $index % 6 === 0 ? 14 : 12,
        $today->modify('+' . (80 + $index * 17) . ' days')->format('Y-m-d'),
        $resignationDate,
    ];
    if ($index === 1) {
        $old = $pdo
            ->query("SELECT id FROM employees WHERE employee_code='NV_DEMO_1028'")
            ->fetchColumn();
        if ($old) {
            $pdo->prepare(
                <<<'SQL'
                UPDATE employees SET
                    employee_code=?, full_name=?, gender=?, birthday=?, phone=?,
                    email=?, address=?, department_id=?, position_id=?,
                    hire_date=?, status=?, employment_type=?, shift_start=?,
                    shift_end=?, salary=?, annual_leave_quota=?,
                    contract_end_date=?, resignation_date=?
                WHERE id=?
                SQL,
            )->execute([...$record, $old]);
            $pdo->prepare(
                "UPDATE users SET username=? WHERE employee_id=? AND username='NV_DEMO_1028'",
            )->execute([$code, $old]);
        }
    }
    if ($index === 32) {
        $pdo->prepare(
            "UPDATE employees SET full_name=?,gender=? WHERE employee_code=? AND full_name='Hoàng Anh Tuấn'",
        )->execute([$name, $gender, $code]);
    }
    $findEmployee->execute([$code]);
    $id = $findEmployee->fetchColumn();
    if (!$id) {
        $insertEmployee->execute($record);
        $id = $pdo->lastInsertId();
        $newEmployees++;
    }
    $employeeIds[$index] = (int) $id;
}

$managerUpdate = $pdo->prepare(
    'UPDATE departments SET manager_employee_id=? WHERE id=? AND manager_employee_id IS NULL',
);
foreach ($departments as [$departmentName]) {
    $deptId = $deptIds[$departmentName];
    $managerId = (int) $pdo
        ->query(
            'SELECT id FROM employees WHERE department_id=' .
                $deptId .
                ' AND status="working" ORDER BY salary DESC,id ASC LIMIT 1',
        )
        ->fetchColumn();
    if ($managerId) {
        $managerUpdate->execute([$managerId, $deptId]);
    }
}

$adminId = (int) $pdo
    ->query("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1")
    ->fetchColumn();
$insertWork = $pdo->prepare(
    <<<'SQL'
    INSERT IGNORE INTO attendance (
        employee_id, work_date, record_type, check_in, check_out,
        status, late_minutes, early_leave_minutes, overtime_minutes
    ) VALUES (?, ?, "work", ?, ?, ?, ?, ?, ?)
    SQL,
);
$insertLeave = $pdo->prepare(
    <<<'SQL'
    INSERT IGNORE INTO attendance (
        employee_id, work_date, record_type, status, leave_request_code,
        leave_type, is_paid_leave, leave_reason, approved_by, approved_at
    ) VALUES (?, ?, "leave", ?, ?, ?, ?, ?, ?, ?)
    SQL,
);
$addedAttendance = 0;

$leaveCases = [
    3 => ['annual', [7, 8], 'leave_approved', 'Nghỉ phép năm theo kế hoạch'],
    7 => ['sick', [13, 14], 'leave_approved', 'Nghỉ điều trị và hồi phục sức khỏe'],
    11 => ['unpaid', [16], 'leave_approved', 'Giải quyết việc gia đình'],
    15 => ['maternity', range(1, 31), 'leave_approved', 'Nghỉ thai sản theo chế độ'],
    18 => ['personal', [21], 'leave_approved', 'Giải quyết việc cá nhân'],
    21 => ['annual', [5, 6], 'leave_approved', 'Nghỉ phép năm'],
    27 => ['sick', [10, 11], 'leave_approved', 'Nghỉ khám và điều trị bệnh'],
    32 => ['maternity', range(15, 31), 'leave_approved', 'Nghỉ thai sản theo chế độ'],
    38 => ['annual', [22, 23], 'leave_approved', 'Nghỉ phép năm theo kế hoạch'],
    43 => ['personal', [9], 'leave_rejected', 'Đề nghị nghỉ giải quyết việc riêng'],
];

foreach ($employeeIds as $index => $employeeId) {
    $findEmployee->execute([sprintf('NV%04d', $index)]);
    $person = $pdo
        ->query(
            'SELECT hire_date,resignation_date,employment_type FROM employees WHERE id=' .
                $employeeId,
        )
        ->fetch();
    foreach ($periods as $period) {
        $last = $period->modify('last day of this month');
        $end = $last < $today ? $last : $today;
        for ($date = $period; $date <= $end; $date = $date->modify('+1 day')) {
            if ((int) $date->format('N') > 5) {
                continue;
            }
            $ymd = $date->format('Y-m-d');
            if (
                $ymd < $person['hire_date'] ||
                ($person['resignation_date'] && $ymd > $person['resignation_date'])
            ) {
                continue;
            }
            $day = (int) $date->format('j');
            if (
                isset($leaveCases[$index]) &&
                $period->format('Y-m') === $currentStart->format('Y-m') &&
                in_array($day, $leaveCases[$index][1], true)
            ) {
                [$type, , $status, $reason] = $leaveCases[$index];
                $code = sprintf('00000000-0000-4000-8000-%012d', $index);
                $paid =
                    $status === 'leave_approved' &&
                    in_array($type, ['annual', 'sick', 'personal'], true)
                        ? 1
                        : 0;
                $insertLeave->execute([
                    $employeeId,
                    $ymd,
                    $status,
                    $code,
                    $type,
                    $status === 'leave_approved' ? $paid : null,
                    $reason,
                    $status === 'leave_approved' ? $adminId : null,
                    $status === 'leave_approved' ? $date->format('Y-m-d 09:00:00') : null,
                ]);
                $addedAttendance += $insertLeave->rowCount();
                continue;
            }
            if (($index * 7 + $day * 3) % 41 === 0) {
                continue;
            } // Occasional unrecorded day for report checks.
            $late = ($index * 11 + $day * 7) % 13 === 0 ? 9 + (($index + $day) % 28) : 0;
            $inMinute = $late ? 480 + $late : 472 + (($index + $day) % 8);
            $endMinute = $person['employment_type'] === 'part_time' ? 720 : 1020;
            $overtime =
                !$late && ($index + $day * 2) % 9 === 0 ? 30 + 15 * (($index + $day) % 4) : 0;
            $early = ($index + $day) % 47 === 0 ? 20 : 0;
            $outMinute = $endMinute + $overtime - $early;
            $inTime = $date->setTime(intdiv($inMinute, 60), $inMinute % 60)->format('Y-m-d H:i:s');
            $outTime = $date
                ->setTime(intdiv($outMinute, 60), $outMinute % 60)
                ->format('Y-m-d H:i:s');
            $insertWork->execute([
                $employeeId,
                $ymd,
                $inTime,
                $outTime,
                $late ? 'late' : 'present',
                $late,
                $early,
                $overtime,
            ]);
            $addedAttendance += $insertWork->rowCount();
        }
    }
}

// Pending leave requests on future weekdays exercise the approval workflow.
$future = $today->modify('+1 day');
while ((int) $future->format('N') > 5) {
    $future = $future->modify('+1 day');
}
foreach ([4 => 'annual', 14 => 'personal', 29 => 'sick', 41 => 'unpaid'] as $index => $type) {
    $code = sprintf('00000000-0000-4000-9000-%012d', $index);
    $reason = [
        'annual' => 'Nghỉ phép năm theo kế hoạch',
        'personal' => 'Giải quyết việc gia đình',
        'sick' => 'Khám bệnh theo lịch hẹn',
        'unpaid' => 'Giải quyết việc cá nhân',
    ][$type];
    $insertLeave->execute([
        $employeeIds[$index],
        $future->format('Y-m-d'),
        'leave_pending',
        $code,
        $type,
        null,
        $reason,
        null,
        null,
    ]);
    $addedAttendance += $insertLeave->rowCount();
    $pdo->prepare(
        'UPDATE attendance SET leave_reason=? WHERE leave_request_code=? AND leave_reason=?',
    )->execute([$reason, $code, 'Đề nghị nghỉ theo kế hoạch cá nhân']);
}

$findPayroll = $pdo->prepare(
    'SELECT id,status FROM payroll WHERE employee_id=? AND `year`=? AND `month`=?',
);
$updatePayroll = $pdo->prepare(
    <<<'SQL'
    UPDATE payroll SET
        reward_amount=?, reward_reason=?, allowances=?, deductions=?,
        maternity_pay=?, net_salary=?, performance_score=?,
        performance_rating=?, evaluation_note=?, evaluated_by=?,
        evaluated_at=?, discipline_level=?, discipline_reason=?,
        status=?, paid_at=?
    WHERE id=?
    SQL,
);
$payrollCount = 0;
foreach ($employeeIds as $index => $employeeId) {
    foreach ($periods as $period) {
        $year = (int) $period->format('Y');
        $month = (int) $period->format('n');
        $findPayroll->execute([$employeeId, $year, $month]);
        $old = $findPayroll->fetch();
        if ($old && $old['status'] !== 'draft') {
            continue;
        }
        try {
            $payrollId = Payroll::generate($year, $month, $employeeId);
        } catch (InvalidArgumentException) {
            continue;
        }
        $row = $pdo->query('SELECT * FROM payroll WHERE id=' . (int) $payrollId)->fetch();
        $score = in_array($index, [15, 32], true) ? null : 58 + (($index * 7 + $month * 3) % 42);
        $rating =
            $score === null
                ? null
                : ($score >= 90
                    ? 'excellent'
                    : ($score >= 75
                        ? 'good'
                        : 'satisfactory'));
        $reward = $score !== null && $score >= 90 ? 500000 + ($index % 4) * 250000 : 0;
        $allowance = $index % 4 === 0 ? 700000 : 350000;
        $discipline = in_array($index, [8, 36], true) ? 'warning' : 'none';
        $deduction = $discipline === 'warning' ? 150000 : 0;
        $maternityPay =
            in_array($index, [15, 32], true) && (float) $row['maternity_leave_days'] > 0
                ? 3500000
                : 0;
        $row['reward_amount'] = $reward;
        $row['allowances'] = $allowance;
        $row['deductions'] = $deduction;
        $row['maternity_pay'] = $maternityPay;
        $net = Payroll::net($row);
        $status =
            $period == $currentStart
                ? 'draft'
                : ($index % 10 === 0
                    ? 'draft'
                    : ($index % 8 === 0
                        ? 'approved'
                        : 'paid'));
        $updatePayroll->execute([
            $reward,
            $reward ? 'Hoàn thành vượt mục tiêu công việc' : null,
            $allowance,
            $deduction,
            $maternityPay,
            $net,
            $score,
            $rating,
            $score === null
                ? 'Nghỉ theo chế độ thai sản'
                : ($score >= 90
                    ? 'Hoàn thành xuất sắc mục tiêu kỳ này'
                    : 'Hoàn thành nhiệm vụ được giao'),
            $score === null ? null : $adminId,
            $score === null
                ? null
                : $period->modify('last day of this month')->format('Y-m-d 16:00:00'),
            $discipline,
            $discipline === 'warning' ? 'Đi muộn nhiều lần trong kỳ' : null,
            $status,
            $status === 'paid'
                ? $period->modify('last day of this month')->format('Y-m-d 17:00:00')
                : null,
            $payrollId,
        ]);
        $payrollCount++;
    }
}

echo 'Inserted employees: ' . $newEmployees . PHP_EOL;
echo 'Inserted attendance/leave rows: ' . $addedAttendance . PHP_EOL;
echo 'Generated or updated payroll rows: ' . $payrollCount . PHP_EOL;
foreach (['employees', 'departments', 'positions', 'attendance', 'payroll'] as $table) {
    echo $table . ': ' . $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn() . PHP_EOL;
}
$invalidMaternity = (int) $pdo
    ->query(
        <<<'SQL'
        SELECT COUNT(*) FROM attendance a
        JOIN employees e ON e.id=a.employee_id
        WHERE a.leave_type='maternity' AND e.gender<>'female'
        SQL,
    )
    ->fetchColumn();
$oldLabels = (int) $pdo
    ->query(
        <<<'SQL'
        SELECT
            (SELECT COUNT(*) FROM employees
             WHERE employee_code LIKE '%DEMO%' OR full_name LIKE '%demo%')
            + (SELECT COUNT(*) FROM users WHERE username LIKE '%DEMO%')
        SQL,
    )
    ->fetchColumn();
if ($invalidMaternity || $oldLabels) {
    throw new RuntimeException('Dữ liệu kiểm thử còn trường hợp không hợp lệ.');
}
echo 'Validation: passed' . PHP_EOL;
