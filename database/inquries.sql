CREATE TABLE IF NOT EXISTS `inquiries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `company` VARCHAR(255) NOT NULL DEFAULT '',
  `plan_key` VARCHAR(50) NULL,
  `plan` VARCHAR(100) NOT NULL,
  `meeting_date` DATE NOT NULL,
  `meeting_time` TIME NOT NULL,
  `status` ENUM('New', 'Replied', 'Resolved') NOT NULL DEFAULT 'New',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_inquiries_user_id` (`user_id`),
  INDEX `idx_inquiries_plan_key` (`plan_key`),
  INDEX `idx_inquiries_created_at` (`created_at`),
  INDEX `idx_inquiries_status` (`status`)
  INDEX `idx_inquiries_status` (`status`),
  CONSTRAINT `fk_inquiries_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inquiries_plan`
    FOREIGN KEY (`plan_key`) REFERENCES `plans`(`plan_key`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `inquiry_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `inquiry_id` INT NOT NULL,
  `sender` ENUM('client', 'admin') NOT NULL DEFAULT 'client',
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_inquiry_messages_inquiry_id` (`inquiry_id`),
  CONSTRAINT `fk_inquiry_messages_inquiry`
    FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `inquiries` (`id`, `name`, `email`, `company`, `plan`, `meeting_date`, `meeting_time`, `status`, `created_at`) VALUES
(2, 'Ahmad Razak', 'ahmad@kopico.my', 'Kopi & Co Sdn Bhd', 'Premium', '2026-12-22', '10:00:00', 'New', '2026-12-19 15:20:00'),
(3, 'Siti Nurhaliza', 'siti@klinikharmoni.my', 'Klinik Harmoni', 'Plus', '2026-12-23', '14:30:00', 'Replied', '2026-12-18 11:05:00'),
(4, 'Daniel Tan', 'daniel@apexlog.my', 'Apex Logistics Sdn Bhd', 'Custom', '2026-12-26', '09:30:00', 'New', '2026-12-19 18:45:00'),
(5, 'Mei Ling Wong', 'meiling@bloomstudio.my', 'Bloom Studio', 'Starter', '2026-12-21', '16:00:00', 'Resolved', '2026-12-15 10:15:00'),
(6, 'Farid Kamil', 'farid@warungdigital.my', 'Warung Digital Enterprise', 'Plus', '2026-12-27', '11:00:00', 'New', '2026-12-20 00:40:00');
INSERT IGNORE INTO `inquiries` (`id`, `user_id`, `name`, `email`, `company`, `plan_key`, `plan`, `meeting_date`, `meeting_time`, `status`, `created_at`) VALUES
(2, 2, 'Ahmad Razak', 'ahmad@kopico.my', 'Kopi & Co Sdn Bhd', 'premium', 'Premium', '2026-12-22', '10:00:00', 'New', '2026-12-19 15:20:00'),
(3, 3, 'Siti Nurhaliza', 'siti@klinikharmoni.my', 'Klinik Harmoni', 'plus', 'Plus', '2026-12-23', '14:30:00', 'Replied', '2026-12-18 11:05:00'),
(4, 4, 'Daniel Tan', 'daniel@apexlog.my', 'Apex Logistics Sdn Bhd', 'custom', 'Custom', '2026-12-26', '09:30:00', 'New', '2026-12-19 18:45:00'),
(5, 5, 'Mei Ling Wong', 'meiling@bloomstudio.my', 'Bloom Studio', 'starter', 'Starter', '2026-12-21', '16:00:00', 'Resolved', '2026-12-15 10:15:00'),
(6, 6, 'Farid Kamil', 'farid@warungdigital.my', 'Warung Digital Enterprise', 'plus', 'Plus', '2026-12-27', '11:00:00', 'New', '2026-12-20 00:40:00');

INSERT IGNORE INTO `inquiry_messages` (`id`, `inquiry_id`, `sender`, `message`, `created_at`) VALUES
(1, 2, 'client', 'Hi team, we want an AI assistant trained on our SOPs to automate WhatsApp bookings and daily inventory updates. Can we discuss during the call?', '2026-12-19 15:20:00'),
(2, 2, 'client', 'We currently handle around 300 messages a day across two outlets.', '2026-12-19 15:22:00'),
(3, 3, 'client', 'Hello! Looking for a Plus agent to confirm clinic appointments via WhatsApp and sync with Google Sheets.', '2026-12-18 11:05:00'),
(4, 3, 'admin', 'Hi Siti, thanks for reaching out! Plus supports WhatsApp and Google Sheets out of the box. I have sent a calendar invite for 23 Dec at 2:30 PM.', '2026-12-18 13:10:00'),
(5, 4, 'client', 'We need a multi-agent workflow connected to our internal SQL ERP to reconcile supplier invoices automatically.', '2026-12-19 18:45:00'),
(6, 5, 'client', 'Could you build a simple landing page with a lead capture form connected to email?', '2026-12-15 10:15:00'),
(7, 5, 'admin', 'Hi Mei Ling, yes, Starter covers that within 3-5 working days. Proposal sent and confirmed!', '2026-12-15 14:00:00'),
(8, 6, 'client', 'Hi, interested in the Plus plan for automated WhatsApp menu replies for our catering business.', '2026-12-20 00:40:00');
