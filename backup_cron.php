<?php
/**
 * Cron job script for automatic database backups
 * Run daily via: php -f backup_cron.php
 */

// Database configuration
$host = 'localhost';
$dbname = 'chavuma_logbook';
$user = 'root';
$pass = '';

try {
    // Connect to database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create backups directory if it doesn't exist
    if (!file_exists('backups')) {
        mkdir('backups', 0755, true);
    }
    
    // Backup filename
    $backup_file = 'backups/auto_backup_' . date('Y-m-d') . '.sql';
    
    // Get all tables
    $tables = [];
    $result = $pdo->query("SHOW TABLES");
    while ($row = $result->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }
    
    $output = "-- Automatic Database Backup\n";
    $output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $output .= "-- Ministry of Education - Chavuma Day Secondary School\n";
    $output .= "-- ----------------------------------------------------\n\n";
    
    foreach ($tables as $table) {
        // Skip table creation if it's not a core table
        if (in_array($table, ['teachers', 'attendance', 'password_reset_tokens'])) {
            // Drop table
            $output .= "DROP TABLE IF EXISTS `$table`;\n";
            
            // Create table
            $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
            $output .= $createTable[1] . ";\n\n";
            
            // Insert data
            $rows = $pdo->query("SELECT * FROM `$table`");
            
            // For teachers table
            if ($table == 'teachers') {
                $output .= "INSERT INTO `$table` (id, username, password_hash, name, email, phone, is_admin, force_password_change, created_at, updated_at) VALUES\n";
                
                $teacher_data = [];
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $values = [
                        $row['id'],
                        "'" . addslashes($row['username']) . "'",
                        "'" . addslashes($row['password_hash']) . "'",
                        "'" . addslashes($row['name']) . "'",
                        $row['email'] ? "'" . addslashes($row['email']) . "'" : "NULL",
                        $row['phone'] ? "'" . addslashes($row['phone']) . "'" : "NULL",
                        $row['is_admin'],
                        $row['force_password_change'],
                        "'" . $row['created_at'] . "'",
                        $row['updated_at'] ? "'" . $row['updated_at'] . "'" : "NULL"
                    ];
                    $teacher_data[] = "(" . implode(', ', $values) . ")";
                }
                $output .= implode(",\n", $teacher_data) . ";\n\n";
            } else {
                // For other tables
                $first = true;
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    if ($first) {
                        $output .= "INSERT INTO `$table` VALUES\n";
                        $first = false;
                    } else {
                        $output .= ",\n";
                    }
                    
                    $values = [];
                    foreach ($row as $value) {
                        $values[] = $value !== null ? "'" . addslashes($value) . "'" : "NULL";
                    }
                    $output .= "(" . implode(', ', $values) . ")";
                }
                if (!$first) {
                    $output .= ";\n\n";
                }
            }
        }
    }
    
    // Save to file
    if (file_put_contents($backup_file, $output)) {
        echo "Backup created successfully: $backup_file\n";
        
        // Clean old backups (keep only last 30 days)
        $files = glob('backups/auto_backup_*.sql');
        $keep_days = 30;
        
        foreach ($files as $file) {
            if (time() - filemtime($file) > $keep_days * 24 * 60 * 60) {
                unlink($file);
                echo "Deleted old backup: $file\n";
            }
        }
    } else {
        echo "Failed to create backup file.\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    exit(1);
}
?>