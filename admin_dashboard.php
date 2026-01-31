<?php
require_once 'db_connection.php';
require_once 'session_manager.php';
requireAdmin();

$db = getDB();

// Get statistics
$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');

// Today's attendance summary
$todaySummary = $db->query("
    SELECT 
        COUNT(*) as total_teachers,
        SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late,
        SUM(CASE WHEN logout_time IS NULL THEN 1 ELSE 0 END) as still_present
    FROM attendance 
    WHERE date = '$today'
")->fetch();

// Monthly statistics
$monthlyStats = $db->query("
    SELECT 
        COUNT(DISTINCT teacher_id) as active_teachers,
        COUNT(*) as total_logins,
        AVG(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) * 100 as punctuality_rate
    FROM attendance 
    WHERE date BETWEEN '$monthStart' AND '$monthEnd'
")->fetch();

// Recent attendance
$recentAttendance = $db->query("
    SELECT a.*, t.name 
    FROM attendance a 
    JOIN teachers t ON a.teacher_id = t.id 
    WHERE a.date = '$today' 
    ORDER BY a.login_time DESC 
    LIMIT 10
")->fetchAll();

// Total teachers count
$totalTeachers = $db->query("SELECT COUNT(*) as count FROM teachers WHERE is_admin = 0")->fetch()['count'];
?>
<?php require_once 'includes/header.php'; displayHeader('Admin Dashboard'); ?>

<style>
    .admin-navbar {
        background-color: #dc3545;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .admin-navbar .navbar-brand, .admin-navbar .nav-link {
        color: white !important;
    }
    
    .admin-navbar .nav-link:hover {
        color: #ffcccb !important;
    }
    
    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        border-top: 4px solid #dc3545;
    }
    
    .stat-icon {
        font-size: 2.5rem;
        color: #dc3545;
        margin-bottom: 15px;
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: var(--primary);
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: var(--secondary);
        margin-top: 5px;
    }
    
    .dashboard-section {
        background: white;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    }
    
    .section-title {
        color: #dc3545;
        border-bottom: 2px solid #dc3545;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }
    
    .quick-actions .btn {
        margin: 5px;
        padding: 10px 15px;
    }
    
    .table th {
        background-color: #dc3545;
        color: white;
        border: none;
    }
    
    .admin-footer {
        background-color: var(--primary);
        color: var(--white);
        margin-top: 40px;
        padding: 20px 0;
        text-align: center;
    }
    
    .today-status {
        padding: 10px;
        border-radius: 5px;
        margin-bottom: 10px;
    }
    
    .status-present { background-color: #d4edda; color: #155724; }
    .status-late { background-color: #fff3cd; color: #856404; }
    .status-very-late { background-color: #f8d7da; color: #721c24; }
    .status-absent { background-color: #f8f9fa; color: #6c757d; }
</style>

<!-- Admin Navigation -->
<nav class="navbar navbar-expand-lg admin-navbar">
    <div class="container">
        <a class="navbar-brand" href="admin_dashboard.php">
            <i class="bi bi-shield-check"></i> Admin Dashboard
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="admin_dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="manage_teachers.php">
                        <i class="bi bi-people"></i> Manage Teachers
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="reports.php">
                        <i class="bi bi-file-earmark-text"></i> Reports
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="change_password.php">
                        <i class="bi bi-key"></i> Change Password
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

<!-- Admin Dashboard Content -->
<div class="container mt-4">
    <!-- Welcome Section -->
    <div class="dashboard-section">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h3 style="color: #dc3545;">
                    <i class="bi bi-shield-check"></i> Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!
                </h3>
                <p class="text-muted">
                    System Administrator | Ministry of Education - Chavuma Day Secondary School
                </p>
            </div>
            <div class="col-md-4 text-end">
                <div class="text-muted">
                    <i class="bi bi-calendar"></i> <?php echo date('l, F j, Y'); ?><br>
                    <i class="bi bi-clock"></i> <?php echo date('h:i A'); ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-3">
            <div class="stat-card text-center">
                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-number"><?php echo $totalTeachers; ?></div>
                <div class="stat-label">Total Teachers</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card text-center">
                <div class="stat-icon">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div class="stat-number"><?php echo $todaySummary['total_teachers'] ?? 0; ?></div>
                <div class="stat-label">Present Today</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card text-center">
                <div class="stat-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="stat-number">
                    <?php echo round($monthlyStats['punctuality_rate'] ?? 0, 1); ?>%
                </div>
                <div class="stat-label">Punctuality Rate</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card text-center">
                <div class="stat-icon">
                    <i class="bi bi-file-text"></i>
                </div>
                <div class="stat-number"><?php echo $monthlyStats['total_logins'] ?? 0; ?></div>
                <div class="stat-label">This Month's Logins</div>
            </div>
        </div>
    </div>
    
    <!-- Today's Overview -->
    <div class="row">
        <div class="col-md-8">
            <div class="dashboard-section">
                <h4 class="section-title">
                    <i class="bi bi-calendar-day"></i> Today's Attendance Overview
                </h4>
                
                <?php if ($recentAttendance): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Teacher</th>
                                    <th>Login Time</th>
                                    <th>Logout Time</th>
                                    <th>Status</th>
                                    <th>Hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentAttendance as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                                        <td><?php echo date('h:i A', strtotime($record['login_time'])); ?></td>
                                        <td>
                                            <?php echo $record['logout_time'] ? date('h:i A', strtotime($record['logout_time'])) : '--'; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $statusClass = 'status-present';
                                            if ($record['status'] == 'Late') $statusClass = 'status-late';
                                            if ($record['status'] == 'Very Late') $statusClass = 'status-very-late';
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>">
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
                        <a href="reports.php" class="btn btn-outline-danger">
                            <i class="bi bi-file-earmark-text"></i> Generate Today's Report
                        </a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        No attendance records for today yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Quick Actions -->
            <div class="dashboard-section">
                <h4 class="section-title">
                    <i class="bi bi-lightning"></i> Quick Actions
                </h4>
                <div class="quick-actions">
                    <a href="manage_teachers.php" class="btn btn-danger w-100 mb-2">
                        <i class="bi bi-person-plus"></i> Add New Teacher
                    </a>
                    <a href="reports.php" class="btn btn-outline-danger w-100 mb-2">
                        <i class="bi bi-file-pdf"></i> Generate Reports
                    </a>
                    <a href="manage_teachers.php" class="btn btn-outline-danger w-100 mb-2">
                        <i class="bi bi-people"></i> View All Teachers
                    </a>
                    <a href="database_backup.php" class="btn btn-outline-danger w-100 mb-2">
    <i class="bi bi-database"></i> Backup Database
</a>
                </div>
            </div>
            
            <!-- Today's Statistics -->
            <div class="dashboard-section">
                <h4 class="section-title">
                    <i class="bi bi-bar-chart"></i> Today's Stats
                </h4>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>On Time</span>
                        <span><?php echo $todaySummary['on_time'] ?? 0; ?></span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-success" 
                             style="width: <?php echo $todaySummary['total_teachers'] > 0 ? ($todaySummary['on_time'] / $todaySummary['total_teachers'] * 100) : 0; ?>%">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Late</span>
                        <span><?php echo $todaySummary['late'] ?? 0; ?></span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-warning" 
                             style="width: <?php echo $todaySummary['total_teachers'] > 0 ? ($todaySummary['late'] / $todaySummary['total_teachers'] * 100) : 0; ?>%">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Very Late</span>
                        <span><?php echo $todaySummary['very_late'] ?? 0; ?></span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-danger" 
                             style="width: <?php echo $todaySummary['total_teachers'] > 0 ? ($todaySummary['very_late'] / $todaySummary['total_teachers'] * 100) : 0; ?>%">
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    <strong>Still Present:</strong> <?php echo $todaySummary['still_present'] ?? 0; ?> teachers<br>
                    <small>Classes end at 1:50 PM</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Admin Footer -->
<div class="admin-footer">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h5>Ministry of Education</h5>
                <p>Chavuma Day Secondary School<br>
                Administrative Control Panel</p>
            </div>
            <div class="col-md-6 text-end">
                <p class="mb-0">
                    &copy; <?php echo date('Y'); ?> Ministry of Education<br>
                    Chavuma Day Secondary School<br>
                    <small>System Version 1.0 | Admin Access</small>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Local Bootstrap JS -->
<script src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>