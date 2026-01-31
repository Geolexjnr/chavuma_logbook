<?php
/**
 * Setup Teacher Profile Page and Update Dashboard
 */

echo "<h2>Setting up Teacher Profile Page...</h2>";

// 1. Create teacher_profile.php
$profile_content = '<?php
require_once "db_connection.php";
require_once "session_manager.php";
require_once "includes/functions.php";
requireLogin();

$db = getDB();
$teacher_id = getCurrentUserId();

// Get teacher details
$stmt = $db->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    header("Location: logout.php");
    exit();
}

// Get statistics
$stats = getTeacherStats($teacher_id);

// Handle profile update
$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    
    // Validate
    if (empty($name)) {
        $error = "Name is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
        $error = "Invalid email format.";
    } else {
        // Update profile
        $updateStmt = $db->prepare("
            UPDATE teachers 
            SET name = ?, email = ?, phone = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $updateStmt->execute([$name, $email, $phone, $teacher_id]);
        
        // Update session
        $_SESSION["name"] = $name;
        
        $message = "Profile updated successfully!";
    }
}
?>
<?php require_once "includes/header.php"; displayHeader("My Profile"); ?>

<style>
    .profile-header {
        background: linear-gradient(135deg, var(--primary) 0%, #333 100%);
        color: white;
        padding: 30px 0;
        margin-bottom: 30px;
        border-radius: 0 0 10px 10px;
    }
    
    .profile-avatar {
        width: 120px;
        height: 120px;
        background-color: rgba(255,255,255,0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        margin: 0 auto 20px;
        border: 4px solid white;
    }
    
    .profile-card {
        background: white;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        border-top: 4px solid var(--primary);
    }
    
    .profile-section-title {
        color: var(--primary);
        border-bottom: 2px solid var(--primary);
        padding-bottom: 10px;
        margin-bottom: 20px;
    }
    
    .info-item {
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }
    
    .info-label {
        font-weight: 600;
        color: var(--primary);
        margin-bottom: 5px;
    }
    
    .info-value {
        color: #333;
    }
    
    .stat-badge {
        background-color: var(--primary);
        color: white;
        padding: 8px 15px;
        border-radius: 20px;
        font-weight: 600;
        display: inline-block;
        margin: 5px;
    }
</style>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--primary);">
    <div class="container">
        <a class="navbar-brand" href="teacher_dashboard.php">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</nav>

<!-- Profile Header -->
<div class="profile-header">
    <div class="container text-center">
        <div class="profile-avatar">
            <i class="bi bi-person-circle"></i>
        </div>
        <h2><?php echo htmlspecialchars($teacher["name"]); ?></h2>
        <p class="mb-0">
            <i class="bi bi-person-badge"></i> Teacher Account
            <?php if ($teacher["is_admin"]): ?>
                <span class="badge bg-danger ms-2">Administrator</span>
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="container">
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
    
    <div class="row">
        <div class="col-md-8">
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-person-lines-fill"></i> Personal Information
                </h4>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-item">
                            <div class="info-label">Full Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($teacher["name"]); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Username</div>
                            <div class="info-value">
                                <code><?php echo htmlspecialchars($teacher["username"]); ?></code>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="info-item">
                            <div class="info-label">Email Address</div>
                            <div class="info-value">
                                <?php echo $teacher["email"] ? htmlspecialchars($teacher["email"]) : "<span class=\"text-muted\">Not set</span>"; ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Phone Number</div>
                            <div class="info-value">
                                <?php echo $teacher["phone"] ? htmlspecialchars($teacher["phone"]) : "<span class=\"text-muted\">Not set</span>"; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="bi bi-pencil"></i> Edit Profile
                    </button>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-bar-chart"></i> Statistics (This Month)
                </h4>
                
                <div class="text-center">
                    <div class="stat-badge">
                        <?php echo $stats["total_days"] ?? 0; ?> Days
                    </div>
                    <div class="stat-badge" style="background-color: #28a745;">
                        <?php echo $stats["on_time_days"] ?? 0; ?> On Time
                    </div>
                    <div class="stat-badge" style="background-color: #ffc107;">
                        <?php echo $stats["late_days"] ?? 0; ?> Late
                    </div>
                    <div class="stat-badge" style="background-color: #dc3545;">
                        <?php echo $stats["very_late_days"] ?? 0; ?> Very Late
                    </div>
                </div>
            </div>
            
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-lightning"></i> Quick Actions
                </h4>
                
                <div class="d-grid gap-2">
                    <a href="teacher_dashboard.php" class="btn btn-outline-primary">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a href="attendance_history.php" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-check"></i> Attendance
                    </a>
                    <a href="change_password.php" class="btn btn-outline-primary">
                        <i class="bi bi-key"></i> Change Password
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header" style="background-color: var(--primary); color: white;">
                    <h5 class="modal-title">Edit Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="name" 
                               value="<?php echo htmlspecialchars($teacher["name"]); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" 
                               value="<?php echo htmlspecialchars($teacher["email"] ?? ""); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?php echo htmlspecialchars($teacher["phone"] ?? ""); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; displayFooter(); ?>';

file_put_contents('teacher_profile.php', $profile_content);
echo "✓ Created: teacher_profile.php<br>";

// 2. Update teacher_dashboard.php navigation
$dashboard_file = 'teacher_dashboard.php';
if (file_exists($dashboard_file)) {
    $content = file_get_contents($dashboard_file);
    
    // Update navigation to include profile link
    $new_navigation = '<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="teacher_dashboard.php">
            <i class="bi bi-journal-bookmark"></i> Teacher Log Book
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="teacher_dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="attendance_history.php">
                        <i class="bi bi-calendar-check"></i> My Attendance
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="teacher_profile.php">
                        <i class="bi bi-person-circle"></i> My Profile
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="change_password.php">
                        <i class="bi bi-key"></i> Change Password
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="?logout=true" onclick="return confirm(\'Are you sure you want to logout?\')">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>';
    
    // Replace old navigation
    $content = preg_replace('/<!-- Navigation -->.*?<\/nav>/s', $new_navigation, $content);
    
    // Update Quick Actions section
    $quick_actions_pattern = '/<div class="col-md-3">\s*<div class="card text-center">\s*<div class="card-body">\s*<i class="bi bi-person-circle"[^>]*><\/i>\s*<h5 class="mt-3">My Profile<\/h5>\s*<button[^>]*>Coming Soon<\/button>/s';
    $new_quick_actions = '<div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-person-circle" style="font-size: 2rem; color: var(--primary);"></i>
                <h5 class="mt-3">My Profile</h5>
                <a href="teacher_profile.php" class="btn btn-outline-primary btn-sm">
                    View Profile
                </a>
            </div>
        </div>
    </div>';
    
    $content = preg_replace($quick_actions_pattern, $new_quick_actions, $content);
    
    file_put_contents($dashboard_file, $content);
    echo "✓ Updated: teacher_dashboard.php<br>";
} else {
    echo "✗ Could not find teacher_dashboard.php<br>";
}

echo "<h3 style='color: green;'>✅ Teacher Profile Setup Complete!</h3>";
echo "<p>The profile page has been created and the dashboard has been updated.</p>";

echo '<div style="margin: 20px 0;">';
echo '<a href="teacher_dashboard.php" style="display: inline-block; padding: 15px 30px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 10px;">Go to Teacher Dashboard</a>';
echo '<a href="teacher_profile.php" style="display: inline-block; padding: 15px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px;">Go to My Profile</a>';
echo '</div>';

echo "<h4>Features Added:</h4>";
echo "<ul>";
echo "<li>✓ Complete teacher profile page</li>";
echo "<li>✓ View personal information</li>";
echo "<li>✓ Update profile (name, email, phone)</li>";
echo "<li>✓ View attendance statistics</li>";
echo "<li>✓ Updated navigation in dashboard</li>";
echo "<li>✓ Active profile link in quick actions</li>";
echo "</ul>";
?>