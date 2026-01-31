<?php
require_once 'db_connection.php';
require_once 'session_manager.php';

// Redirect if not logged in or if admin accessing teacher area
if (!isLoggedIn()) {
    header('Location: teacher_login.php');
    exit();
}

if (isAdmin() && (!isset($_SESSION['login_type']) || $_SESSION['login_type'] === 'admin')) {
    // If admin logged in via admin login, redirect to admin dashboard
    header('Location: admin_dashboard.php');
    exit();
}

// Handle logout with time restriction
if (isset($_GET['logout'])) {
    $db = getDB();
    $today = date('Y-m-d');
    $currentTime = date('H:i:s');
    
    // Check if current time is after 13:50 (1:50 PM)
    if ($currentTime >= SCHOOL_END_TIME) {
        $logoutTime = date('Y-m-d H:i:s');
        
        // Calculate total hours
        $stmt = $db->prepare("
            SELECT login_time FROM attendance 
            WHERE teacher_id = ? AND date = ? AND logout_time IS NULL
        ");
        $stmt->execute([getCurrentUserId(), $today]);
        $attendance = $stmt->fetch();
        
        if ($attendance) {
            $loginTime = new DateTime($attendance['login_time']);
            $logoutTimeObj = new DateTime($logoutTime);
            $interval = $loginTime->diff($logoutTimeObj);
            $totalHours = $interval->h + ($interval->i / 60);
            
            $updateStmt = $db->prepare("
                UPDATE attendance 
                SET logout_time = ?, total_hours = ?
                WHERE teacher_id = ? AND date = ? AND logout_time IS NULL
            ");
            $updateStmt->execute([$logoutTime, $totalHours, getCurrentUserId(), $today]);
            
            session_destroy();
            header('Location: teacher_login.php');
            exit();
        }
    } else {
        // If trying to logout before 13:50, show error
        header('Location: teacher_dashboard.php?error=early_logout');
        exit();
    }
}

// Get today's attendance
$db = getDB();
$today = date('Y-m-d');
$stmt = $db->prepare("
    SELECT * FROM attendance 
    WHERE teacher_id = ? AND date = ?
    ORDER BY login_time DESC LIMIT 1
");
$stmt->execute([getCurrentUserId(), $today]);
$todayAttendance = $stmt->fetch();

// Get recent attendance (last 7 days)
$recentStmt = $db->prepare("
    SELECT * FROM attendance 
    WHERE teacher_id = ? 
    ORDER BY date DESC 
    LIMIT 7
");
$recentStmt->execute([getCurrentUserId()]);
$recentAttendance = $recentStmt->fetchAll();

// Statistics for this month
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$statsStmt = $db->prepare("
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time_days,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late_days,
        AVG(total_hours) as avg_hours
    FROM attendance 
    WHERE teacher_id = ? AND date BETWEEN ? AND ?
");
$statsStmt->execute([getCurrentUserId(), $monthStart, $monthEnd]);
$stats = $statsStmt->fetch();

// Check if current time allows logout
$currentTime = date('H:i:s');
$canLogoutNow = ($currentTime >= SCHOOL_END_TIME);

// Check for early logout error
$errorMessage = '';
if (isset($_GET['error']) && $_GET['error'] === 'early_logout') {
    $errorMessage = 'You can only logout after 1:50 PM. Current time: ' . date('h:i A');
}
?>
<?php require_once 'includes/header.php'; displayHeader('Teacher Dashboard'); ?>

<style>
    .navbar {
        background-color: var(--primary);
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .navbar-brand, .nav-link {
        color: var(--white) !important;
    }
    
    .nav-link:hover {
        color: var(--secondary) !important;
    }
    
    .dashboard-header {
        background-color: var(--white);
        padding: 20px 0;
        margin-bottom: 30px;
        border-bottom: 2px solid var(--primary);
    }
    
    .card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        margin-bottom: 20px;
        transition: transform 0.2s;
    }
    
    .card:hover {
        transform: translateY(-2px);
    }
    
    .card-header {
        background-color: var(--white);
        border-bottom: 2px solid var(--primary);
        color: var(--primary);
        font-weight: 600;
        padding: 15px 20px;
    }
    
    .status-badge {
        padding: 5px 15px;
        border-radius: 20px;
        font-weight: 600;
        display: inline-block;
    }
    
    .status-ontime {
        background-color: #d4edda;
        color: #155724;
    }
    
    .status-late {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .status-verylate {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .btn-logout {
        background-color: var(--secondary);
        color: var(--white);
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        transition: background-color 0.3s;
        width: 100%;
        margin-top: 10px;
    }
    
    .btn-logout:hover {
        background-color: #666;
    }
    
    .stat-box {
        text-align: center;
        padding: 15px;
        border-radius: 8px;
        background-color: var(--white);
        margin-bottom: 15px;
        border: 1px solid #dee2e6;
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: bold;
        color: var(--primary);
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: var(--secondary);
    }
    
    .table th {
        background-color: var(--primary);
        color: var(--white);
        border: none;
    }
    
    footer {
        background-color: var(--primary);
        color: var(--white);
        margin-top: 40px;
        padding: 20px 0;
    }
    
    .welcome-box {
        background: linear-gradient(135deg, var(--primary) 0%, #333 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .time-indicator {
        background-color: #e9f7fe;
        border-left: 4px solid #3498db;
        padding: 10px 15px;
        border-radius: 4px;
        margin-bottom: 15px;
    }
</style>

<!-- Navigation -->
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
                    <a class="nav-link" href="?logout=true" onclick="return confirm('Are you sure you want to logout?')">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Dashboard Header -->
<div class="dashboard-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h3 style="color: var(--primary); margin: 0;">
                    Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!
                </h3>
                <p class="text-muted mb-0">
                    <i class="bi bi-person-circle"></i> Teacher Account
                </p>
            </div>
            <div class="col-md-6 text-end">
                <div class="time-indicator">
                    <i class="bi bi-calendar"></i> <?php echo date('l, F j, Y'); ?><br>
                    <i class="bi bi-clock"></i> <span id="current-time"><?php echo date('h:i A'); ?></span>
                    <?php if ($canLogoutNow): ?>
                        <span class="badge bg-success ms-2">Logout Allowed</span>
                    <?php else: ?>
                        <span class="badge bg-warning ms-2">Logout after 1:50 PM</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="container">
    <?php if ($errorMessage): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle"></i> <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Today's Status Row -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-calendar-day"></i> Today's Attendance Status
                </div>
                <div class="card-body">
                    <?php if ($todayAttendance): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Login Details:</h5>
                                <p><strong>Login Time:</strong><br>
                                <span class="h4" style="color: var(--primary);">
                                    <?php echo date('h:i A', strtotime($todayAttendance['login_time'])); ?>
                                </span></p>
                                
                                <?php if ($todayAttendance['logout_time']): ?>
                                    <p><strong>Logout Time:</strong><br>
                                    <span class="h4" style="color: var(--primary);">
                                        <?php echo date('h:i A', strtotime($todayAttendance['logout_time'])); ?>
                                    </span></p>
                                    
                                    <p><strong>Total Hours Worked:</strong><br>
                                    <span class="h4" style="color: var(--primary);">
                                        <?php echo number_format($todayAttendance['total_hours'], 2); ?> hrs
                                    </span></p>
                                <?php else: ?>
                                    <p><strong>Current Status:</strong><br>
                                    <span class="h4">
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $todayAttendance['status'])); ?>">
                                            <?php echo $todayAttendance['status']; ?>
                                        </span>
                                    </span></p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <h6><i class="bi bi-info-circle"></i> School Schedule:</h6>
                                    <ul class="mb-0">
                                        <li>Start Time: 7:00 AM</li>
                                        <li>Late after: 7:30 AM</li>
                                        <li>Very Late after: 8:00 AM</li>
                                        <li>Classes End: 1:50 PM</li>
                                        <li>Logout Allowed: After 1:50 PM</li>
                                    </ul>
                                </div>
                                
                                <?php if (!$todayAttendance['logout_time']): ?>
                                    <?php if ($canLogoutNow): ?>
                                        <div class="d-grid">
                                            <a href="?logout=true" class="btn btn-logout" 
                                               onclick="return confirm('Are you sure you want to logout for the day?')">
                                                <i class="bi bi-box-arrow-left"></i> Logout for Today
                                            </a>
                                            <small class="text-muted mt-2 text-center">
                                                Click logout when leaving school
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="bi bi-clock"></i> 
                                            <strong>Logout Time Restriction:</strong><br>
                                            You can only logout after 1:50 PM<br>
                                            Current time: <?php echo date('h:i A'); ?><br>
                                            <small>Classes end at 1:50 PM. Please wait until then to logout.</small>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="alert alert-success">
                                        <i class="bi bi-check-circle"></i>
                                        You have logged out for today. You can login again tomorrow.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <h5><i class="bi bi-exclamation-triangle"></i> No Attendance Recorded Today</h5>
                            <p>You have not logged in today. Please use the login page to record your attendance.</p>
                            <a href="teacher_login.php" class="btn btn-primary">
                                <i class="bi bi-box-arrow-in-right"></i> Go to Login Page
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-bar-chart"></i> This Month's Statistics
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="stat-box">
                                <div class="stat-value"><?php echo $stats['total_days'] ?? 0; ?></div>
                                <div class="stat-label">Days Present</div>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-box">
                                <div class="stat-value">
                                    <?php echo $stats['on_time_days'] ?? 0; ?>
                                </div>
                                <div class="stat-label">On Time Days</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-box">
                                <div class="stat-value"><?php echo $stats['late_days'] ?? 0; ?></div>
                                <div class="stat-label">Late Days</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-box">
                                <div class="stat-value"><?php echo $stats['very_late_days'] ?? 0; ?></div>
                                <div class="stat-label">Very Late Days</div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($stats['total_days'] > 0): ?>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Punctuality Rate</span>
                                <span><?php echo round(($stats['on_time_days'] / $stats['total_days']) * 100, 1); ?>%</span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-success" 
                                     style="width: <?php echo ($stats['on_time_days'] / $stats['total_days']) * 100; ?>%">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Attendance -->
    <div class="card">
        <div class="card-header">
            <i class="bi bi-clock-history"></i> Recent Attendance (Last 7 Days)
        </div>
        <div class="card-body">
            <?php if ($recentAttendance): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Login Time</th>
                                <th>Logout Time</th>
                                <th>Status</th>
                                <th>Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAttendance as $record): ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo date('D', strtotime($record['date'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($record['login_time'])); ?></td>
                                    <td>
                                        <?php echo $record['logout_time'] ? date('h:i A', strtotime($record['logout_time'])) : '--'; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $record['status'])); ?>">
                                            <?php echo $record['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $record['total_hours'] ? number_format($record['total_hours'], 2) . ' hrs' : '--'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-center mt-3">
                    <a href="attendance_history.php" class="btn btn-outline-primary">
                        <i class="bi bi-list-ul"></i> View Full Attendance History
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    No attendance records found for the past 7 days.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mt-4">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-calendar-check" style="font-size: 2rem; color: var(--primary);"></i>
                <h5 class="mt-3">My Attendance</h5>
                <a href="attendance_history.php" class="btn btn-outline-primary btn-sm">
                    View History
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-key" style="font-size: 2rem; color: var(--primary);"></i>
                <h5 class="mt-3">Security</h5>
                <a href="change_password.php" class="btn btn-outline-primary btn-sm">
                    Change Password
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-person-circle" style="font-size: 2rem; color: var(--primary);"></i>
                <h5 class="mt-3">My Profile</h5>
                <a href="teacher_profile.php" class="btn btn-outline-primary btn-sm">
                    View Profile
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="bi bi-question-circle" style="font-size: 2rem; color: var(--primary);"></i>
                <h5 class="mt-3">Help</h5>
                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#helpModal">
                    View Guide
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Help Modal -->
<div class="modal fade" id="helpModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: var(--primary); color: white;">
                <h5 class="modal-title">Teacher Log Book Guide</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>How to use the system:</h6>
                <ol>
                    <li><strong>Login:</strong> Login when you arrive at school (before 7:30 AM)</li>
                    <li><strong>Work:</strong> Teach and perform your duties</li>
                    <li><strong>Logout:</strong> Logout when leaving school (after 1:50 PM)</li>
                    <li><strong>Repeat:</strong> Login again the next day</li>
                </ol>
                
                <h6>Important Notes:</h6>
                <ul>
                    <li>Login after 7:30 AM is marked as <span class="badge bg-warning">Late</span></li>
                    <li>Login after 8:00 AM is marked as <span class="badge bg-danger">Very Late</span></li>
                    <li>You can only login once per day</li>
                    <li>You must logout before leaving (after 1:50 PM)</li>
                    <li>Contact admin if you forget to logout</li>
                </ul>
                
                <div class="alert alert-info">
                    <strong>Ministry of Education - Chavuma Day Secondary School</strong><br>
                    This system helps track teacher attendance for better school management.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
displayFooter();
?>