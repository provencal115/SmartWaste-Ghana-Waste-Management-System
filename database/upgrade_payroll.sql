-- Employee and payroll module (additive). Does not change existing SmartWaste tables.
USE smart_waste_db;

CREATE TABLE IF NOT EXISTS departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_departments_name (name)
);

CREATE TABLE IF NOT EXISTS job_positions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    department_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_position_title (department_id, title),
    CONSTRAINT fk_positions_department FOREIGN KEY (department_id) REFERENCES departments(id)
);

CREATE TABLE IF NOT EXISTS employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_code VARCHAR(20) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    gender ENUM('female', 'male', 'other') NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(255) NULL,
    address TEXT NOT NULL,
    department_id INT NOT NULL,
    job_position_id INT NOT NULL,
    employment_date DATE NOT NULL,
    employment_type ENUM('full_time', 'part_time', 'contract', 'temporary') NOT NULL DEFAULT 'full_time',
    employment_status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    user_id INT NULL,
    created_by INT NULL,
    updated_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_employees_code (employee_code),
    UNIQUE KEY uq_employees_email (email),
    UNIQUE KEY uq_employees_phone (phone),
    KEY idx_employees_status (employment_status),
    KEY idx_employees_department (department_id),
    CONSTRAINT fk_employees_department FOREIGN KEY (department_id) REFERENCES departments(id),
    CONSTRAINT fk_employees_position FOREIGN KEY (job_position_id) REFERENCES job_positions(id),
    CONSTRAINT fk_employees_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_employees_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_employees_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS employee_attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'late') NOT NULL,
    clock_in TIME NULL,
    clock_out TIME NULL,
    notes VARCHAR(255) NULL,
    recorded_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_attendance_day (employee_id, attendance_date),
    KEY idx_attendance_date (attendance_date),
    CONSTRAINT fk_attendance_employee FOREIGN KEY (employee_id) REFERENCES employees(id),
    CONSTRAINT fk_attendance_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS payroll_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(80) NOT NULL,
    label VARCHAR(150) NOT NULL,
    category ENUM('deduction', 'policy') NOT NULL DEFAULT 'deduction',
    rate_percent DECIMAL(8,4) NULL,
    calculation_base ENUM('basic', 'gross') NULL,
    deduct_from_employee TINYINT(1) NOT NULL DEFAULT 0,
    effective_from DATE NULL,
    effective_to DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    description TEXT NULL,
    updated_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payroll_setting_key (setting_key),
    CONSTRAINT fk_payroll_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS payroll (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    payroll_month CHAR(7) NOT NULL,
    basic_salary DECIMAL(12,2) NOT NULL,
    total_allowances DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_bonuses DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_deductions DECIMAL(12,2) NOT NULL DEFAULT 0,
    gross_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    net_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('draft', 'pending_approval', 'approved', 'paid', 'rejected') NOT NULL DEFAULT 'draft',
    prepared_by INT NULL,
    submitted_at DATETIME NULL,
    calculation_snapshot JSON NULL,
    rejection_reason TEXT NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payroll_period (employee_id, payroll_month),
    KEY idx_payroll_status (status),
    KEY idx_payroll_month (payroll_month),
    CONSTRAINT fk_payroll_employee FOREIGN KEY (employee_id) REFERENCES employees(id),
    CONSTRAINT fk_payroll_preparer FOREIGN KEY (prepared_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS payroll_allowances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    payroll_id INT NOT NULL,
    item_type ENUM('allowance', 'bonus') NOT NULL,
    label VARCHAR(150) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_allowances_payroll (payroll_id),
    CONSTRAINT fk_allowances_payroll FOREIGN KEY (payroll_id) REFERENCES payroll(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS payroll_deductions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    payroll_id INT NOT NULL,
    label VARCHAR(150) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    source ENUM('manual', 'configured_rate') NOT NULL DEFAULT 'manual',
    setting_key VARCHAR(80) NULL,
    rate_percent DECIMAL(8,4) NULL,
    calculation_base ENUM('basic', 'gross') NULL,
    effective_from DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_deductions_payroll (payroll_id),
    CONSTRAINT fk_deductions_payroll FOREIGN KEY (payroll_id) REFERENCES payroll(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS payroll_approvals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    payroll_id INT NOT NULL,
    action ENUM('submitted', 'approved', 'rejected') NOT NULL,
    actor_id INT NULL,
    reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_approvals_payroll (payroll_id),
    CONSTRAINT fk_approvals_payroll FOREIGN KEY (payroll_id) REFERENCES payroll(id) ON DELETE CASCADE,
    CONSTRAINT fk_approvals_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS payroll_payment_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    payroll_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_reference VARCHAR(80) NOT NULL,
    confirmation_notes TEXT NULL,
    recorded_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payroll_payment (payroll_id),
    CONSTRAINT fk_payroll_payment FOREIGN KEY (payroll_id) REFERENCES payroll(id) ON DELETE CASCADE,
    CONSTRAINT fk_payroll_payment_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO departments (name)
SELECT 'Field Operations' WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name = 'Field Operations');
INSERT INTO departments (name)
SELECT 'Finance' WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name = 'Finance');
INSERT INTO departments (name)
SELECT 'Administration' WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name = 'Administration');

INSERT INTO job_positions (department_id, title)
SELECT d.id, 'Collector' FROM departments d
WHERE d.name = 'Field Operations' AND NOT EXISTS (
    SELECT 1 FROM job_positions p WHERE p.department_id = d.id AND p.title = 'Collector'
);
INSERT INTO job_positions (department_id, title)
SELECT d.id, 'Driver' FROM departments d
WHERE d.name = 'Field Operations' AND NOT EXISTS (
    SELECT 1 FROM job_positions p WHERE p.department_id = d.id AND p.title = 'Driver'
);
INSERT INTO job_positions (department_id, title)
SELECT d.id, 'Supervisor' FROM departments d
WHERE d.name = 'Field Operations' AND NOT EXISTS (
    SELECT 1 FROM job_positions p WHERE p.department_id = d.id AND p.title = 'Supervisor'
);
INSERT INTO job_positions (department_id, title)
SELECT d.id, 'Payroll Officer' FROM departments d
WHERE d.name = 'Finance' AND NOT EXISTS (
    SELECT 1 FROM job_positions p WHERE p.department_id = d.id AND p.title = 'Payroll Officer'
);
INSERT INTO job_positions (department_id, title)
SELECT d.id, 'Finance Officer' FROM departments d
WHERE d.name = 'Finance' AND NOT EXISTS (
    SELECT 1 FROM job_positions p WHERE p.department_id = d.id AND p.title = 'Finance Officer'
);
INSERT INTO job_positions (department_id, title)
SELECT d.id, 'Office Assistant' FROM departments d
WHERE d.name = 'Administration' AND NOT EXISTS (
    SELECT 1 FROM job_positions p WHERE p.department_id = d.id AND p.title = 'Office Assistant'
);

INSERT INTO payroll_settings (setting_key, label, category, rate_percent, calculation_base, deduct_from_employee, is_active, description)
SELECT 'allow_self_approval', 'Allow a user to approve payroll they prepared', 'policy', NULL, NULL, 0, 0,
       'Off by default. Only an administrator can change this control.'
WHERE NOT EXISTS (SELECT 1 FROM payroll_settings WHERE setting_key = 'allow_self_approval');

INSERT INTO payroll_settings (setting_key, label, category, rate_percent, calculation_base, deduct_from_employee, is_active, description)
SELECT 'paye', 'PAYE', 'deduction', NULL, 'gross', 1, 0,
       'No rate is preset. Enter the current verified PAYE rate and effective date before it can be applied. Otherwise record PAYE manually on the payroll.'
WHERE NOT EXISTS (SELECT 1 FROM payroll_settings WHERE setting_key = 'paye');

INSERT INTO payroll_settings (setting_key, label, category, rate_percent, calculation_base, deduct_from_employee, is_active, description)
SELECT 'ssnit_employee', 'SSNIT employee contribution', 'deduction', NULL, 'basic', 1, 0,
       'No rate is preset. Configure the verified employee SSNIT rate and effective date, or enter the deduction manually.'
WHERE NOT EXISTS (SELECT 1 FROM payroll_settings WHERE setting_key = 'ssnit_employee');

INSERT INTO payroll_settings (setting_key, label, category, rate_percent, calculation_base, deduct_from_employee, is_active, description)
SELECT 'ssnit_employer', 'SSNIT employer contribution', 'deduction', NULL, 'basic', 0, 0,
       'Recorded for reference. It is not deducted from employee net pay unless deduct-from-employee is enabled with a verified rate.'
WHERE NOT EXISTS (SELECT 1 FROM payroll_settings WHERE setting_key = 'ssnit_employer');

INSERT INTO permissions (name, module, description)
SELECT 'employees.manage', 'payroll', 'Register and edit employee records' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'employees.manage');
INSERT INTO permissions (name, module, description)
SELECT 'employees.view', 'payroll', 'View employee records' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'employees.view');
INSERT INTO permissions (name, module, description)
SELECT 'attendance.manage', 'payroll', 'Record attendance' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'attendance.manage');
INSERT INTO permissions (name, module, description)
SELECT 'attendance.view', 'payroll', 'View attendance' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'attendance.view');
INSERT INTO permissions (name, module, description)
SELECT 'payroll.prepare', 'payroll', 'Prepare and submit payroll' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'payroll.prepare');
INSERT INTO permissions (name, module, description)
SELECT 'payroll.approve', 'payroll', 'Approve or reject payroll' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'payroll.approve');
INSERT INTO permissions (name, module, description)
SELECT 'payroll.pay', 'payroll', 'Record a confirmed salary payment' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'payroll.pay');
INSERT INTO permissions (name, module, description)
SELECT 'payroll.view', 'payroll', 'View payroll, payslips and reports' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'payroll.view');
INSERT INTO permissions (name, module, description)
SELECT 'payroll.settings', 'payroll', 'Configure deduction rates and effective dates' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'payroll.settings');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.name = 'finance_manager' AND p.name IN (
    'employees.manage', 'employees.view', 'attendance.manage', 'attendance.view',
    'payroll.prepare', 'payroll.pay', 'payroll.view', 'payroll.settings'
);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.name = 'administrator' AND p.name IN (
    'employees.view', 'attendance.view', 'payroll.view', 'payroll.approve'
);
