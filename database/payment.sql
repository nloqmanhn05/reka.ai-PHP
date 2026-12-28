CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `reference` VARCHAR(32) NOT NULL UNIQUE,
  `order_no` VARCHAR(32) NOT NULL DEFAULT '',
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `package_key` VARCHAR(50) NOT NULL,
  `package_name` VARCHAR(100) NOT NULL,
  `agent_name` VARCHAR(150) NOT NULL DEFAULT '',
  `price_label` VARCHAR(100) NOT NULL,
  `payment_method` VARCHAR(100) NOT NULL,
  `eta` VARCHAR(50) NOT NULL DEFAULT '',
  `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_payments_user_id` (`user_id`),
  INDEX `idx_payments_created_at` (`created_at`)
  INDEX `idx_payments_package_key` (`package_key`),
  INDEX `idx_payments_created_at` (`created_at`),
  CONSTRAINT `fk_payments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_plan`
    FOREIGN KEY (`package_key`) REFERENCES `plans`(`plan_key`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `payments` (`user_id`, `reference`, `order_no`, `name`, `email`, `phone`, `package_key`, `package_name`, `agent_name`, `price_label`, `payment_method`, `eta`, `status`, `created_at`) VALUES
(2, 'REKA-20261219-A7D3E9', '#REKA-2026-1042', 'Ahmad Razak', 'ahmad@kopico.my', '+60 12-345 6789', 'premium', 'Premium', 'WhatsApp Booking Assistant', 'RM 4,500 setup + RM 600/month', 'FPX Online Banking', '24 Dec 2026', 'in_progress', '2026-12-19 10:00:00'),
(2, 'REKA-20261216-4A91B2', '#REKA-2026-1039', 'Ahmad Razak', 'ahmad@kopico.my', '+60 12-345 6789', 'plus', 'Plus', 'Invoice & Receipt Extractor', 'RM 1,500 one-time setup', 'Credit / Debit Card', '29 Dec 2026', 'accepted', '2026-12-16 14:30:00'),
(3, 'REKA-20261112-8C21D4', '', 'Siti Nurhaliza', 'siti@klinikharmoni.my', '+60 13-882 1409', 'plus', 'Plus', 'WhatsApp Booking Assistant', 'RM 1,500 one-time setup', 'FPX Online Banking', '26 Nov 2026', 'delivered', '2026-11-12 11:45:00'),
(4, 'REKA-20261129-5E77A1', '', 'Daniel Tan', 'daniel@apexlog.my', '+60 16-441 9023', 'custom', 'Custom', 'Multi-Agent ERP & Invoice Orchestrator', 'From RM 9,500 setup + RM 1,200/month', 'Scoped on call', '20 Dec 2026', 'delivered', '2026-11-29 15:00:00');
