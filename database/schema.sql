
-- ----- 1. users -----
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','finance','operations','legal','procurement','design','media') NOT NULL DEFAULT 'operations',
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_status (status)
) ENGINE=InnoDB;

-- ----- 2. clients -----
CREATE TABLE clients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(150),
    address TEXT,
    tin_number VARCHAR(30),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----- 3. suppliers -----
CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(150),
    address TEXT,
    tin_number VARCHAR(30),
    payment_terms VARCHAR(100),
    bank_name VARCHAR(100),
    bank_account VARCHAR(50),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----- 4. services -----
CREATE TABLE services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category ENUM('design','print','media','logistics') NOT NULL,
    unit VARCHAR(30) DEFAULT 'piece',
    default_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    description TEXT,
    INDEX idx_services_category (category)
) ENGINE=InnoDB;

-- ----- 5. materials -----
CREATE TABLE materials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    unit VARCHAR(30) DEFAULT 'piece',
    category VARCHAR(80),
    reorder_level INT NOT NULL DEFAULT 10,
    current_stock INT NOT NULL DEFAULT 0,
    unit_cost DECIMAL(15,2) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_materials_category (category)
) ENGINE=InnoDB;

-- ----- 6. quotations -----
CREATE TABLE quotations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    client_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    valid_until DATE,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    tax_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('draft','sent','approved','rejected','converted') NOT NULL DEFAULT 'draft',
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_quotations_status (status),
    INDEX idx_quotations_date (date),
    INDEX idx_quotations_client (client_id)
) ENGINE=InnoDB;

-- ----- 7. quotation_items -----
CREATE TABLE quotation_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quotation_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    qty DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) DEFAULT 'piece',
    unit_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
    INDEX idx_qi_quotation (quotation_id)
) ENGINE=InnoDB;

-- ----- 8. invoices -----
CREATE TABLE invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    quotation_id INT UNSIGNED DEFAULT NULL,
    client_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    due_date DATE NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    tax_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    discount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('draft','sent','partially_paid','paid','overdue') NOT NULL DEFAULT 'draft',
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE SET NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_invoices_status (status),
    INDEX idx_invoices_date (date),
    INDEX idx_invoices_due (due_date),
    INDEX idx_invoices_client (client_id)
) ENGINE=InnoDB;

-- ----- 9. invoice_items -----
CREATE TABLE invoice_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    qty DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) DEFAULT 'piece',
    unit_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    INDEX idx_ii_invoice (invoice_id)
) ENGINE=InnoDB;

-- ----- 10. delivery_notes -----
CREATE TABLE delivery_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    invoice_id INT UNSIGNED DEFAULT NULL,
    client_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    delivered_by VARCHAR(100),
    received_by VARCHAR(100),
    status ENUM('pending','delivered','returned') NOT NULL DEFAULT 'pending',
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_dn_status (status),
    INDEX idx_dn_date (date)
) ENGINE=InnoDB;

-- ----- 11. receipts -----
CREATE TABLE receipts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    invoice_id INT UNSIGNED DEFAULT NULL,
    client_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    payment_method ENUM('cash','bank_transfer','mtn_momo','airtel_money','cheque') NOT NULL DEFAULT 'cash',
    reference_number VARCHAR(80),
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_receipts_date (date),
    INDEX idx_receipts_method (payment_method)
) ENGINE=InnoDB;

-- ----- 12. purchase_orders -----
CREATE TABLE purchase_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    supplier_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    expected_date DATE,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('draft','sent','partial','received','cancelled') NOT NULL DEFAULT 'draft',
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_po_status (status),
    INDEX idx_po_date (date)
) ENGINE=InnoDB;

-- ----- 13. po_items -----
CREATE TABLE po_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    po_id INT UNSIGNED NOT NULL,
    material_id INT UNSIGNED DEFAULT NULL,
    description VARCHAR(255) NOT NULL,
    qty DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) DEFAULT 'piece',
    unit_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE SET NULL,
    INDEX idx_poi_po (po_id)
) ENGINE=InnoDB;

-- ----- 14. supplier_invoices -----
CREATE TABLE supplier_invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    po_id INT UNSIGNED DEFAULT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    due_date DATE,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('pending','approved','paid') NOT NULL DEFAULT 'pending',
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_si_status (status),
    INDEX idx_si_date (date)
) ENGINE=InnoDB;

-- ----- 15. petty_cash -----
CREATE TABLE petty_cash (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    requested_by INT UNSIGNED NOT NULL,
    approved_by INT UNSIGNED DEFAULT NULL,
    date DATE NOT NULL,
    amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    purpose TEXT NOT NULL,
    category VARCHAR(80),
    status ENUM('pending','approved','rejected','disbursed') NOT NULL DEFAULT 'pending',
    receipt_ref VARCHAR(80),
    approved_at DATETIME DEFAULT NULL,
    disbursed_by INT UNSIGNED DEFAULT NULL,
    disbursed_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (disbursed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_pc_status (status),
    INDEX idx_pc_date (date)
) ENGINE=InnoDB;

-- ----- 16. requisitions -----
CREATE TABLE requisitions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    requested_by INT UNSIGNED NOT NULL,
    department VARCHAR(80) NOT NULL,
    date DATE NOT NULL,
    purpose TEXT,
    estimated_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('pending','approved','rejected','fulfilled') NOT NULL DEFAULT 'pending',
    approved_by INT UNSIGNED DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_req_status (status),
    INDEX idx_req_date (date)
) ENGINE=InnoDB;

