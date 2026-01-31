<?php
require_once 'db_connection.php';
require_once 'session_manager.php';
requireLogin();

$db = getDB();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validate passwords
    if (strlen($newPassword) < 6) {
        $error = "New password must be at least 6 characters long.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "New passwords do not match.";
    } else {
        // Get current user's password hash
        $stmt = $db->prepare("SELECT password_hash FROM teachers WHERE id = ?");
        $stmt->execute([getCurrentUserId()]);
        $teacher = $stmt->fetch();
        
        if ($teacher && password_verify($currentPassword, $teacher['password_hash'])) {
            // Update password
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $db->prepare("
                UPDATE teachers 
                SET password_hash = ?, force_password_change = FALSE, updated_at = NOW() 
                WHERE id = ?
            ");
            $updateStmt->execute([$newHash, getCurrentUserId()]);
            
            $message = "Password changed successfully!";
            
            // Redirect after 2 seconds
            header("refresh:2;url=" . (isAdmin() ? "admin_dashboard.php" : "teacher_dashboard.php"));
        } else {
            $error = "Current password is incorrect.";
        }
    }
}

// Check if forced password change
$forceChange = $_SESSION['force_password_change'] ?? false;
?>
<?php require_once 'includes/header.php'; displayHeader('Change Password'); ?>

<style>
    .password-container {
        max-width: 500px;
        margin: 40px auto;
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    
    .password-requirements {
        background-color: #f8f9fa;
        border-left: 4px solid var(--primary);
        padding: 15px;
        margin: 20px 0;
        border-radius: 4px;
    }
    
    .password-requirements ul {
        margin-bottom: 0;
    }
    
    .btn-change-password {
        background-color: var(--primary);
        color: white;
        border: none;
        padding: 12px 30px;
        font-weight: 600;
        border-radius: 5px;
        transition: background-color 0.3s;
        width: 100%;
        margin-top: 20px;
    }
    
    .btn-change-password:hover {
        background-color: var(--secondary);
    }
    
    .form-control {
        border: 1px solid var(--secondary);
        border-radius: 5px;
        padding: 12px 15px;
        margin-bottom: 20px;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 0.2rem rgba(0,0,0,0.1);
    }
    
    .forced-change {
        background-color: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 5px;
        padding: 15px;
        margin-bottom: 20px;
    }
</style>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--primary);">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="bi bi-key"></i> Change Password
        </a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'teacher_dashboard.php'; ?>">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="password-container">
        <h3 class="text-center mb-4" style="color: var(--primary);">
            <i class="bi bi-key-fill"></i> Change Password
        </h3>
        
        <?php if ($forceChange): ?>
            <div class="forced-change">
                <h5><i class="bi bi-exclamation-triangle"></i> Password Change Required</h5>
                <p class="mb-0">You must change your password before continuing to use the system.</p>
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="current_password" class="form-label">
                    <i class="bi bi-key"></i> Current Password
                </label>
                <input type="password" class="form-control" id="current_password" name="current_password" required>
            </div>
            
            <div class="mb-3">
                <label for="new_password" class="form-label">
                    <i class="bi bi-key-fill"></i> New Password
                </label>
                <input type="password" class="form-control" id="new_password" name="new_password" required>
            </div>
            
            <div class="mb-3">
                <label for="confirm_password" class="form-label">
                    <i class="bi bi-key-fill"></i> Confirm New Password
                </label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            </div>
            
            <div class="password-requirements">
                <h6><i class="bi bi-info-circle"></i> Password Requirements:</h6>
                <ul>
                    <li>At least 6 characters long</li>
                    <li>Should not be easy to guess</li>
                    <li>Recommended: mix of letters, numbers, and special characters</li>
                </ul>
            </div>
            
            <button type="submit" class="btn-change-password">
                <i class="bi bi-check-circle"></i> Change Password
            </button>
        </form>
        
        <div class="text-center mt-4">
            <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'teacher_dashboard.php'; ?>" class="text-decoration-none">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
function displayFooter() {
    ?>
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Ministry of Education</h5>
                    <p>Chavuma Day Secondary School<br>
                    Password Management System</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0">
                        &copy; <?php echo date('Y'); ?> Ministry of Education<br>
                        Chavuma Day Secondary School<br>
                        <small>Security is our priority</small>
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Local Bootstrap JS -->
    <script src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
displayFooter();
?>