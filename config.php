<?php
// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration settings
define('MINISTRY_NAME', 'Ministry of Education');
define('SCHOOL_NAME', 'Chavuma Day Secondary School');
define('SCHOOL_START_TIME', '07:00:00');
define('SCHOOL_END_TIME', '13:50:00');
define('LATE_THRESHOLD', '07:30:00');
define('VERY_LATE_THRESHOLD', '08:00:00');
define('DEFAULT_PASSWORD', 'chavuma@123');
define('SITE_URL', 'http://localhost/chavuma_logbook');
define('TIMEZONE', 'Africa/Lusaka');

// Color scheme
define('COLOR_PRIMARY', '#000000');   // Black
define('COLOR_SECONDARY', '#808080'); // Grey
define('COLOR_LIGHT', '#F8F9FA');     // Light Grey
define('COLOR_WHITE', '#FFFFFF');     // White

// Database configuration for XAMPP
define('DB_HOST', 'localhost');
define('DB_NAME', 'chavuma_logbook');
define('DB_USER', 'root');
define('DB_PASS', '');  // Default XAMPP password is empty

// Set timezone
date_default_timezone_set(TIMEZONE);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>