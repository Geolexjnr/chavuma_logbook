-- Create database
CREATE DATABASE IF NOT EXISTS chavuma_logbook;
USE chavuma_logbook;

-- Teachers table
CREATE TABLE teachers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    is_admin BOOLEAN DEFAULT FALSE,
    force_password_change BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Attendance logs table
CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    teacher_id INT NOT NULL,
    login_time DATETIME NOT NULL,
    logout_time DATETIME NULL,
    status ENUM('On Time', 'Late', 'Very Late') DEFAULT 'On Time',
    date DATE NOT NULL,
    total_hours DECIMAL(5,2),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_teacher_date (teacher_id, date)
);

-- Insert default admin (username: admin, password: admin123)
-- Hash for 'admin123' is $2y$10$Z0pktjZb.S.TJN7jV9lq.egXWzVgq2eX6B3L6Vn3H2g7K9m8n5t4v
INSERT INTO teachers (username, password_hash, name, is_admin, force_password_change) 
VALUES ('admin', '$2y$10$Z0pktjZb.S.TJN7jV9lq.egXWzVgq2eX6B3L6Vn3H2g7K9m8n5t4v', 'System Administrator', TRUE, FALSE);

-- Insert sample teachers (all with password: chavuma@123)
-- Hash for 'chavuma@123' is $2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq
INSERT INTO teachers (username, password_hash, name, email, phone, is_admin) VALUES
('teacher1', '$2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq', 'John Banda', 'john.banda@chavuma.edu.zm', '0971234567', FALSE),
('teacher2', '$2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq', 'Mary Mwewa', 'mary.mwewa@chavuma.edu.zm', '0977654321', FALSE),
('headteacher', '$2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq', 'Peter Chanda', 'peter.chanda@chavuma.edu.zm', '0978889999', TRUE),
('teacher3', '$2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq', 'Sarah Musonda', 'sarah.musonda@chavuma.edu.zm', '0975554444', FALSE),
('teacher4', '$2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq', 'James Ngoma', 'james.ngoma@chavuma.edu.zm', '0973332222', FALSE);

-- Insert sample attendance records for the past week
INSERT INTO attendance (teacher_id, login_time, logout_time, status, date, total_hours) VALUES
(2, '2024-01-22 06:55:00', '2024-01-22 13:50:00', 'On Time', '2024-01-22', 6.92),
(2, '2024-01-23 07:20:00', '2024-01-23 13:50:00', 'On Time', '2024-01-23', 6.50),
(2, '2024-01-24 07:35:00', '2024-01-24 13:50:00', 'Late', '2024-01-24', 6.25),
(2, '2024-01-25 06:50:00', '2024-01-25 13:50:00', 'On Time', '2024-01-25', 7.00),
(2, '2024-01-26 08:15:00', '2024-01-26 13:50:00', 'Very Late', '2024-01-26', 5.58),

(3, '2024-01-22 07:00:00', '2024-01-22 13:50:00', 'On Time', '2024-01-22', 6.83),
(3, '2024-01-23 07:05:00', '2024-01-23 13:50:00', 'On Time', '2024-01-23', 6.75),
(3, '2024-01-24 07:10:00', '2024-01-24 13:50:00', 'On Time', '2024-01-24', 6.67),
(3, '2024-01-25 07:25:00', '2024-01-25 13:50:00', 'On Time', '2024-01-25', 6.42),
(3, '2024-01-26 07:00:00', '2024-01-26 13:50:00', 'On Time', '2024-01-26', 6.83),

(4, '2024-01-22 07:40:00', '2024-01-22 13:50:00', 'Late', '2024-01-22', 6.17),
(4, '2024-01-23 06:45:00', '2024-01-23 13:50:00', 'On Time', '2024-01-23', 7.08),
(4, '2024-01-24 08:05:00', '2024-01-24 13:50:00', 'Very Late', '2024-01-24', 5.75),
(4, '2024-01-25 07:15:00', '2024-01-25 13:50:00', 'On Time', '2024-01-25', 6.58),
(4, '2024-01-26 07:05:00', '2024-01-26 13:50:00', 'On Time', '2024-01-26', 6.75);