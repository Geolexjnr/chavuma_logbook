<?php
/**
 * COMPLETE WORKING SETUP FOR CHAVUMA LOG BOOK
 * Run this file once to set up everything
 */

echo "<h1>Chavuma Log Book - Complete Setup</h1>";

// Step 1: Database setup
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'chavuma_logbook';

try {
    // Connect without database first
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Drop and recreate database
    $pdo->exec("DROP DATABASE IF EXISTS $dbname");
    $pdo->exec("CREATE DATABASE $dbname");
    $pdo->exec("USE $dbname");
    
    echo "✓ Database created<br>";
    
    // Create tables
    $pdo->exec("
        CREATE TABLE teachers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100),
            phone VARCHAR(20),
            is_admin BOOLEAN DEFAULT FALSE,
            force_password_change BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE attendance (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            login_time DATETIME NOT NULL,
            logout_time DATETIME NULL,
            status ENUM('On Time', 'Late', 'Very Late') DEFAULT 'On Time',
            date DATE NOT NULL,
            total_hours DECIMAL(5,2)
        )
    ");
    
    echo "✓ Tables created<br>";
    
    // Insert users with KNOWN WORKING PASSWORDS
    // Password for all: 123456
    $password_hash = password_hash('123456', PASSWORD_DEFAULT);
    
    $users = [
        ['admin', $password_hash, 'System Administrator', 'admin@chavuma.edu.zm', '0970000000', 1],
        ['teacher1', $password_hash, 'John Banda', 'john@chavuma.edu.zm', '0971111111', 0],
        ['teacher2', $password_hash, 'Mary Mwewa', 'mary@chavuma.edu.zm', '0972222222', 0],
        ['headteacher', $password_hash, 'Peter Chanda', 'peter@chavuma.edu.zm', '0973333333', 1],
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO teachers (username, password_hash, name, email, phone, is_admin) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($users as $user) {
        $stmt->execute($user);
    }
    
    echo "✓ Users created<br>";
    
    // Create sample attendance records
    $pdo->exec("
        INSERT INTO attendance (teacher_id, login_time, logout_time, status, date, total_hours) VALUES
        (2, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 7 HOUR, 'On Time', CURDATE() - INTERVAL 1 DAY, 7.0),
        (3, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 6.5 HOUR, 'Late', CURDATE() - INTERVAL 1 DAY, 6.5)
    ");
    
    echo "✓ Sample data added<br>";
    
    // Verify setup
    $count = $pdo->query("SELECT COUNT(*) as count FROM teachers")->fetch()['count'];
    echo "✓ Total teachers: $count<br>";
    
    echo "<h2 style='color: green;'>✅ SETUP COMPLETED SUCCESSFULLY!</h2>";
    
    echo "<h3>Login Credentials (ALL users):</h3>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin, teacher1, teacher2, headteacher</li>";
    echo "<li><strong>Password:</strong> 123456 (for ALL users)</li>";
    echo "</ul>";
    
    echo '<a href="teacher_login.php" style="display: inline-block; padding: 15px 30px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; font-size: 18px; margin: 20px 0;">➤ GO TO LOGIN PAGE</a>';
    
    echo "<h3>Quick Links:</h3>";
    echo '<a href="teacher_login.php">Teacher Login</a> | ';
    echo '<a href="admin_login.php">Admin Login</a> | ';
    echo '<a href="debug_login.php">Debug Page</a>';
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    echo "<p>Make sure XAMPP MySQL is running!</p>";
}
?>