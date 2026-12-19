CREATE TABLE IF NOT EXISTS `user_agents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `plan_key` VARCHAR(50) NOT NULL,
  `agent_name` VARCHAR(150) NOT NULL,
  `tier_label` VARCHAR(150) NOT NULL DEFAULT '',
  `next_billing` VARCHAR(80) NOT NULL DEFAULT 'One-time setup',
  `billing_note` VARCHAR(100) NOT NULL DEFAULT 'No recurring fee',
  `api_used` INT NOT NULL DEFAULT 0,
  `api_limit` INT NOT NULL DEFAULT 0,
  `status` ENUM('live', 'building', 'terminated') NOT NULL DEFAULT 'live',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_agents_user_id` (`user_id`),
  INDEX `idx_user_agents_plan_key` (`plan_key`),
  INDEX `idx_user_agents_status` (`status`),
  CONSTRAINT `fk_user_agents_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_agents_plan`
    FOREIGN KEY (`plan_key`) REFERENCES `plans`(`plan_key`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `user_agents` (`id`, `user_id`, `plan_key`, `agent_name`, `tier_label`, `next_billing`, `billing_note`, `api_used`, `api_limit`, `status`) VALUES
(1, 2, 'premium', '24/7 Customer Support Bot', 'Premium · WhatsApp & Web', '15 Jan 2027', 'RM 600 / month', 1842, 5000, 'live'),
(2, 2, 'plus', 'Lead Qualification Assistant', 'Plus · Web Form & CRM', 'One-time setup', 'No recurring fee', 350, 1000, 'live'),
(3, 3, 'plus', 'WhatsApp Booking Assistant', 'Plus · WhatsApp', 'One-time setup', 'No recurring fee', 350, 1000, 'live'),
(4, 4, 'custom', 'Multi-Agent ERP & Invoice Orchestrator', 'Custom · ERP & SQL', '01 Feb 2027', 'RM 1,200 / month', 6200, 10000, 'live'),
(5, 5, 'starter', 'Lead Qualification Helper', 'Starter · Web Form', 'One-time setup', 'No recurring fee', 0, 0, 'live'),
(6, 6, 'plus', 'WhatsApp Menu Bot', 'Plus · WhatsApp', 'One-time setup', 'No recurring fee', 180, 1000, 'building');