-- ----- 17. requisition_items -----
CREATE TABLE requisition_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    requisition_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    qty DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) DEFAULT 'piece',
    estimated_cost DECIMAL(15,2) NOT NULL DEFAULT 0,
    estimated_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    notes TEXT,
    FOREIGN KEY (requisition_id) REFERENCES requisitions(id) ON DELETE CASCADE,
    INDEX idx_ri_req (requisition_id)
) ENGINE=InnoDB;

-- ----- 18. proofs_of_payment -----
CREATE TABLE proofs_of_payment (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    type ENUM('incoming','outgoing') NOT NULL DEFAULT 'incoming',
    related_id INT UNSIGNED DEFAULT NULL,
    related_type VARCHAR(50),
    date DATE NOT NULL,
    amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    payment_method ENUM('cash','bank_transfer','mtn_momo','airtel_money','cheque') NOT NULL DEFAULT 'cash',
    reference VARCHAR(100),
    paid_by VARCHAR(150),
    paid_to VARCHAR(150),
    notes TEXT,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_pop_type (type),
    INDEX idx_pop_date (date)
) ENGINE=InnoDB;

-- ----- 19. memos -----
CREATE TABLE memos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    from_user_id INT UNSIGNED NOT NULL,
    to_department VARCHAR(80) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_memos_date (date),
    INDEX idx_memos_priority (priority)
) ENGINE=InnoDB;

-- ----- 20. contracts -----
CREATE TABLE contracts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    party_name VARCHAR(150) NOT NULL,
    party_type ENUM('client','supplier','employee','other') NOT NULL DEFAULT 'client',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    value DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('active','expiring_soon','expired','terminated') NOT NULL DEFAULT 'active',
    file_path VARCHAR(500),
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contracts_status (status),
    INDEX idx_contracts_end (end_date)
) ENGINE=InnoDB;

-- ----- supplier_delivery_notes -----
CREATE TABLE supplier_delivery_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(30) NOT NULL UNIQUE,
    po_id INT UNSIGNED DEFAULT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    delivered_by VARCHAR(100),
    received_by VARCHAR(100),
    status ENUM('pending','received','returned') NOT NULL DEFAULT 'pending',
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_sdn_status (status),
    INDEX idx_sdn_date (date)
) ENGINE=InnoDB;

-- ----- supplier_delivery_note_items -----
CREATE TABLE supplier_delivery_note_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    delivery_note_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    qty DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) DEFAULT 'piece',
    notes TEXT,
    FOREIGN KEY (delivery_note_id) REFERENCES supplier_delivery_notes(id) ON DELETE CASCADE,
    INDEX idx_sdni_dn (delivery_note_id)
) ENGINE=InnoDB;

-- ----- 21. stock_movements -----
CREATE TABLE stock_movements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    material_id INT UNSIGNED NOT NULL,
    type ENUM('in','out','adjustment') NOT NULL,
    qty DECIMAL(10,2) NOT NULL DEFAULT 0,
    reference VARCHAR(150) DEFAULT NULL,
    reference_type VARCHAR(50),
    reference_id INT UNSIGNED DEFAULT NULL,
    notes TEXT,
    created_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_sm_material (material_id),
    INDEX idx_sm_type (type),
    INDEX idx_sm_date (created_at)
) ENGINE=InnoDB;

-- ----- 22. budgets -----
CREATE TABLE budgets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    period_month TINYINT NOT NULL,
    period_year SMALLINT NOT NULL,
    department VARCHAR(80) NOT NULL,
    category VARCHAR(100) NOT NULL,
    budgeted_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    actual_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_budgets_period (period_year, period_month),
    INDEX idx_budgets_dept (department)
) ENGINE=InnoDB;

-- ----- 23. monthly_expenses -----
CREATE TABLE monthly_expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_type ENUM('rent','salaries','lunch','freelancers','electricity','other') NOT NULL,
    description VARCHAR(255),
    amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    period_month TINYINT NOT NULL,
    period_year SMALLINT NOT NULL,
    paid TINYINT(1) NOT NULL DEFAULT 0,
    paid_date DATE DEFAULT NULL,
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_me_period (period_year, period_month),
    INDEX idx_me_type (expense_type)
) ENGINE=InnoDB;

-- ----- 24. system_settings -----
CREATE TABLE system_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    key_name VARCHAR(80) NOT NULL UNIQUE,
    value TEXT,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----- delivery_note_items -----
CREATE TABLE delivery_note_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    delivery_note_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    qty DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit VARCHAR(30) DEFAULT 'piece',
    notes TEXT,
    FOREIGN KEY (delivery_note_id) REFERENCES delivery_notes(id) ON DELETE CASCADE,
    INDEX idx_dni_dn (delivery_note_id)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
