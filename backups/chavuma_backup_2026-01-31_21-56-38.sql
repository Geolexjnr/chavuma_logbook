-- Chavuma Teacher Log Book Database Backup
-- Generated: 2026-01-31 21:56:38
-- Ministry of Education - Chavuma Day Secondary School
-- ----------------------------------------------------

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `login_time` datetime NOT NULL,
  `logout_time` datetime DEFAULT NULL,
  `status` enum('On Time','Late','Very Late') DEFAULT 'On Time',
  `date` date NOT NULL,
  `total_hours` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `attendance` VALUES('1', '2', '2026-01-30 18:50:05', '2026-01-31 01:50:05', 'On Time', '2026-01-30', '7.00');
INSERT INTO `attendance` VALUES('2', '3', '2026-01-30 18:50:05', '2026-01-31 01:50:05', 'Late', '2026-01-30', '6.50');
INSERT INTO `attendance` VALUES('3', '1', '2026-01-31 18:51:04', '2026-01-31 19:01:11', 'Very Late', '2026-01-31', '0.17');
INSERT INTO `attendance` VALUES('4', '2', '2026-01-31 19:02:01', '2026-01-31 19:03:59', 'Very Late', '2026-01-31', '0.02');
INSERT INTO `attendance` VALUES('5', '5', '2026-01-31 19:19:00', '2026-01-31 20:18:08', 'Very Late', '2026-01-31', '0.98');

DROP TABLE IF EXISTS `teachers`;
CREATE TABLE `teachers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `force_password_change` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Teachers data (passwords not included for security)
INSERT INTO `teachers` (id, username, password_hash, name, email, phone, is_admin, force_password_change, created_at, updated_at) VALUES
(1, 'admin', '$2y$10$iG693QWPgwsUHPXmP17gp.5VyQet3O2oqoZNjT/cN6n/yhBZ7ZJoW', 'System Administrator', 'admin@chavuma.edu.zm', '0970000000', 1, 0, '2026-01-31 18:50:05', '2026-01-31 18:59:08'),
(2, 'teacher1', '$2y$10$fi18kXxvvjQc2TkO2SvEuueFdHKyWN98IL3jkmFtLs15YgsPSuWuS', 'John Banda', 'john@chavuma.edu.zm', '0971111111', 0, 0, '2026-01-31 18:50:05', '2026-01-31 19:02:54'),
(3, 'teacher2', '$2y$10$MgpB7m32RRhFNZvr4sGAceleHM7RcwQR3cYEh7ssbjxlEPyU1V.BS', 'Mary Mwewa', 'mary@chavuma.edu.zm', '0972222222', 0, 1, '2026-01-31 18:50:05', '2026-01-31 18:59:00'),
(4, 'headteacher', '$2y$10$MgpB7m32RRhFNZvr4sGAceleHM7RcwQR3cYEh7ssbjxlEPyU1V.BS', 'Peter Chanda', 'peter@chavuma.edu.zm', '0973333333', 1, 1, '2026-01-31 18:50:05', '2026-01-31 18:59:00'),
(5, 'Richard', '$2y$10$5UGuIibTeqGi6XKttyHG..vRUfrWthetRwvu.IZg7Y5tbA7ekusA6', 'Richard Chileya', 'richard@chavumaday.com', '0964313419', 0, 0, '2026-01-31 19:16:15', '2026-01-31 19:19:30');

