-- SIA MBR - MySQL 8.0+
-- Basis: Master Data dan Siklus Pengeluaran SIA MBR
-- Jalankan: mysql -u root -p < sia_mbr.sql
CREATE DATABASE IF NOT EXISTS sia_mbr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sia_mbr;

CREATE TABLE roles (
  role_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE employees (
  employee_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_code VARCHAR(30) NOT NULL UNIQUE,
  employee_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30), email VARCHAR(120), position_name VARCHAR(80),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id BIGINT UNSIGNED UNIQUE,
  role_id BIGINT UNSIGNED NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  last_login DATETIME,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_employee FOREIGN KEY (employee_id) REFERENCES employees(employee_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB;

CREATE TABLE customers (
  customer_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_code VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  customer_type VARCHAR(40),
  phone VARCHAR(30), email VARCHAR(120),
  credit_limit DECIMAL(18,2) NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  address TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  supplier_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_code VARCHAR(30) NOT NULL UNIQUE,
  supplier_name VARCHAR(120) NOT NULL,
  supplier_type VARCHAR(60),
  contact_person VARCHAR(120), phone VARCHAR(30), email VARCHAR(120), address TEXT,
  payment_term_days INT NOT NULL DEFAULT 0,
  bank_name VARCHAR(100), bank_account_no VARCHAR(60), bank_account_name VARCHAR(120),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE items (
  item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_code VARCHAR(30) NOT NULL UNIQUE,
  item_name VARCHAR(120) NOT NULL,
  item_type ENUM('BAHAN_BAKU','BARANG_JADI','PENOLONG','LAINNYA') NOT NULL,
  unit VARCHAR(20) NOT NULL,
  standard_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(18,2) NOT NULL DEFAULT 0,
  min_stock DECIMAL(18,3) NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE inventory_movements (
  movement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  movement_type VARCHAR(40) NOT NULL,
  reference_type VARCHAR(40),
  reference_id BIGINT UNSIGNED,
  quantity_in DECIMAL(18,3) NOT NULL DEFAULT 0,
  quantity_out DECIMAL(18,3) NOT NULL DEFAULT 0,
  unit_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  movement_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notes TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inventory_movement_item FOREIGN KEY (item_id) REFERENCES items(item_id),
  CHECK (quantity_in >= 0),
  CHECK (quantity_out >= 0)
) ENGINE=InnoDB;

CREATE TABLE chart_of_accounts (
  account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_code VARCHAR(30) NOT NULL UNIQUE,
  account_name VARCHAR(120) NOT NULL,
  account_type ENUM('ASET','LIABILITAS','EKUITAS','PENDAPATAN','BEBAN') NOT NULL,
  normal_balance ENUM('DEBIT','KREDIT') NOT NULL,
  parent_account_id BIGINT UNSIGNED,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT fk_coa_parent FOREIGN KEY (parent_account_id) REFERENCES chart_of_accounts(account_id)
) ENGINE=InnoDB;

CREATE TABLE bank_accounts (
  bank_account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_name VARCHAR(100) NOT NULL,
  bank_name VARCHAR(100) NOT NULL,
  account_number VARCHAR(60) NOT NULL UNIQUE,
  account_holder VARCHAR(120) NOT NULL,
  coa_account_id BIGINT UNSIGNED,
  current_balance DECIMAL(18,2) NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT fk_bank_coa FOREIGN KEY (coa_account_id) REFERENCES chart_of_accounts(account_id)
) ENGINE=InnoDB;

-- Siklus Pengeluaran
CREATE TABLE purchase_requisitions (
  pr_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pr_number VARCHAR(40) NOT NULL UNIQUE,
  request_date DATE NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  department VARCHAR(80), purpose TEXT,
  status ENUM('DRAFT','DIAJUKAN','DISETUJUI','DITOLAK','DIPROSES','SELESAI') NOT NULL DEFAULT 'DRAFT',
  approved_by BIGINT UNSIGNED,
  approved_at DATETIME,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (requested_by) REFERENCES employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE purchase_requisition_details (
  pr_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pr_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  needed_date DATE,
  notes VARCHAR(255),
  FOREIGN KEY (pr_id) REFERENCES purchase_requisitions(pr_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES items(item_id),
  CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE purchase_orders (
  po_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_number VARCHAR(40) NOT NULL UNIQUE,
  pr_id BIGINT UNSIGNED,
  supplier_id BIGINT UNSIGNED NOT NULL,
  order_date DATE NOT NULL,
  expected_date DATE,
  status ENUM('DRAFT','MENUNGGU_APPROVAL','DISETUJUI','DIKIRIM','SEBAGIAN_DITERIMA','SELESAI','DIBATALKAN') NOT NULL DEFAULT 'DRAFT',
  subtotal DECIMAL(18,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED,
  approved_at DATETIME,
  notes TEXT,
  FOREIGN KEY (pr_id) REFERENCES purchase_requisitions(pr_id),
  FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
  FOREIGN KEY (created_by) REFERENCES employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE purchase_order_details (
  po_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  received_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (po_id) REFERENCES purchase_orders(po_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES items(item_id),
  CHECK (quantity > 0), CHECK (unit_price >= 0)
) ENGINE=InnoDB;

CREATE TABLE goods_receipts (
  receipt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_number VARCHAR(40) NOT NULL UNIQUE,
  po_id BIGINT UNSIGNED NOT NULL,
  receipt_date DATE NOT NULL,
  received_by BIGINT UNSIGNED NOT NULL,
  delivery_note_no VARCHAR(60),
  status ENUM('DRAFT','MENUNGGU_QC','DITERIMA','DITERIMA_SEBAGIAN','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  notes TEXT,
  FOREIGN KEY (po_id) REFERENCES purchase_orders(po_id),
  FOREIGN KEY (received_by) REFERENCES employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE goods_receipt_details (
  receipt_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_id BIGINT UNSIGNED NOT NULL,
  po_detail_id BIGINT UNSIGNED NOT NULL,
  quantity_received DECIMAL(18,3) NOT NULL,
  quantity_accepted DECIMAL(18,3) NOT NULL DEFAULT 0,
  quantity_rejected DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (receipt_id) REFERENCES goods_receipts(receipt_id) ON DELETE CASCADE,
  FOREIGN KEY (po_detail_id) REFERENCES purchase_order_details(po_detail_id),
  CHECK (quantity_received >= 0), CHECK (quantity_accepted >= 0), CHECK (quantity_rejected >= 0)
) ENGINE=InnoDB;

CREATE TABLE quality_inspections (
  inspection_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_detail_id BIGINT UNSIGNED NOT NULL,
  inspection_date DATETIME NOT NULL,
  inspected_by BIGINT UNSIGNED NOT NULL,
  result ENUM('LOLOS','GAGAL','LOLOS_SEBAGIAN') NOT NULL,
  accepted_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  rejected_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (receipt_detail_id) REFERENCES goods_receipt_details(receipt_detail_id) ON DELETE CASCADE,
  FOREIGN KEY (inspected_by) REFERENCES employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE supplier_invoices (
  invoice_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(40) NOT NULL UNIQUE,
  supplier_invoice_no VARCHAR(60) NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  po_id BIGINT UNSIGNED NOT NULL,
  invoice_date DATE NOT NULL,
  due_date DATE NOT NULL,
  subtotal DECIMAL(18,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  outstanding_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  status ENUM('DRAFT','MENUNGGU_MATCHING','TERVERIFIKASI','SEBAGIAN_DIBAYAR','LUNAS','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  created_by BIGINT UNSIGNED NOT NULL,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
  FOREIGN KEY (po_id) REFERENCES purchase_orders(po_id),
  FOREIGN KEY (created_by) REFERENCES employees(employee_id),
  UNIQUE KEY uq_supplier_invoice (supplier_id, supplier_invoice_no)
) ENGINE=InnoDB;

CREATE TABLE invoice_details (
  invoice_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  po_detail_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES supplier_invoices(invoice_id) ON DELETE CASCADE,
  FOREIGN KEY (po_detail_id) REFERENCES purchase_order_details(po_detail_id)
) ENGINE=InnoDB;

CREATE TABLE three_way_matchings (
  matching_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  po_id BIGINT UNSIGNED NOT NULL,
  receipt_id BIGINT UNSIGNED NOT NULL,
  matched_by BIGINT UNSIGNED NOT NULL,
  matched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  result ENUM('COCOK','TIDAK_COCOK','PERLU_REVIEW') NOT NULL,
  difference_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (invoice_id) REFERENCES supplier_invoices(invoice_id),
  FOREIGN KEY (po_id) REFERENCES purchase_orders(po_id),
  FOREIGN KEY (receipt_id) REFERENCES goods_receipts(receipt_id),
  FOREIGN KEY (matched_by) REFERENCES employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE payable_payments (
  payment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_number VARCHAR(40) NOT NULL UNIQUE,
  invoice_id BIGINT UNSIGNED NOT NULL,
  bank_account_id BIGINT UNSIGNED NOT NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  payment_method ENUM('TRANSFER','TUNAI','GIRO','LAINNYA') NOT NULL,
  reference_no VARCHAR(80), status ENUM('DRAFT','MENUNGGU_APPROVAL','DISETUJUI','DIBAYAR','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  created_by BIGINT UNSIGNED NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES supplier_invoices(invoice_id),
  FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(bank_account_id),
  FOREIGN KEY (created_by) REFERENCES employees(employee_id),
  CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE payment_approvals (
  approval_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  approver_id BIGINT UNSIGNED NOT NULL,
  decision ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
  decision_at DATETIME,
  notes TEXT,
  FOREIGN KEY (payment_id) REFERENCES payable_payments(payment_id) ON DELETE CASCADE,
  FOREIGN KEY (approver_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB;

-- Seed role awal (akun pengguna dibuat melalui proses administrasi; password wajib di-hash aplikasi)
INSERT IGNORE INTO roles(role_name, description) VALUES
('ADMIN_MASTER_DATA','Mengelola data referensi'),
('STAFF_KASIR','Mengelola transaksi pembayaran'),
('STAFF_AKUNTANSI','Mengelola transaksi akuntansi dan pembelian');
