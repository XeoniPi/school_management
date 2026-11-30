-- ============================================================================
--  KMA — Migration 2026_11_07_001 : Accounting (double-entry) & Inventory
--  Engine: InnoDB | Charset: utf8mb4_unicode_ci | MariaDB 10.1+ / MySQL 5.7+
--
--  SAFE BY DESIGN
--   * Creates NEW tables only (CREATE TABLE IF NOT EXISTS).
--   * The old `transactions` table is NOT dropped, altered or emptied.
--     Its rows are COPIED into the new ledger (idempotent — re-running this
--     file never duplicates them).
--   * Seed rows use INSERT IGNORE on unique codes, so re-running is harmless.
--
--  BEFORE RUNNING: take a backup (Admin > Database Backup, or phpMyAdmin Export).
--  ROLLBACK: see database/ACCOUNTING_MODULE.md  (section "Rollback").
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ─────────────────────────────────────────────────────────────────────────────
-- 1. Configuration: account groups, ledger accounts, heads (categories)
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `acc_groups` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id`   INT UNSIGNED NULL,
  `code`        VARCHAR(20)  NOT NULL,
  `name`        VARCHAR(100) NOT NULL,
  `nature`      ENUM('asset','liability','equity','income','expense') NOT NULL,
  `is_system`   TINYINT(1)   NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`  SMALLINT     NOT NULL DEFAULT 0,
  `created_by`  INT UNSIGNED NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_group_code` (`code`),
  KEY `idx_group_parent` (`parent_id`),
  CONSTRAINT `fk_group_parent` FOREIGN KEY (`parent_id`) REFERENCES `acc_groups` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acc_accounts` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`    INT UNSIGNED NOT NULL,
  `code`        VARCHAR(30)  NOT NULL,
  `name`        VARCHAR(100) NOT NULL,
  `system_key`  VARCHAR(40)  NULL,
  `cash_type`   ENUM('cash','bank','mobile') NULL,
  `is_control`  TINYINT(1)   NOT NULL DEFAULT 0,
  `is_system`   TINYINT(1)   NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `description` VARCHAR(255) NULL,
  `created_by`  INT UNSIGNED NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_account_code` (`code`),
  UNIQUE KEY `uq_account_syskey` (`system_key`),
  KEY `idx_account_group` (`group_id`),
  CONSTRAINT `fk_account_group` FOREIGN KEY (`group_id`) REFERENCES `acc_groups` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acc_heads` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `head_kind`   ENUM('fee','income','expense') NOT NULL,
  `code`        VARCHAR(30)  NOT NULL,
  `name`        VARCHAR(100) NOT NULL,
  `account_id`  INT UNSIGNED NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_system`   TINYINT(1)   NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_by`  INT UNSIGNED NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_head_code` (`code`),
  UNIQUE KEY `uq_head_kind_name` (`head_kind`,`name`),
  KEY `idx_head_account` (`account_id`),
  CONSTRAINT `fk_head_account` FOREIGN KEY (`account_id`) REFERENCES `acc_accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acc_settings` (
  `key_name`    VARCHAR(60)  NOT NULL,
  `value`       VARCHAR(255) NULL,
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acc_sequences` (
  `seq_key`     VARCHAR(30)  NOT NULL,
  `seq_year`    SMALLINT UNSIGNED NOT NULL,
  `last_no`     INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`seq_key`,`seq_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acc_audit_log` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NULL,
  `action`      VARCHAR(40)  NOT NULL,
  `entity_type` VARCHAR(40)  NOT NULL,
  `entity_id`   INT UNSIGNED NULL,
  `details`     TEXT NULL,
  `ip_address`  VARCHAR(45)  NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  KEY `idx_audit_time` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- 2. Suppliers (needed by vouchers)
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `inv_suppliers` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150) NOT NULL,
  `phone`       VARCHAR(30)  NULL,
  `email`       VARCHAR(120) NULL,
  `address`     VARCHAR(255) NULL,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_by`  INT UNSIGNED NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- 3. General ledger: vouchers + lines (double entry)
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `acc_vouchers` (
  `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `voucher_no`            VARCHAR(30)  NOT NULL,
  `voucher_type`          ENUM('receipt','payment','journal','fee_invoice','fee_payment','purchase','purchase_payment','purchase_return','stock_issue','stock_sale','stock_adjust','opening_stock','reversal') NOT NULL,
  `voucher_date`          DATE         NOT NULL,
  `narration`             VARCHAR(255) NULL,
  `reference_no`          VARCHAR(60)  NULL,
  `party_type`            ENUM('student','faculty','supplier','other') NOT NULL DEFAULT 'other',
  `student_id`            INT UNSIGNED NULL,
  `faculty_id`            INT UNSIGNED NULL,
  `supplier_id`           INT UNSIGNED NULL,
  `party_name`            VARCHAR(150) NULL,
  `total_amount`          DECIMAL(14,2) NOT NULL,
  `status`                ENUM('posted','reversed') NOT NULL DEFAULT 'posted',
  `reverses_voucher_id`   INT UNSIGNED NULL,
  `reversed_by_voucher_id` INT UNSIGNED NULL,
  `source_type`           VARCHAR(30)  NULL,
  `source_id`             INT UNSIGNED NULL,
  `legacy_transaction_id` INT UNSIGNED NULL,
  `created_by`            INT UNSIGNED NOT NULL,
  `created_at`            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_voucher_no` (`voucher_no`),
  UNIQUE KEY `uq_voucher_reverses` (`reverses_voucher_id`),
  UNIQUE KEY `uq_voucher_legacy` (`legacy_transaction_id`),
  KEY `idx_voucher_date` (`voucher_date`),
  KEY `idx_voucher_type` (`voucher_type`),
  KEY `idx_voucher_student` (`student_id`),
  KEY `idx_voucher_faculty` (`faculty_id`),
  KEY `idx_voucher_supplier` (`supplier_id`),
  KEY `idx_voucher_source` (`source_type`,`source_id`),
  KEY `fk_voucher_user` (`created_by`),
  CONSTRAINT `fk_voucher_student`  FOREIGN KEY (`student_id`)  REFERENCES `admissions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_voucher_faculty`  FOREIGN KEY (`faculty_id`)  REFERENCES `faculty` (`id`)    ON DELETE RESTRICT,
  CONSTRAINT `fk_voucher_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `inv_suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_voucher_user`     FOREIGN KEY (`created_by`)  REFERENCES `admin_users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_voucher_reverses` FOREIGN KEY (`reverses_voucher_id`)    REFERENCES `acc_vouchers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_voucher_revby`    FOREIGN KEY (`reversed_by_voucher_id`) REFERENCES `acc_vouchers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acc_voucher_lines` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `voucher_id`  INT UNSIGNED NOT NULL,
  `line_no`     SMALLINT     NOT NULL DEFAULT 1,
  `account_id`  INT UNSIGNED NOT NULL,
  `head_id`     INT UNSIGNED NULL,
  `head_name`   VARCHAR(100) NULL,
  `debit`       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `credit`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `narration`   VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_line_voucher` (`voucher_id`),
  KEY `idx_line_account` (`account_id`),
  KEY `idx_line_head` (`head_id`),
  CONSTRAINT `fk_line_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_line_account` FOREIGN KEY (`account_id`) REFERENCES `acc_accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_line_head`    FOREIGN KEY (`head_id`)    REFERENCES `acc_heads` (`id`)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- 4. Student fees: invoices, items, payments, allocations
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `fee_invoices` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no`       VARCHAR(30)  NOT NULL,
  `student_id`       INT UNSIGNED NOT NULL,
  `invoice_date`     DATE         NOT NULL,
  `due_date`         DATE         NULL,
  `period_label`     VARCHAR(40)  NULL,
  `subtotal`         DECIMAL(14,2) NOT NULL,
  `discount`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total`            DECIMAL(14,2) NOT NULL,
  `status`           ENUM('open','cancelled') NOT NULL DEFAULT 'open',
  `voucher_id`       INT UNSIGNED NULL,
  `remark`           VARCHAR(255) NULL,
  `idempotency_key`  CHAR(32)     NULL,
  `created_by`       INT UNSIGNED NOT NULL,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_feeinv_no` (`invoice_no`),
  UNIQUE KEY `uq_feeinv_idem` (`idempotency_key`),
  KEY `idx_feeinv_student` (`student_id`),
  KEY `idx_feeinv_date` (`invoice_date`),
  KEY `idx_feeinv_status` (`status`),
  CONSTRAINT `fk_feeinv_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_feeinv_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fee_invoice_items` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`  INT UNSIGNED NOT NULL,
  `head_id`     INT UNSIGNED NOT NULL,
  `head_name`   VARCHAR(100) NOT NULL,
  `description` VARCHAR(150) NULL,
  `amount`      DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_feeitem_head` (`invoice_id`,`head_id`),
  KEY `idx_feeitem_head` (`head_id`),
  CONSTRAINT `fk_feeitem_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `fee_invoices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_feeitem_head`    FOREIGN KEY (`head_id`)    REFERENCES `acc_heads` (`id`)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fee_payments` (
  `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_no`            VARCHAR(30)  NOT NULL,
  `student_id`            INT UNSIGNED NOT NULL,
  `payment_date`          DATE         NOT NULL,
  `account_id`            INT UNSIGNED NOT NULL,
  `amount`                DECIMAL(14,2) NOT NULL,
  `reference_no`          VARCHAR(60)  NULL,
  `remark`                VARCHAR(255) NULL,
  `status`                ENUM('posted','reversed') NOT NULL DEFAULT 'posted',
  `voucher_id`            INT UNSIGNED NULL,
  `reversal_voucher_id`   INT UNSIGNED NULL,
  `idempotency_key`       CHAR(32)     NULL,
  `created_by`            INT UNSIGNED NOT NULL,
  `created_at`            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_feepay_no` (`receipt_no`),
  UNIQUE KEY `uq_feepay_idem` (`idempotency_key`),
  KEY `idx_feepay_student` (`student_id`),
  KEY `idx_feepay_date` (`payment_date`),
  KEY `fk_feepay_account` (`account_id`),
  CONSTRAINT `fk_feepay_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_feepay_account` FOREIGN KEY (`account_id`) REFERENCES `acc_accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_feepay_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fee_payment_allocations` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_id`  INT UNSIGNED NOT NULL,
  `invoice_id`  INT UNSIGNED NOT NULL,
  `amount`      DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_alloc` (`payment_id`,`invoice_id`),
  KEY `idx_alloc_invoice` (`invoice_id`),
  CONSTRAINT `fk_alloc_payment` FOREIGN KEY (`payment_id`) REFERENCES `fee_payments` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_alloc_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `fee_invoices` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- 5. Inventory: categories, items, documents, stock movements
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `inv_categories` (
  `id`                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`                    VARCHAR(30)  NOT NULL,
  `name`                    VARCHAR(100) NOT NULL,
  `item_type`               ENUM('consumable','resale','fixed_asset') NOT NULL DEFAULT 'consumable',
  `inventory_account_id`    INT UNSIGNED NOT NULL,
  `default_expense_head_id` INT UNSIGNED NULL,
  `default_income_head_id`  INT UNSIGNED NULL,
  `description`             VARCHAR(255) NULL,
  `is_active`               TINYINT(1)   NOT NULL DEFAULT 1,
  `created_by`              INT UNSIGNED NULL,
  `created_at`              TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`              TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invcat_code` (`code`),
  UNIQUE KEY `uq_invcat_name` (`name`),
  KEY `fk_invcat_account` (`inventory_account_id`),
  KEY `fk_invcat_exp` (`default_expense_head_id`),
  KEY `fk_invcat_inc` (`default_income_head_id`),
  CONSTRAINT `fk_invcat_account` FOREIGN KEY (`inventory_account_id`)    REFERENCES `acc_accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_invcat_exp`     FOREIGN KEY (`default_expense_head_id`) REFERENCES `acc_heads` (`id`)    ON DELETE RESTRICT,
  CONSTRAINT `fk_invcat_inc`     FOREIGN KEY (`default_income_head_id`)  REFERENCES `acc_heads` (`id`)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inv_items` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `sku`         VARCHAR(40)  NOT NULL,
  `name`        VARCHAR(150) NOT NULL,
  `unit`        VARCHAR(20)  NOT NULL DEFAULT 'pcs',
  `min_stock`   DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `sale_price`  DECIMAL(14,2) NULL,
  `qty_on_hand` DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `stock_value` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `description` VARCHAR(255) NULL,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_by`  INT UNSIGNED NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_item_sku` (`sku`),
  KEY `idx_item_category` (`category_id`),
  KEY `idx_item_name` (`name`),
  CONSTRAINT `fk_item_category` FOREIGN KEY (`category_id`) REFERENCES `inv_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inv_documents` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doc_no`              VARCHAR(30)  NOT NULL,
  `doc_type`            ENUM('purchase','purchase_return','issue','sale','adjustment','opening_stock') NOT NULL,
  `doc_date`            DATE         NOT NULL,
  `supplier_id`         INT UNSIGNED NULL,
  `student_id`          INT UNSIGNED NULL,
  `party_name`          VARCHAR(150) NULL,
  `ref_doc_id`          INT UNSIGNED NULL,
  `reference_no`        VARCHAR(60)  NULL,
  `head_id`             INT UNSIGNED NULL,
  `account_id`          INT UNSIGNED NULL,
  `paid_amount`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_amount`        DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `reason`              VARCHAR(255) NULL,
  `status`              ENUM('posted','reversed') NOT NULL DEFAULT 'posted',
  `voucher_id`          INT UNSIGNED NULL,
  `reversal_voucher_id` INT UNSIGNED NULL,
  `idempotency_key`     CHAR(32)     NULL,
  `created_by`          INT UNSIGNED NOT NULL,
  `created_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invdoc_no` (`doc_no`),
  UNIQUE KEY `uq_invdoc_idem` (`idempotency_key`),
  KEY `idx_invdoc_type_date` (`doc_type`,`doc_date`),
  KEY `idx_invdoc_supplier` (`supplier_id`),
  KEY `idx_invdoc_ref` (`ref_doc_id`),
  KEY `fk_invdoc_student` (`student_id`),
  KEY `fk_invdoc_head` (`head_id`),
  KEY `fk_invdoc_account` (`account_id`),
  KEY `fk_invdoc_voucher` (`voucher_id`),
  CONSTRAINT `fk_invdoc_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `inv_suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_invdoc_student`  FOREIGN KEY (`student_id`)  REFERENCES `admissions` (`id`)    ON DELETE RESTRICT,
  CONSTRAINT `fk_invdoc_ref`      FOREIGN KEY (`ref_doc_id`)  REFERENCES `inv_documents` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_invdoc_head`     FOREIGN KEY (`head_id`)     REFERENCES `acc_heads` (`id`)      ON DELETE RESTRICT,
  CONSTRAINT `fk_invdoc_account`  FOREIGN KEY (`account_id`)  REFERENCES `acc_accounts` (`id`)   ON DELETE RESTRICT,
  CONSTRAINT `fk_invdoc_voucher`  FOREIGN KEY (`voucher_id`)  REFERENCES `acc_vouchers` (`id`)   ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inv_document_items` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doc_id`          INT UNSIGNED NOT NULL,
  `item_id`         INT UNSIGNED NOT NULL,
  `qty`             DECIMAL(14,3) NOT NULL,
  `unit_cost`       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `line_total`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `sale_unit_price` DECIMAL(14,2) NULL,
  `sale_total`      DECIMAL(14,2) NULL,
  `ref_item_id`     INT UNSIGNED NULL,
  `system_qty`      DECIMAL(14,3) NULL,
  `counted_qty`     DECIMAL(14,3) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_docitem_doc` (`doc_id`),
  KEY `idx_docitem_item` (`item_id`),
  KEY `idx_docitem_ref` (`ref_item_id`),
  CONSTRAINT `fk_docitem_doc`  FOREIGN KEY (`doc_id`)  REFERENCES `inv_documents` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_docitem_item` FOREIGN KEY (`item_id`) REFERENCES `inv_items` (`id`)     ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inv_stock_movements` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id`        INT UNSIGNED NOT NULL,
  `doc_id`         INT UNSIGNED NOT NULL,
  `movement_type`  ENUM('purchase','purchase_return','issue','sale','adjustment','opening','reversal') NOT NULL,
  `movement_date`  DATE         NOT NULL,
  `qty_change`     DECIMAL(14,3) NOT NULL,
  `value_change`   DECIMAL(14,2) NOT NULL,
  `qty_after`      DECIMAL(14,3) NOT NULL,
  `value_after`    DECIMAL(14,2) NOT NULL,
  `voucher_id`     INT UNSIGNED NULL,
  `note`           VARCHAR(255) NULL,
  `created_by`     INT UNSIGNED NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mov_item` (`item_id`,`id`),
  KEY `idx_mov_doc` (`doc_id`),
  KEY `idx_mov_date` (`movement_date`),
  CONSTRAINT `fk_mov_item` FOREIGN KEY (`item_id`) REFERENCES `inv_items` (`id`)     ON DELETE RESTRICT,
  CONSTRAINT `fk_mov_doc`  FOREIGN KEY (`doc_id`)  REFERENCES `inv_documents` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ─────────────────────────────────────────────────────────────────────────────
-- 6. Seed data (all editable from Accounts > Configuration; nothing is hard-wired
--    in PHP except the SYSTEM accounts the engine needs, found via system_key)
-- ─────────────────────────────────────────────────────────────────────────────
INSERT IGNORE INTO `acc_groups` (`code`,`name`,`nature`,`is_system`,`sort_order`) VALUES
('1000','Current Assets','asset',1,10),
('1100','Fixed Assets','asset',1,20),
('2000','Current Liabilities','liability',1,30),
('3000','Capital & Reserves','equity',1,40),
('4000','Operating Income','income',1,50),
('5000','Operating Expenses','expense',1,60);

INSERT IGNORE INTO `acc_accounts` (`group_id`,`code`,`name`,`system_key`,`cash_type`,`is_control`,`is_system`)
SELECT g.id, s.code, s.name, s.system_key, s.cash_type, s.is_control, s.is_system
FROM (
  SELECT '1000' AS gcode, '1001' AS code, 'Cash in Hand' AS name, 'cash' AS system_key, 'cash' AS cash_type, 0 AS is_control, 1 AS is_system
  UNION ALL SELECT '1000','1002','Bank Account',NULL,'bank',0,0
  UNION ALL SELECT '1000','1003','Mobile Banking (bKash / Nagad)',NULL,'mobile',0,0
  UNION ALL SELECT '1000','1101','Student Fee Receivable','student_receivable',NULL,1,1
  UNION ALL SELECT '1000','1201','Inventory - Stock in Hand','inventory_stock',NULL,1,1
  UNION ALL SELECT '1100','1301','Fixed Assets (Furniture & Equipment)','fixed_assets',NULL,1,1
  UNION ALL SELECT '2000','2001','Accounts Payable (Suppliers)','supplier_payable',NULL,1,1
  UNION ALL SELECT '3000','3001','Opening Balance Equity','opening_equity',NULL,0,1
  UNION ALL SELECT '4000','4001','Admission Fee Income',NULL,NULL,0,0
  UNION ALL SELECT '4000','4002','Monthly Fee Income',NULL,NULL,0,0
  UNION ALL SELECT '4000','4003','Exam Fee Income',NULL,NULL,0,0
  UNION ALL SELECT '4000','4004','Donation Income',NULL,NULL,0,0
  UNION ALL SELECT '4000','4005','Other Income',NULL,NULL,0,0
  UNION ALL SELECT '4000','4006','Sales Income (Books & Items)',NULL,NULL,0,0
  UNION ALL SELECT '5000','5001','Salary Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5002','Bonus Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5003','Utilities Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5004','Electric Bill Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5005','Internet Bill Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5006','Office Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5007','Event Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5008','Meeting Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5009','Other Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5010','Stock Consumption Expense',NULL,NULL,0,0
  UNION ALL SELECT '5000','5100','Fee Discounts & Waivers','fee_discount',NULL,0,1
  UNION ALL SELECT '5000','5101','Stock Adjustment (Gain / Loss)','stock_adjustment',NULL,0,1
  UNION ALL SELECT '5000','5102','Cost of Goods Sold','cogs',NULL,0,1
) s
JOIN `acc_groups` g ON g.code = s.gcode;

INSERT IGNORE INTO `acc_heads` (`head_kind`,`code`,`name`,`account_id`,`description`)
SELECT s.kind, s.code, s.name, a.id, s.descr
FROM (
  SELECT 'fee' AS kind, 'ADM-FEE' AS code, 'Admission Fee' AS name, '4001' AS acode, 'One-time admission fee' AS descr
  UNION ALL SELECT 'fee','MON-FEE','Monthly Fee','4002','Monthly tuition fee'
  UNION ALL SELECT 'fee','EXAM-FEE','Exam Fee','4003','Examination fee'
  UNION ALL SELECT 'income','DONATION','Donation','4004',NULL
  UNION ALL SELECT 'income','OTHER-INC','Other Income','4005',NULL
  UNION ALL SELECT 'income','SALES','Sales (Books & Items)','4006','Sale of resale stock items'
  UNION ALL SELECT 'expense','SALARY','Salary','5001',NULL
  UNION ALL SELECT 'expense','BONUS','Bonus','5002',NULL
  UNION ALL SELECT 'expense','UTILITIES','Utilities','5003',NULL
  UNION ALL SELECT 'expense','ELECTRIC','Electric Bill','5004',NULL
  UNION ALL SELECT 'expense','INTERNET','Internet Bill','5005',NULL
  UNION ALL SELECT 'expense','OFFICE','Office Expense','5006',NULL
  UNION ALL SELECT 'expense','EVENT','Event','5007',NULL
  UNION ALL SELECT 'expense','MEETING','Meeting','5008',NULL
  UNION ALL SELECT 'expense','OTHER-EXP','Other Expense','5009',NULL
  UNION ALL SELECT 'expense','STOCK-USE','Stock Consumption','5010','Used when stock is issued for use'
) s
JOIN `acc_accounts` a ON a.code = s.acode;

INSERT IGNORE INTO `inv_categories` (`code`,`name`,`item_type`,`inventory_account_id`,`default_expense_head_id`,`default_income_head_id`)
SELECT s.code, s.name, s.item_type, acc.id,
       (SELECT h.id FROM acc_heads h WHERE h.code = s.exp_head),
       (SELECT h2.id FROM acc_heads h2 WHERE h2.code = s.inc_head)
FROM (
  SELECT 'STATIONERY' AS code, 'Stationery' AS name, 'consumable' AS item_type, '1201' AS acode, 'STOCK-USE' AS exp_head, NULL AS inc_head
  UNION ALL SELECT 'BOOKS','Books','resale','1201','STOCK-USE','SALES'
  UNION ALL SELECT 'FURNITURE','Furniture','fixed_asset','1301',NULL,NULL
  UNION ALL SELECT 'COMPUTER','Computer Equipment','fixed_asset','1301',NULL,NULL
  UNION ALL SELECT 'ELECTRONICS','Electronics','fixed_asset','1301',NULL,NULL
) s
JOIN `acc_accounts` acc ON acc.code = s.acode;

INSERT IGNORE INTO `acc_settings` (`key_name`,`value`) VALUES ('lock_date', '');

-- ─────────────────────────────────────────────────────────────────────────────
-- 7. Copy legacy single-entry `transactions` into the double-entry ledger
--    (idempotent: guarded by acc_vouchers.legacy_transaction_id UNIQUE)
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `acc_vouchers`
  (`voucher_no`,`voucher_type`,`voucher_date`,`narration`,`party_type`,`student_id`,`faculty_id`,`party_name`,
   `total_amount`,`status`,`source_type`,`source_id`,`legacy_transaction_id`,`created_by`,`created_at`)
SELECT COALESCE(t.invoice_no, CONCAT('LEG-', t.id)),
       IF(t.type = 'income', 'receipt', 'payment'),
       t.transaction_date, t.remark, t.party_type, t.student_id, t.faculty_id, t.party_name,
       t.amount, 'posted', 'legacy', t.id, t.id, t.created_by, t.created_at
FROM `transactions` t
WHERE NOT EXISTS (SELECT 1 FROM `acc_vouchers` v WHERE v.legacy_transaction_id = t.id);

-- cash / bank / mobile side
INSERT INTO `acc_voucher_lines` (`voucher_id`,`line_no`,`account_id`,`head_id`,`head_name`,`debit`,`credit`,`narration`)
SELECT v.id, 1, cash.id, NULL, NULL,
       IF(t.type = 'income', t.amount, 0), IF(t.type = 'income', 0, t.amount), NULL
FROM `acc_vouchers` v
JOIN `transactions` t ON t.id = v.legacy_transaction_id
JOIN `acc_accounts` cash ON cash.code = CASE
        WHEN t.payment_method IN ('bank','cheque')  THEN '1002'
        WHEN t.payment_method IN ('bkash','nagad')  THEN '1003'
        ELSE '1001' END
WHERE NOT EXISTS (SELECT 1 FROM `acc_voucher_lines` l WHERE l.voucher_id = v.id);

-- income / expense head side
INSERT INTO `acc_voucher_lines` (`voucher_id`,`line_no`,`account_id`,`head_id`,`head_name`,`debit`,`credit`,`narration`)
SELECT v.id, 2, h.account_id, h.id, h.name,
       IF(t.type = 'income', 0, t.amount), IF(t.type = 'income', t.amount, 0), NULL
FROM `acc_vouchers` v
JOIN `transactions` t ON t.id = v.legacy_transaction_id
JOIN `acc_heads` h ON h.code = CASE t.category
        WHEN 'admission_fee'  THEN 'ADM-FEE'
        WHEN 'monthly_fee'    THEN 'MON-FEE'
        WHEN 'exam_fee'       THEN 'EXAM-FEE'
        WHEN 'donation'       THEN 'DONATION'
        WHEN 'salary'         THEN 'SALARY'
        WHEN 'bonus'          THEN 'BONUS'
        WHEN 'utilities'      THEN 'UTILITIES'
        WHEN 'electric_bill'  THEN 'ELECTRIC'
        WHEN 'internet_bill'  THEN 'INTERNET'
        WHEN 'office_expense' THEN 'OFFICE'
        WHEN 'event'          THEN 'EVENT'
        WHEN 'meeting'        THEN 'MEETING'
        ELSE IF(t.type = 'income', 'OTHER-INC', 'OTHER-EXP') END
WHERE (SELECT COUNT(*) FROM `acc_voucher_lines` l WHERE l.voucher_id = v.id) = 1;

INSERT INTO `acc_settings` (`key_name`,`value`) VALUES ('schema_version','2026_11_07_001')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- ─────────────────────────────────────────────────────────────────────────────
-- 8. Post-migration sanity checks (run manually; both must return 0)
--    SELECT COUNT(*) FROM acc_vouchers v
--      WHERE (SELECT COALESCE(SUM(debit),0)  FROM acc_voucher_lines WHERE voucher_id=v.id)
--         <> (SELECT COALESCE(SUM(credit),0) FROM acc_voucher_lines WHERE voucher_id=v.id);
--    SELECT COUNT(*) FROM transactions t
--      WHERE NOT EXISTS (SELECT 1 FROM acc_vouchers v WHERE v.legacy_transaction_id=t.id);
-- ============================================================================
