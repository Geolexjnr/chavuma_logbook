<?php
require_once 'db_connection.php';
require_once 'session_manager.php';
require_once 'includes/functions.php';
requireLogin();

$db = getDB();
$teacher_id = getCurrentUserId();

// Get teacher details
$stmt = $db->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    header('Location: logout.php');
    exit();
}

// Get statistics
$stats = getTeacherStats($teacher_id);

// Get recent attendance (last 5)
$recentStmt = $db->prepare("
    SELECT * FROM attendance 
    WHERE teacher_id = ? 
    ORDER BY date DESC 
    LIMIT 5
");
$recentStmt->execute([$teacher_id]);
$recentAttendance = $recentStmt->fetchAll();

// Handle profile update
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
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
        $_SESSION['name'] = $name;
        
        $message = "Profile updated successfully!";
    }
}
?>
<?php require_once 'includes/header.php'; displayHeader('My Profile'); ?>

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
    
    .edit-profile-btn {
        background-color: var(--primary);
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 5px;
        font-weight: 600;
        transition: background-color 0.3s;
    }
    
    .edit-profile-btn:hover {
        background-color: var(--secondary);
        color: white;
    }
    
    .back-btn {
        background-color: var(--secondary);
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 5px;
        font-weight: 600;
        transition: background-color 0.3s;
        text-decoration: none;
        display: inline-block;
    }
    
    .back-btn:hover {
        background-color: #666;
        color: white;
    }
    
    .modal-header {
        background-color: var(--primary);
        color: white;
    }
</style>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--primary);">
    <div class="container">
        <a class="navbar-brand" href="teacher_dashboard.php">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="teacher_dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="attendance_history.php">
                        <i class="bi bi-calendar-check"></i> Attendance
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="teacher_profile.php">
                        <i class="bi bi-person-circle"></i> My Profile
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="change_password.php">
                        <i class="bi bi-key"></i> Password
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

