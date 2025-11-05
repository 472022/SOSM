-- Create consultation_requests table if not exists
CREATE TABLE IF NOT EXISTS `consultation_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `investment_amount` decimal(15,2) NOT NULL,
  `investment_horizon` varchar(50) NOT NULL,
  `risk_tolerance` varchar(50) NOT NULL,
  `investment_goals` text NOT NULL,
  `preferred_contact_method` varchar(20) NOT NULL,
  `preferred_time` varchar(50) NOT NULL,
  `additional_notes` text,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `consultation_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;