CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_code` VARCHAR(32) NOT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `company` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default password for seeded accounts: reka123
INSERT IGNORE INTO `users` (`id`, `user_code`, `name`, `email`, `password_hash`, `role`, `phone`, `company`, `status`, `created_at`) VALUES
(1, 'ADM-2026-001', 'reka.ai Admin', 'admin@reka.com', '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW', 'admin', '+60 3-2000 8800', 'reka.ai Sdn Bhd', 'Active', '2026-10-01 09:00:00'),
(2, 'USR-2026-001', 'Ahmad Razak', 'ahmad@kopico.my', '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW', 'user', '+60 12-345 6789', 'Kopi & Co Sdn Bhd', 'Active', '2026-10-28 10:15:00'),
(3, 'USR-2026-002', 'Siti Nurhaliza', 'siti@klinikharmoni.my', '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW', 'user', '+60 13-882 1409', 'Klinik Harmoni', 'Active', '2026-11-12 11:30:00'),
(4, 'USR-2026-003', 'Daniel Tan', 'daniel@apexlog.my', '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW', 'user', '+60 16-441 9023', 'Apex Logistics Sdn Bhd', 'Active', '2026-11-29 14:20:00'),
(5, 'USR-2026-004', 'Mei Ling Wong', 'meiling@bloomstudio.my', '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW', 'user', '+60 19-203 5518', 'Bloom Studio', 'Active', '2026-12-08 16:00:00'),
(6, 'USR-2026-005', 'Farid Kamil', 'farid@warungdigital.my', '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW', 'user', '+60 11-774 3310', 'Warung Digital Enterprise', 'Inactive', '2026-12-16 09:45:00'),
(7, 'USR-2026-006', 'Nurul Huda', 'huda@sentosacare.my', '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW', 'user', '+60 17-619 8842', 'Sentosa Care Pharmacy', 'Inactive', '2026-12-19 13:10:00');