<!-- Profile Header -->
<div class="profile-header">
    <div class="container text-center">
        <div class="profile-avatar">
            <i class="bi bi-person-circle"></i>
        </div>
        <h2><?php echo htmlspecialchars($teacher['name']); ?></h2>
        <p class="mb-0">
            <i class="bi bi-person-badge"></i> Teacher Account
            <?php if ($teacher['is_admin']): ?>
                <span class="badge bg-danger ms-2">Administrator</span>
            <?php endif; ?>
        </p>
        <p class="mb-0">
            <i class="bi bi-journal-bookmark"></i> Ministry of Education - Chavuma Day Secondary School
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
        <!-- Left Column: Profile Info -->
        <div class="col-md-8">
            <!-- Personal Information -->
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-person-lines-fill"></i> Personal Information
                </h4>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-item">
                            <div class="info-label">Full Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($teacher['name']); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Username</div>
                            <div class="info-value">
                                <code><?php echo htmlspecialchars($teacher['username']); ?></code>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Account Type</div>
                            <div class="info-value">
                                <?php if ($teacher['is_admin']): ?>
                                    <span class="badge bg-danger">Administrator</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Teacher</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="info-item">
                            <div class="info-label">Email Address</div>
                            <div class="info-value">
                                <?php echo $teacher['email'] ? htmlspecialchars($teacher['email']) : '<span class="text-muted">Not set</span>'; ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Phone Number</div>
                            <div class="info-value">
                                <?php echo $teacher['phone'] ? htmlspecialchars($teacher['phone']) : '<span class="text-muted">Not set</span>'; ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Member Since</div>
                            <div class="info-value">
                                <?php echo date('F j, Y', strtotime($teacher['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <button type="button" class="edit-profile-btn" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="bi bi-pencil"></i> Edit Profile Information
                    </button>
                </div>
            </div>
            
            <!-- Attendance Statistics -->
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-bar-chart"></i> Attendance Statistics (This Month)
                </h4>
                
                <div class="row text-center">
                    <div class="col-6 col-md-3 mb-3">
                        <div class="stat-badge">
                            <?php echo $stats['total_days'] ?? 0; ?> Days
                        </div>
                        <div class="text-muted mt-1">Total Present</div>
                    </div>
                    
                    <div class="col-6 col-md-3 mb-3">
                        <div class="stat-badge" style="background-color: #28a745;">
                            <?php echo $stats['on_time_days'] ?? 0; ?> Days
                        </div>
                        <div class="text-muted mt-1">On Time</div>
                    </div>
                    
                    <div class="col-6 col-md-3 mb-3">
                        <div class="stat-badge" style="background-color: #ffc107;">
                            <?php echo $stats['late_days'] ?? 0; ?> Days
                        </div>
                        <div class="text-muted mt-1">Late</div>
                    </div>
                    
                    <div class="col-6 col-md-3 mb-3">
                        <div class="stat-badge" style="background-color: #dc3545;">
                            <?php echo $stats['very_late_days'] ?? 0; ?> Days
                        </div>
                        <div class="text-muted mt-1">Very Late</div>
                    </div>
                </div>
                
                <?php if ($stats['total_days'] > 0): ?>
                    <div class="mt-4">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Punctuality Rate</span>
                            <span><?php echo round(($stats['on_time_days'] / $stats['total_days']) * 100, 1); ?>%</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-success" 
                                 style="width: <?php echo ($stats['on_time_days'] / $stats['total_days']) * 100; ?>%">
                            </div>
                        </div>
                        <small class="text-muted">Percentage of days you arrived on time</small>
                    </div>
                <?php endif; ?>
                
                <div class="text-center mt-4">
                    <a href="attendance_history.php" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-check"></i> View Full Attendance History
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Quick Stats & Actions -->
        <div class="col-md-4">
            <!-- Account Status -->
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-shield-check"></i> Account Status
                </h4>
                
                <div class="info-item">
                    <div class="info-label">Account Status</div>
                    <div class="info-value">
                        <span class="badge bg-success">Active</span>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Last Password Change</div>
                    <div class="info-value">
                        <?php echo $teacher['updated_at'] ? date('M j, Y', strtotime($teacher['updated_at'])) : 'Never'; ?>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Force Password Change</div>
                    <div class="info-value">
                        <?php echo $teacher['force_password_change'] ? 
                            '<span class="badge bg-warning">Required</span>' : 
                            '<span class="badge bg-success">Not Required</span>'; ?>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="change_password.php" class="btn btn-outline-primary w-100 mb-2">
                        <i class="bi bi-key"></i> Change Password
                    </a>
                </div>
            </div>
            
            <!-- Recent Attendance -->
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-clock-history"></i> Recent Attendance
                </h4>
                
                <?php if ($recentAttendance): ?>
                    <div class="list-group">
                        <?php foreach ($recentAttendance as $record): ?>
                            <div class="list-group-item border-0 py-2 px-0">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <small><?php echo date('M j', strtotime($record['date'])); ?></small>
                                        <div class="small">
                                            <?php echo formatTime($record['login_time']); ?> 
                                            <?php if ($record['logout_time']): ?>
                                                - <?php echo formatTime($record['logout_time']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $record['status'])); ?>">
                                            <?php echo $record['status']; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-3">
                        <i class="bi bi-calendar-x" style="font-size: 2rem;"></i>
                        <p class="mt-2">No attendance records yet</p>
                    </div>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="attendance_history.php" class="btn btn-sm btn-outline-secondary">
                        View All Records
                    </a>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="profile-card">
                <h4 class="profile-section-title">
                    <i class="bi bi-lightning"></i> Quick Actions
                </h4>
                
                <div class="d-grid gap-2">
                    <a href="teacher_dashboard.php" class="btn btn-outline-primary">
                        <i class="bi bi-speedometer2"></i> Go to Dashboard
                    </a>
                    <a href="attendance_history.php" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-check"></i> Attendance History
                    </a>
                    <a href="change_password.php" class="btn btn-outline-primary">
                        <i class="bi bi-key"></i> Change Password
                    </a>
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#helpModal">
                        <i class="bi bi-question-circle"></i> Help & Support
                    </button>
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
                <div class="modal-header">
                    <h5 class="modal-title">Edit Profile Information</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="name" 
                               value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" 
                               value="<?php echo htmlspecialchars($teacher['email'] ?? ''); ?>">
                        <small class="text-muted">Enter a valid email address</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?php echo htmlspecialchars($teacher['phone'] ?? ''); ?>">
                        <small class="text-muted">Format: 097XXXXXXX</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Note:</strong> Username cannot be changed. Contact administrator for username changes.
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

<!-- Help Modal -->
<div class="modal fade" id="helpModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Help & Support</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>Profile Management:</h6>
                <ul>
                    <li>Update your personal information as needed</li>
                    <li>Keep your email and phone number current</li>
                    <li>Change your password regularly for security</li>
                </ul>
                
                <h6>Attendance Rules:</h6>
                <ul>
                    <li>Login before 7:30 AM to be marked "On Time"</li>
                    <li>Login 7:30-8:00 AM = "Late"</li>
                    <li>Login after 8:00 AM = "Very Late"</li>
                    <li>Logout after 1:50 PM when leaving school</li>
                </ul>
                
                <div class="alert alert-warning">
                    <strong>Contact Support:</strong><br>
                    For any issues with your account or the system, contact the school administration.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; displayFooter(); ?>