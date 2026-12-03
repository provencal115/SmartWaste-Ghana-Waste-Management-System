-- Point of Sale extension. Additive. Does not replace the payments ledger.
USE smart_waste_db;

ALTER TABLE payments
    MODIFY payment_method ENUM('mobile_money', 'bank_card', 'cash', 'bank_transfer') NOT NULL;

CREATE TABLE IF NOT EXISTS pos_terminals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    name VARCHAR(80) NOT NULL,
    location ENUM('office', 'field') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pos_terminal_code (code)
);

CREATE TABLE IF NOT EXISTS pos_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_by INT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pos_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS pos_catalog_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pricing_policy_id INT NULL,
    name VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pos_catalog_policy (pricing_policy_id),
    CONSTRAINT fk_pos_catalog_policy FOREIGN KEY (pricing_policy_id) REFERENCES pricing_policies(id) ON DELETE CASCADE,
    CONSTRAINT fk_pos_catalog_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS pos_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    receipt_number VARCHAR(40) NOT NULL,
    payment_id INT NULL,
    resident_id INT NOT NULL,
    staff_user_id INT NOT NULL,
    collector_id INT NULL,
    terminal_id INT NULL,
    location ENUM('office', 'field') NOT NULL,
    sale_type ENUM('balance', 'items') NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    amount_received DECIMAL(10,2) NOT NULL,
    amount_applied DECIMAL(10,2) NOT NULL,
    change_due DECIMAL(10,2) NOT NULL DEFAULT 0,
    balance_due DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method ENUM('cash', 'mobile_money', 'card', 'bank_transfer') NOT NULL,
    momo_provider ENUM('mtn', 'telecel', 'at') NULL,
    payment_reference VARCHAR(80) NULL,
    payer_phone VARCHAR(30) NULL,
    bank_name VARCHAR(80) NULL,
    proof_path VARCHAR(500) NULL,
    status ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    verification_status ENUM('none', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    schedule_id INT NULL,
    idempotency_key VARCHAR(64) NOT NULL,
    notes VARCHAR(255) NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pos_receipt (receipt_number),
    UNIQUE KEY uq_pos_payment (payment_id),
    UNIQUE KEY uq_pos_idempotency (idempotency_key),
    KEY idx_pos_resident (resident_id),
    KEY idx_pos_staff (staff_user_id),
    KEY idx_pos_status (status, location),
    KEY idx_pos_created (created_at),
    CONSTRAINT fk_pos_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
    CONSTRAINT fk_pos_resident FOREIGN KEY (resident_id) REFERENCES residents(id),
    CONSTRAINT fk_pos_staff FOREIGN KEY (staff_user_id) REFERENCES users(id),
    CONSTRAINT fk_pos_collector FOREIGN KEY (collector_id) REFERENCES collectors(id) ON DELETE SET NULL,
    CONSTRAINT fk_pos_terminal FOREIGN KEY (terminal_id) REFERENCES pos_terminals(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS pos_transaction_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NOT NULL,
    catalog_item_id INT NULL,
    description VARCHAR(150) NOT NULL,
    quantity DECIMAL(8,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pos_items_tx (transaction_id),
    CONSTRAINT fk_pos_items_tx FOREIGN KEY (transaction_id) REFERENCES pos_transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_pos_items_catalog FOREIGN KEY (catalog_item_id) REFERENCES pos_catalog_items(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS pos_reconciliations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reconciliation_date DATE NOT NULL,
    location ENUM('office', 'field', 'all') NOT NULL DEFAULT 'all',
    opening_cash DECIMAL(12,2) NOT NULL,
    cash_received DECIMAL(12,2) NOT NULL,
    cash_refunds DECIMAL(12,2) NOT NULL,
    expected_closing DECIMAL(12,2) NOT NULL,
    actual_cash DECIMAL(12,2) NOT NULL,
    cash_difference DECIMAL(12,2) NOT NULL,
    status ENUM('completed') NOT NULL DEFAULT 'completed',
    prepared_by INT NOT NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pos_recon_date (reconciliation_date),
    CONSTRAINT fk_pos_recon_user FOREIGN KEY (prepared_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS pos_refunds (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NOT NULL,
    payment_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    reason VARCHAR(255) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pos_refund_tx (transaction_id),
    CONSTRAINT fk_pos_refund_tx FOREIGN KEY (transaction_id) REFERENCES pos_transactions(id),
    CONSTRAINT fk_pos_refund_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
    CONSTRAINT fk_pos_refund_user FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS pos_audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NULL,
    user_id INT NULL,
    action VARCHAR(80) NOT NULL,
    details JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pos_audit_tx (transaction_id),
    CONSTRAINT fk_pos_audit_tx FOREIGN KEY (transaction_id) REFERENCES pos_transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_pos_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO pos_terminals (code, name, location)
SELECT 'OFFICE-01', 'Office till', 'office'
WHERE NOT EXISTS (SELECT 1 FROM pos_terminals WHERE code = 'OFFICE-01');

INSERT INTO pos_terminals (code, name, location)
SELECT 'FIELD-01', 'Field collection', 'field'
WHERE NOT EXISTS (SELECT 1 FROM pos_terminals WHERE code = 'FIELD-01');

INSERT INTO pos_settings (setting_key, setting_value)
SELECT 'allow_discount', '1'
WHERE NOT EXISTS (SELECT 1 FROM pos_settings WHERE setting_key = 'allow_discount');

INSERT INTO pos_settings (setting_key, setting_value)
SELECT 'field_pos_enabled', '1'
WHERE NOT EXISTS (SELECT 1 FROM pos_settings WHERE setting_key = 'field_pos_enabled');
