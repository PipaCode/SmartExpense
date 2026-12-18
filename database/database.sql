-- =====================================================================
-- SmartExpense — Gestão Inteligente de Despesas
-- Esquema de base de dados MySQL 8+
-- Charset: utf8mb4 | Engine: InnoDB | Colação: utf8mb4_unicode_ci
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO';

CREATE DATABASE IF NOT EXISTS `smart_expense`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `smart_expense`;

-- ---------------------------------------------------------------------
-- Utilizadores
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`              VARCHAR(120)  NOT NULL,
    `username`          VARCHAR(60)   NOT NULL,
    `email`             VARCHAR(180)  NOT NULL,
    `password_hash`     VARCHAR(255)  NOT NULL,
    `phone`             VARCHAR(30)   DEFAULT NULL,
    `avatar`            VARCHAR(255)  DEFAULT NULL,
    `department_id`     INT UNSIGNED  DEFAULT NULL,
    `status`            ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
    `failed_attempts`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until`      DATETIME      DEFAULT NULL,
    `last_login_at`     DATETIME      DEFAULT NULL,
    `last_login_ip`     VARCHAR(45)   DEFAULT NULL,
    `remember_token`    VARCHAR(120)  DEFAULT NULL,
    `email_verified_at` DATETIME      DEFAULT NULL,
    `created_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_department` (`department_id`),
    KEY `idx_users_status` (`status`),
    CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`)
        REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Perfis (roles) e permissões — RBAC
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(80)  NOT NULL,
    `slug`        VARCHAR(80)  NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `is_system`   TINYINT(1)   NOT NULL DEFAULT 0,
    `level`       TINYINT UNSIGNED NOT NULL DEFAULT 10,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(120) NOT NULL,
    `slug`        VARCHAR(120) NOT NULL,
    `module`      VARCHAR(60)  NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permissions_slug` (`slug`),
    KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
    `role_id`       INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`)
        REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`)
        REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `user_roles`;
