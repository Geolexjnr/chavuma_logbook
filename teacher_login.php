<?php
require_once 'db_connection.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $db = getDB();
    
    // Check if user exists
    $stmt = $db->prepare("SELECT * FROM teachers WHERE username = ?");
    $stmt->execute([$username]);
    $teacher = $stmt->fetch();
    
    if ($teacher && password_verify($password, $teacher['password_hash'])) {
        // Check if user already logged in today
        $today = date('Y-m-d');
        $checkStmt = $db->prepare("SELECT * FROM attendance WHERE teacher_id = ? AND date = ?");
        $checkStmt->execute([$teacher['id'], $today]);
        $attendance = $checkStmt->fetch();
        
        if ($attendance && $attendance['logout_time'] === null) {
            $error = "You are already logged in for today. Please logout first.";
        } else {
            // Set session
            $_SESSION['user_id'] = $teacher['id'];
            $_SESSION['username'] = $teacher['username'];
            $_SESSION['name'] = $teacher['name'];
            $_SESSION['is_admin'] = (bool)$teacher['is_admin'];
            $_SESSION['force_password_change'] = (bool)$teacher['force_password_change'];
            $_SESSION['login_type'] = 'teacher';
            
            // Record login
            $loginTime = date('Y-m-d H:i:s');
            $status = 'On Time';
            
            // Check if late
            $loginTimeObj = new DateTime($loginTime);
            $lateThreshold = new DateTime(date('Y-m-d ') . LATE_THRESHOLD);
            $veryLateThreshold = new DateTime(date('Y-m-d ') . VERY_LATE_THRESHOLD);
            
            if ($loginTimeObj > $veryLateThreshold) {
                $status = 'Very Late';
            } elseif ($loginTimeObj > $lateThreshold) {
                $status = 'Late';
            }
            
            // Insert or update attendance record
            if ($attendance) {
                $updateStmt = $db->prepare("
                    UPDATE attendance 
                    SET login_time = ?, status = ?, logout_time = NULL 
                    WHERE teacher_id = ? AND date = ?
                ");
                $updateStmt->execute([$loginTime, $status, $teacher['id'], $today]);
            } else {
                $insertStmt = $db->prepare("
                    INSERT INTO attendance (teacher_id, login_time, date, status) 
                    VALUES (?, ?, ?, ?)
                ");
                $insertStmt->execute([$teacher['id'], $loginTime, $today, $status]);
            }
            
            // Redirect based on password change requirement
            if ($teacher['force_password_change']) {
                header('Location: change_password.php');
            } else {
                if ($teacher['is_admin']) {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: teacher_dashboard.php');
                }
            }
            exit();
        }
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login - Ministry of Education</title>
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
            border-top: 5px solid var(--primary);
            overflow: hidden;
            margin: auto;
        }
        
        .login-header {
            background-color: var(--primary);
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
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(0,0,0,0.1);
        }
        
        .btn-login {
            background-color: var(--primary);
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
        
        .btn-login:hover {
            background-color: var(--secondary);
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
        
        .admin-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: var(--secondary);
            text-decoration: none;
            font-size: 0.9rem;
            padding: 5px 0;
        }
        
        .admin-link:hover {
            color: var(--primary);
            text-decoration: underline;
        }
        
        .time-info {
            background-color: #e9f7fe;
            border-left: 4px solid #3498db;
            padding: 10px 12px;
            margin-top: 15px;
            border-radius: 4px;
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        .time-info i {
            color: #3498db;
            margin-right: 8px;
        }
        
        h4 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem !important;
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
        }
        
        @media (max-height: 600px) {
            /* For very small screens */
            .time-info {
                display: none; /* Hide time info on very small screens */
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
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="ministry-name">Ministry of Education</div>
            <div class="school-name">Chavuma Day Secondary School</div>
            <div class="system-name">Teacher Log Book System</div>
        </div>
        
        <div class="login-body">
            <h4 class="text-center mb-4" style="color: var(--primary);">
                <i class="bi bi-person-circle"></i> Teacher Login
            </h4>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="username" class="form-label" style="color: var(--primary);">
                        <i class="bi bi-person"></i> Username
                    </label>
                    <input type="text" class="form-control" id="username" name="username" required 
                           placeholder="Enter your username">
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label" style="color: var(--primary);">
                        <i class="bi bi-key"></i> Password
                    </label>
                    <input type="password" class="form-control" id="password" name="password" required 
                           placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn-login mt-2">
                    <i class="bi bi-box-arrow-in-right"></i> Login as Teacher
                </button>
                
                <a href="admin_login.php" class="admin-link">
                    <i class="bi bi-shield-lock"></i> Admin Login
                </a>
                
                <div class="time-info">
                    <i class="bi bi-clock"></i>
                    <strong>School Hours:</strong> 7:00 AM - 1:50 PM<br>
                    <strong>Late after:</strong> 7:30 AM | <strong>Very late after:</strong> 8:00 AM
                </div>
            </form>
        </div>
        
        <div class="login-footer">
            <p class="mb-0">
                <small>
                    Ministry of Education - Chavuma Day Secondary School<br>
                    Digital Attendance Tracking System
                </small>
            </p>
        </div>
    </div>
    
    <!-- Local Bootstrap JS -->
    <script src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>