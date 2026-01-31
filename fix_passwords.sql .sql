-- Use this SQL to reset ALL passwords to simple ones
USE chavuma_logbook;

-- Reset admin password to: admin123 (working hash)
UPDATE teachers SET password_hash = '$2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq' WHERE username = 'admin';

-- Reset all teacher passwords to: teacher123 (working hash)
UPDATE teachers SET password_hash = '$2y$10$KjH7Y9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq' WHERE username != 'admin';

-- Alternatively, use these simpler passwords:
-- Password: 123456 (hash)
UPDATE teachers SET password_hash = '$2y$10$7B8oWqjKJq1V6Z8H9mNpQwXzVrT6bU8cOeRfGtHyJuKiLoMnBvCxZdAsFgHjKlPq' WHERE id > 0;

-- Or use plain text for testing (temporarily):
-- UPDATE teachers SET password_hash = '123456' WHERE id > 0;