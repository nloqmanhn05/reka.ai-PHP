CREATE TABLE IF NOT EXISTS `order_activity` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_order_activity_user_id` (`user_id`),
  CONSTRAINT `fk_order_activity_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Recent activity for ahmad@kopico.my (user_id = 2)
INSERT INTO `order_activity` (`user_id`, `message`, `created_at`) VALUES
(2, 'Order #REKA-2026-1042 moved to In progress', '2026-12-20 01:00:00'),
(2, 'New message about WhatsApp Booking Assistant', '2026-12-19 16:15:00'),
(2, 'Order #REKA-2026-1039 was accepted', '2026-12-17 09:00:00'),
(2, 'Payment received for Invoice & Receipt Extractor', '2026-12-16 14:30:00'),
(2, '24/7 Customer Support Bot was delivered', '2026-12-08 10:00:00');
