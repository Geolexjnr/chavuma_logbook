<?php
require_once 'db_connection.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $db = getDB();
    
    // Check if user exists and is admin
    $stmt = $db->prepare("SELECT * FROM teachers WHERE username = ? AND is_admin = 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password_hash'])) {
        // Set admin session
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['name'] = $admin['name'];
        $_SESSION['is_admin'] = true;
        $_SESSION['force_password_change'] = (bool)$admin['force_password_change'];
        $_SESSION['login_type'] = 'admin';
        
        // NOTE: Removed admin login recording to attendance table
        // Admin logins shouldn't be recorded as attendance
        
        // Redirect based on password change requirement
        if ($admin['force_password_change']) {
            header('Location: change_password.php');
        } else {
            header('Location: admin_dashboard.php');
        }
        exit();
    } else {
        $error = "Invalid admin credentials or insufficient privileges.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Ministry of Education</title>
    <!-- Local Bootstrap CSS -->
    <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/bootstrap/css/bootstrap-icons.css">
    <style>
        :root {
            --primary: <?php echo COLOR_PRIMARY; ?>;
            --secondary: <?php echo COLOR_SECONDARY; ?>;
            --light: <?php echo COLOR_LIGHT; ?>;
            --white: <?php echo COLOR_WHITE; ?>;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background-color: var(--light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
        }
        
        .login-container {
            width: 100%;
            max-width: 450px;
            background-color: var(--white);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-top: 5px solid #dc3545; /* Red for admin */
            overflow: hidden;
            margin: auto;
        }
        
        .login-header {
            background-color: #dc3545;
            color: var(--white);
            padding: 20px 15px;
            text-align: center;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .ministry-name {
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.3;
        }
        
        .school-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
            opacity: 0.95;
            line-height: 1.3;
        }
        
        .system-name {
            font-size: 0.85rem;
            opacity: 0.9;
            line-height: 1.3;
        }
        
        .login-body {
            padding: 25px 20px;
        }
        
        .form-control {
            border: 1px solid var(--secondary);
            border-radius: 5px;
            padding: 10px 15px;
            margin-bottom: 15px;
            font-size: 1rem;
            height: 45px;
        }
        
        .form-control:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220,53,69,0.25);
        }
        
        .btn-admin-login {
            background-color: #dc3545;
            border: none;
            color: var(--white);
            padding: 10px 20px;
            font-weight: 600;
            width: 100%;
            border-radius: 5px;
            transition: background-color 0.3s;
            font-size: 1rem;
            height: 45px;
            margin-top: 5px;
        }
        
        .btn-admin-login:hover {
            background-color: #bb2d3b;
            color: var(--white);
        }
        
        .alert {
            border-radius: 5px;
            border: none;
            padding: 10px 15px;
            margin-bottom: 15px;
        }
        
        .login-footer {
            text-align: center;
            padding: 15px;
            background-color: var(--light);
            border-top: 1px solid #dee2e6;
            font-size: 0.8rem;
            color: var(--secondary);
        }
        
        .teacher-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: var(--secondary);
            text-decoration: none;
            font-size: 0.9rem;
            padding: 5px 0;
        }
        
        .teacher-link:hover {
            color: var(--primary);
            text-decoration: underline;
        }
        
        .warning-box {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 12px;
            margin-bottom: 15px;
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        .admin-features {
            background-color: #e9f7fe;
            border-left: 4px solid #3498db;
            padding: 10px 12px;
            margin-top: 15px;
            border-radius: 4px;
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        h4 {
            font-size: 1.25rem;
            margin-bottom: 1.2rem !important;
        }
        
        .form-label {
            font-size: 0.9rem;
            margin-bottom: 8px;
        }
        
        /* Responsive adjustments */
        @media (max-height: 700px) {
            body {
                padding: 10px;
                align-items: flex-start;
                padding-top: 20px;
            }
            
            .login-header {
                padding: 15px 12px;
                min-height: 100px;
            }
            
            .ministry-name {
                font-size: 1.2rem;
            }
            
            .school-name {
                font-size: 1rem;
            }
            
            .system-name {
                font-size: 0.8rem;
            }
            
            .login-body {
                padding: 20px 15px;
            }
            
            .login-footer {
                padding: 10px 15px;
                font-size: 0.75rem;
            }
            
            .admin-features {
                display: none; /* Hide features on small screens */
            }
        }
        
        @media (max-width: 480px) {
            .login-container {
                max-width: 95%;
            }
            
            .login-header {
                padding: 18px 12px;
            }
            
            .ministry-name {
                font-size: 1.1rem;
            }
            
            .school-name {
                font-size: 0.95rem;
            }
            
            .system-name {
                font-size: 0.8rem;
            }
            
            .login-body {
                padding: 20px 15px;
            }
            
            .warning-box {
                padding: 10px;
                font-size: 0.8rem;
            }
        }
        
        @media (max-height: 600px) {
            /* For very small screens */
            .warning-box {
                padding: 8px 10px;
                font-size: 0.8rem;
            }
            
            .login-footer {
                padding: 8px 10px;
                font-size: 0.7rem;
            }
            
            .login-header {
                min-height: 90px;
                padding: 12px 10px;
            }
            
            .ministry-name {
                font-size: 1.1rem;
            }
            
            .admin-features {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="ministry-name">Ministry of Education</div>
            <div class="school-name">Chavuma Day Secondary School</div>
            <div class="system-name">Administrator Access</div>
        </div>
        
        <div class="login-body">
            <h4 class="text-center mb-4" style="color: #dc3545;">
                <i class="bi bi-shield-lock"></i> Admin Login
            </h4>
            
            <div class="warning-box">
                <strong><i class="bi bi-exclamation-triangle"></i> Restricted Access:</strong>
                This area is for authorized administrators only. Unauthorized access is prohibited.
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-x-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="bi bi-person-badge"></i> Admin Username
                    </label>
                    <input type="text" class="form-control" id="username" name="username" required 
                           placeholder="Enter admin username">
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="bi bi-key-fill"></i> Admin Password
                    </label>
                    <input type="password" class="form-control" id="password" name="password" required 
                           placeholder="Enter admin password">
                </div>
                
                <button type="submit" class="btn-admin-login mt-2">
                    <i class="bi bi-shield-check"></i> Login as Administrator
                </button>
                
                <a href="teacher_login.php" class="teacher-link">
                    <i class="bi bi-person"></i> Teacher Login
                </a>
                
                <div class="admin-features">
                    <i class="bi bi-gear"></i>
                    <strong>Administrator Functions:</strong><br>
                    • Manage Teachers • Generate Reports • View Attendance<br>
                    • Reset Passwords • Export Data • System Configuration
                </div>
            </form>
        </div>
        
        <div class="login-footer">
            <p class="mb-0">
                <small>
                    Ministry of Education - Chavuma Day Secondary School<br>
                    System Administration Panel
                </small>
            </p>
        </div>
    </div>
    
    <!-- Local Bootstrap JS -->
    <script src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>