CREATE TABLE `user_roles` (
    `user_id`    INT UNSIGNED NOT NULL,
    `role_id`    INT UNSIGNED NOT NULL,
    `assigned_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `role_id`),
    CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`)
        REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Estrutura organizacional
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(120) NOT NULL,
    `code`        VARCHAR(30)  NOT NULL,
    `parent_id`   INT UNSIGNED DEFAULT NULL,
    `manager_id`  INT UNSIGNED DEFAULT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_departments_code` (`code`),
    KEY `idx_departments_parent` (`parent_id`),
    KEY `idx_departments_manager` (`manager_id`),
    CONSTRAINT `fk_departments_parent` FOREIGN KEY (`parent_id`)
        REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_departments_manager` FOREIGN KEY (`manager_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cost_centers`;
CREATE TABLE `cost_centers` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(120) NOT NULL,
    `code`          VARCHAR(30)  NOT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `manager_id`    INT UNSIGNED DEFAULT NULL,
    `budget_limit`  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cost_centers_code` (`code`),
    KEY `idx_cc_department` (`department_id`),
    CONSTRAINT `fk_cc_department` FOREIGN KEY (`department_id`)
        REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_cc_manager` FOREIGN KEY (`manager_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Categorias e subcategorias
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(120) NOT NULL,
    `color`       VARCHAR(9)   NOT NULL DEFAULT '#2563EB',
    `icon`        VARCHAR(60)  NOT NULL DEFAULT 'wallet',
    `description` VARCHAR(255) DEFAULT NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subcategories`;
CREATE TABLE `subcategories` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `name`        VARCHAR(120) NOT NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_subcategories_category` (`category_id`),
    CONSTRAINT `fk_subcategories_category` FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Fornecedores
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(160) NOT NULL,
    `nif`           VARCHAR(30)  DEFAULT NULL,
    `contact_name`  VARCHAR(120) DEFAULT NULL,
    `phone`         VARCHAR(30)  DEFAULT NULL,
    `email`         VARCHAR(180) DEFAULT NULL,
    `address`       VARCHAR(255) DEFAULT NULL,
    `service_type`  VARCHAR(120) DEFAULT NULL,
    `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_suppliers_nif` (`nif`),
    KEY `idx_suppliers_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Moedas e métodos de pagamento
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `currencies`;
CREATE TABLE `currencies` (
    `code`      VARCHAR(3)   NOT NULL,
    `name`      VARCHAR(80)  NOT NULL,
    `symbol`    VARCHAR(8)   NOT NULL,
    `exchange_to_aoa` DECIMAL(15,6) NOT NULL DEFAULT 1.000000,
    `is_default` TINYINT(1)  NOT NULL DEFAULT 0,
    PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payment_methods`;
CREATE TABLE `payment_methods` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`      VARCHAR(80)  NOT NULL,
    `status`    ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payment_methods_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Despesas
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`           VARCHAR(30)  NOT NULL,
    `description`    VARCHAR(255) NOT NULL,
    `category_id`    INT UNSIGNED DEFAULT NULL,
    `subcategory_id` INT UNSIGNED DEFAULT NULL,
    `amount`         DECIMAL(15,2) NOT NULL,
    `currency`       VARCHAR(3)   NOT NULL DEFAULT 'AOA',
    `exchange_rate`  DECIMAL(15,6) NOT NULL DEFAULT 1.000000,
    `amount_aoa`     DECIMAL(15,2) NOT NULL,
    `expense_date`   DATE         NOT NULL,
    `department_id`  INT UNSIGNED DEFAULT NULL,
    `cost_center_id` INT UNSIGNED DEFAULT NULL,
    `user_id`        INT UNSIGNED NOT NULL,
    `payment_method_id` INT UNSIGNED DEFAULT NULL,
    `supplier_id`    INT UNSIGNED DEFAULT NULL,
    `invoice_number` VARCHAR(80)  DEFAULT NULL,
    `notes`          TEXT         DEFAULT NULL,
    `status`         ENUM('rascunho','submetida','pendente','aprovada','rejeitada','paga','cancelada')
                        NOT NULL DEFAULT 'rascunho',
    `submitted_at`   DATETIME     DEFAULT NULL,
    `approved_at`    DATETIME     DEFAULT NULL,
    `paid_at`        DATETIME     DEFAULT NULL,
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_expenses_code` (`code`),
    KEY `idx_expenses_status` (`status`),
    KEY `idx_expenses_date` (`expense_date`),
    KEY `idx_expenses_category` (`category_id`),
    KEY `idx_expenses_department` (`department_id`),
    KEY `idx_expenses_cost_center` (`cost_center_id`),
    KEY `idx_expenses_user` (`user_id`),
    KEY `idx_expenses_supplier` (`supplier_id`),
    CONSTRAINT `fk_expenses_category` FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_expenses_subcategory` FOREIGN KEY (`subcategory_id`)
        REFERENCES `subcategories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_expenses_department` FOREIGN KEY (`department_id`)
        REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_expenses_cost_center` FOREIGN KEY (`cost_center_id`)
        REFERENCES `cost_centers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_expenses_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_expenses_payment_method` FOREIGN KEY (`payment_method_id`)
        REFERENCES `payment_methods` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_expenses_supplier` FOREIGN KEY (`supplier_id`)
        REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `expense_attachments`;
CREATE TABLE `expense_attachments` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `expense_id`    INT UNSIGNED NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `stored_name`   VARCHAR(255) NOT NULL,
    `mime_type`     VARCHAR(120) NOT NULL,
    `size_bytes`    INT UNSIGNED NOT NULL DEFAULT 0,
    `uploaded_by`   INT UNSIGNED DEFAULT NULL,
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_attachments_expense` (`expense_id`),
    CONSTRAINT `fk_attachments_expense` FOREIGN KEY (`expense_id`)
        REFERENCES `expenses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_attachments_user` FOREIGN KEY (`uploaded_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `expense_approvals`;
CREATE TABLE `expense_approvals` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `expense_id`  INT UNSIGNED NOT NULL,
    `level`       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `approver_id` INT UNSIGNED DEFAULT NULL,
    `decision`    ENUM('aprovada','rejeitada','pendente') NOT NULL DEFAULT 'pendente',
    `reason`      VARCHAR(500) DEFAULT NULL,
    `decided_at`  DATETIME     DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_approvals_expense` (`expense_id`),
    KEY `idx_approvals_approver` (`approver_id`),
    CONSTRAINT `fk_approvals_expense` FOREIGN KEY (`expense_id`)
        REFERENCES `expenses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_approvals_approver` FOREIGN KEY (`approver_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Receitas
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `incomes`;
CREATE TABLE `incomes` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`         VARCHAR(30)  NOT NULL,
    `description`  VARCHAR(255) NOT NULL,
    `category_id`  INT UNSIGNED DEFAULT NULL,
    `amount`       DECIMAL(15,2) NOT NULL,
    `currency`     VARCHAR(3)   NOT NULL DEFAULT 'AOA',
    `amount_aoa`   DECIMAL(15,2) NOT NULL,
    `income_date`  DATE         NOT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `user_id`      INT UNSIGNED NOT NULL,
    `source`       VARCHAR(160) DEFAULT NULL,
    `notes`        TEXT         DEFAULT NULL,
    `status`       ENUM('registada','cancelada') NOT NULL DEFAULT 'registada',
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_incomes_code` (`code`),
    KEY `idx_incomes_date` (`income_date`),
    KEY `idx_incomes_department` (`department_id`),
    CONSTRAINT `fk_incomes_department` FOREIGN KEY (`department_id`)
        REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_incomes_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Orçamentos
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `budgets`;
CREATE TABLE `budgets` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`           VARCHAR(160) NOT NULL,
    `period_type`    ENUM('mensal','anual') NOT NULL DEFAULT 'mensal',
    `year`           SMALLINT UNSIGNED NOT NULL,
    `month`          TINYINT UNSIGNED DEFAULT NULL,
    `department_id`  INT UNSIGNED DEFAULT NULL,
    `cost_center_id` INT UNSIGNED DEFAULT NULL,
    `total_amount`   DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `alert_threshold_1` TINYINT UNSIGNED NOT NULL DEFAULT 70,
    `alert_threshold_2` TINYINT UNSIGNED NOT NULL DEFAULT 85,
    `alert_threshold_3` TINYINT UNSIGNED NOT NULL DEFAULT 100,
    `status`         ENUM('active','closed') NOT NULL DEFAULT 'active',
    `created_by`     INT UNSIGNED DEFAULT NULL,
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_budgets_period` (`year`, `month`),
    KEY `idx_budgets_department` (`department_id`),
    CONSTRAINT `fk_budgets_department` FOREIGN KEY (`department_id`)
        REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_budgets_cost_center` FOREIGN KEY (`cost_center_id`)
        REFERENCES `cost_centers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_budgets_user` FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `budget_categories`;
CREATE TABLE `budget_categories` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `budget_id`   INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `amount`      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_budget_category` (`budget_id`, `category_id`),
    KEY `idx_bc_category` (`category_id`),
    CONSTRAINT `fk_bc_budget` FOREIGN KEY (`budget_id`)
        REFERENCES `budgets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_bc_category` FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notificações
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `type`       VARCHAR(60)  NOT NULL,
    `title`      VARCHAR(160) NOT NULL,
    `message`    VARCHAR(500) NOT NULL,
    `link`       VARCHAR(255) DEFAULT NULL,
    `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
    `read_at`    DATETIME     DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user` (`user_id`, `is_read`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Auditoria
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED DEFAULT NULL,
    `action`      VARCHAR(60)  NOT NULL,
    `entity`      VARCHAR(60)  NOT NULL,
    `entity_id`   VARCHAR(40)  DEFAULT NULL,
    `old_values`  JSON         DEFAULT NULL,
    `new_values`  JSON         DEFAULT NULL,
    `ip_address`  VARCHAR(45)  DEFAULT NULL,
    `user_agent`  VARCHAR(255) DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_user` (`user_id`),
    KEY `idx_audit_entity` (`entity`, `entity_id`),
    KEY `idx_audit_created` (`created_at`),
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Segurança: tentativas de login e recuperação de palavra-passe
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `identifier`  VARCHAR(180) NOT NULL,
    `ip_address`  VARCHAR(45)  NOT NULL,
    `successful`  TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_login_identifier` (`identifier`),
    KEY `idx_login_ip` (`ip_address`),
    KEY `idx_login_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `token`      VARCHAR(120) NOT NULL,
    `expires_at` DATETIME     NOT NULL,
    `used_at`    DATETIME     DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reset_token` (`token`),
    CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Configurações do sistema
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key_name`   VARCHAR(80)  NOT NULL,
    `value`      TEXT         DEFAULT NULL,
    `type`       VARCHAR(20)  NOT NULL DEFAULT 'string',
    `label`      VARCHAR(120) DEFAULT NULL,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_settings_key` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Sessões (armazenamento em base de dados para ambientes serverless)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
    `id`            VARCHAR(128) NOT NULL,
    `payload`       MEDIUMTEXT   NOT NULL,
    `last_activity` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at`    DATETIME     NOT NULL,
    `ip_address`    VARCHAR(45)  DEFAULT NULL,
    `user_agent`    VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_sessions_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
