<?php
// Debug login issues
session_start();
require_once 'db_connection.php';

echo "<h2>Login Debug Information</h2>";

// Test database connection
try {
    $db = getDB();
    echo "<p style='color: green;'>✓ Database connection SUCCESSFUL</p>";
    
    // Check if teachers table exists
    $stmt = $db->query("SELECT COUNT(*) as count FROM teachers");
    $result = $stmt->fetch();
    echo "<p>Teachers in database: " . $result['count'] . "</p>";
    
    // Show all teachers with their passwords
    $teachers = $db->query("SELECT id, username, name, password_hash FROM teachers")->fetchAll();
    
    echo "<h3>Teachers in Database:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Password Hash</th><th>Test Login</th></tr>";
    
    foreach ($teachers as $teacher) {
        // Test common passwords
        $passwords_to_test = ['admin123', 'chavuma@123', 'teacher123', '123456', 'password'];
        $found_password = null;
        
        foreach ($passwords_to_test as $test_pass) {
            if (password_verify($test_pass, $teacher['password_hash'])) {
                $found_password = $test_pass;
                break;
            }
        }
        
        echo "<tr>";
        echo "<td>" . $teacher['id'] . "</td>";
        echo "<td>" . $teacher['username'] . "</td>";
        echo "<td>" . $teacher['name'] . "</td>";
        echo "<td>" . substr($teacher['password_hash'], 0, 30) . "...</td>";
        echo "<td>";
        if ($found_password) {
            echo "<span style='color: green;'>✓ Password: " . $found_password . "</span>";
        } else {
            echo "<span style='color: red;'>✗ No match</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection FAILED: " . $e->getMessage() . "</p>";
}

// Test PHP password functions
echo "<h3>PHP Password Functions Test:</h3>";
$test_password = "test123";
$hash = password_hash($test_password, PASSWORD_DEFAULT);
$verify = password_verify($test_password, $hash);

echo "Password: " . $test_password . "<br>";
echo "Hash: " . $hash . "<br>";
echo "Verify test: " . ($verify ? "✓ SUCCESS" : "✗ FAILED") . "<br>";

// Test login with specific credentials
echo "<h3>Manual Login Test:</h3>";
echo '<form method="POST" action="debug_login.php">
        Username: <input type="text" name="debug_username"><br>
        Password: <input type="password" name="debug_password"><br>
        <input type="submit" value="Test Login">
      </form>';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['debug_username'] ?? '';
    $password = $_POST['debug_password'] ?? '';
    
    $stmt = $db->prepare("SELECT * FROM teachers WHERE username = ?");
    $stmt->execute([$username]);
    $teacher = $stmt->fetch();
    
    if ($teacher) {
        echo "<p>User found: " . $teacher['name'] . "</p>";
        echo "<p>Stored hash: " . $teacher['password_hash'] . "</p>";
        
        $is_valid = password_verify($password, $teacher['password_hash']);
        echo "<p>Password verification: " . ($is_valid ? "✓ VALID" : "✗ INVALID") . "</p>";
        
        if ($is_valid) {
            echo "<p style='color: green; font-weight: bold;'>✓ LOGIN SUCCESSFUL!</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ User not found</p>";
    }
}

// Show server info
echo "<h3>Server Information:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "PHP Password Hashing: " . (function_exists('password_hash') ? "✓ Available" : "✗ Not available") . "<br>";
echo "Session Status: " . session_status() . "<br>";
?>