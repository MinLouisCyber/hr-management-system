-- MySQL 8.0: 6 tables for the employee management coursework.
-- Run the whole file in MySQL Workbench (File > Open SQL Script, then Execute).
-- This script creates no accounts or sample personal data.

CREATE DATABASE IF NOT EXISTS btl_quan_ly_nhan_vien
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE btl_quan_ly_nhan_vien;

CREATE TABLE IF NOT EXISTS departments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  department_name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  manager_employee_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_departments_name (department_name),
  KEY idx_departments_manager (manager_employee_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS positions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  base_salary DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_positions_name (position_name),
  CONSTRAINT chk_positions_base_salary CHECK (base_salary >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employees (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_code VARCHAR(20) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  gender ENUM('male','female','other') NULL,
  birthday DATE NULL,
  phone VARCHAR(20) NULL,
  email VARCHAR(100) NOT NULL,
  address VARCHAR(255) NULL,
  department_id INT UNSIGNED NOT NULL,
  position_id INT UNSIGNED NOT NULL,
  hire_date DATE NOT NULL,
  status ENUM('working','resigned') NOT NULL DEFAULT 'working',
  avatar VARCHAR(255) NULL,
  identity_number VARCHAR(20) NULL,
  emergency_contact VARCHAR(100) NULL,
  employment_type ENUM('full_time','part_time') NOT NULL DEFAULT 'full_time',
  shift_start TIME NULL,
  shift_end TIME NULL,
  salary DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  annual_leave_quota DECIMAL(4,1) NOT NULL DEFAULT 12.0,
  contract_end_date DATE NULL,
  resignation_date DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_employees_code (employee_code),
  UNIQUE KEY uq_employees_email (email),
  UNIQUE KEY uq_employees_identity (identity_number),
  KEY idx_employees_department_status (department_id, status),
  KEY idx_employees_position (position_id),
  KEY idx_employees_name (full_name),
  CONSTRAINT fk_employees_department FOREIGN KEY (department_id)
    REFERENCES departments(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_employees_position FOREIGN KEY (position_id)
    REFERENCES positions(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_employees_salary CHECK (salary >= 0),
  CONSTRAINT chk_employees_leave_quota CHECK (annual_leave_quota >= 0),
  CONSTRAINT chk_employees_dates CHECK (
    (resignation_date IS NULL OR resignation_date >= hire_date)
    AND (contract_end_date IS NULL OR contract_end_date >= hire_date)
  )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL COMMENT 'Store a PHP password_hash() result only',
  role ENUM('admin','manager','employee') NOT NULL DEFAULT 'employee',
  employee_id INT UNSIGNED NULL COMMENT 'NULL is allowed for an independent admin account',
  status ENUM('active','locked') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_employee (employee_id),
  CONSTRAINT fk_users_employee FOREIGN KEY (employee_id)
    REFERENCES employees(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_id INT UNSIGNED NOT NULL,
  work_date DATE NOT NULL,
  record_type ENUM('work','leave') NOT NULL,
  check_in DATETIME NULL,
  check_out DATETIME NULL,
  status ENUM('present','late','leave_pending','leave_approved','leave_rejected') NOT NULL,
  late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  early_leave_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  overtime_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  leave_request_code CHAR(36) NULL COMMENT 'Same code groups the days of one leave request',
  leave_type ENUM('annual','sick','maternity','unpaid','personal','other') NULL,
  is_paid_leave BOOLEAN NULL COMMENT 'Set when approving leave; maternity is handled separately',
  leave_reason TEXT NULL,
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  updated_by INT UNSIGNED NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_attendance_employee_date (employee_id, work_date),
  KEY idx_attendance_date_status (work_date, status),
  KEY idx_attendance_request (leave_request_code),
  KEY idx_attendance_approved_by (approved_by),
  KEY idx_attendance_updated_by (updated_by),
  CONSTRAINT fk_attendance_employee FOREIGN KEY (employee_id)
    REFERENCES employees(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_attendance_approved_by FOREIGN KEY (approved_by)
    REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_attendance_updated_by FOREIGN KEY (updated_by)
    REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_attendance_checkout CHECK (check_out IS NULL OR (check_in IS NOT NULL AND check_out > check_in)),
  CONSTRAINT chk_attendance_record CHECK (
    (record_type = 'work' AND status IN ('present','late')
      AND check_in IS NOT NULL AND leave_request_code IS NULL AND leave_type IS NULL)
    OR
    (record_type = 'leave' AND status IN ('leave_pending','leave_approved','leave_rejected')
      AND check_in IS NULL AND check_out IS NULL AND leave_request_code IS NOT NULL AND leave_type IS NOT NULL)
  )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_id INT UNSIGNED NOT NULL,
  `month` TINYINT UNSIGNED NOT NULL,
  `year` SMALLINT UNSIGNED NOT NULL,
  base_salary DECIMAL(13,2) NOT NULL DEFAULT 0.00 COMMENT 'Snapshot of monthly salary',
  standard_work_days DECIMAL(5,1) NOT NULL DEFAULT 0.0,
  actual_work_days DECIMAL(5,1) NOT NULL DEFAULT 0.0,
  paid_leave_days DECIMAL(5,1) NOT NULL DEFAULT 0.0,
  unpaid_leave_days DECIMAL(5,1) NOT NULL DEFAULT 0.0,
  maternity_leave_days DECIMAL(5,1) NOT NULL DEFAULT 0.0,
  overtime_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  overtime_pay DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  maternity_pay DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  reward_amount DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  reward_reason VARCHAR(255) NULL,
  allowances DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  deductions DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  net_salary DECIMAL(13,2) NOT NULL DEFAULT 0.00,
  performance_score TINYINT UNSIGNED NULL,
  performance_rating ENUM('excellent','good','satisfactory','needs_improvement') NULL,
  evaluation_note TEXT NULL,
  evaluated_by INT UNSIGNED NULL,
  evaluated_at DATETIME NULL,
  discipline_level ENUM('none','warning','reprimand','other') NOT NULL DEFAULT 'none',
  discipline_reason TEXT NULL,
  status ENUM('draft','approved','paid') NOT NULL DEFAULT 'draft',
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payroll_employee_period (employee_id, `month`, `year`),
  KEY idx_payroll_period_status (`year`, `month`, status),
  KEY idx_payroll_evaluated_by (evaluated_by),
  CONSTRAINT fk_payroll_employee FOREIGN KEY (employee_id)
    REFERENCES employees(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_payroll_evaluated_by FOREIGN KEY (evaluated_by)
    REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_payroll_period CHECK (`month` BETWEEN 1 AND 12 AND `year` BETWEEN 2000 AND 2200),
  CONSTRAINT chk_payroll_score CHECK (performance_score IS NULL OR performance_score <= 100),
  CONSTRAINT chk_payroll_amounts CHECK (
    base_salary >= 0 AND standard_work_days >= 0 AND actual_work_days >= 0
    AND paid_leave_days >= 0 AND unpaid_leave_days >= 0 AND maternity_leave_days >= 0
    AND overtime_pay >= 0 AND maternity_pay >= 0 AND reward_amount >= 0
    AND allowances >= 0 AND deductions >= 0 AND net_salary >= 0
  )
) ENGINE=InnoDB;

-- Add this last because a department points to an employee, and an employee points to a department.
-- The guard also makes the script safe to execute again after a complete first run.
SET @manager_fk_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'departments'
    AND CONSTRAINT_NAME = 'fk_departments_manager'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @manager_fk_sql = IF(
  @manager_fk_exists = 0,
  'ALTER TABLE departments ADD CONSTRAINT fk_departments_manager FOREIGN KEY (manager_employee_id) REFERENCES employees(id) ON UPDATE CASCADE ON DELETE SET NULL',
  'SELECT ''Department manager foreign key already exists'' AS message'
);
PREPARE manager_fk_stmt FROM @manager_fk_sql;
EXECUTE manager_fk_stmt;
DEALLOCATE PREPARE manager_fk_stmt;
