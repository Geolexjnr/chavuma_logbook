<?php
require_once 'db_connection.php';
require_once 'session_manager.php';
require_once 'includes/functions.php';
requireLogin();

$db = getDB();
$teacher_id = getCurrentUserId();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Date filters
$filter_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$filter_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$query = "SELECT * FROM attendance WHERE teacher_id = ?";
$params = [$teacher_id];

if (!empty($filter_month)) {
    $query .= " AND DATE_FORMAT(date, '%Y-%m') = ?";
    $params[] = $filter_month;
}

if (!empty($filter_year) && empty($filter_month)) {
    $query .= " AND YEAR(date) = ?";
    $params[] = $filter_year;
}

if (!empty($filter_status)) {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM ($query) as count_query";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch()['total'];
$total_pages = ceil($total_records / $per_page);

// Add ordering and pagination
$query .= " ORDER BY date DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

// Get attendance records
$stmt = $db->prepare($query);
$stmt->execute($params);
$attendance = $stmt->fetchAll();

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late,
        AVG(total_hours) as avg_hours,
        MIN(date) as first_date,
        MAX(date) as last_date
    FROM attendance 
    WHERE teacher_id = ?
";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([$teacher_id]);
$stats = $stats_stmt->fetch();

// Get available months/years for filter
$months_stmt = $db->prepare("
    SELECT DISTINCT DATE_FORMAT(date, '%Y-%m') as month 
    FROM attendance 
    WHERE teacher_id = ? 
    ORDER BY month DESC
");
$months_stmt->execute([$teacher_id]);
$available_months = $months_stmt->fetchAll();

$years_stmt = $db->prepare("
    SELECT DISTINCT YEAR(date) as year 
    FROM attendance 
    WHERE teacher_id = ? 
    ORDER BY year DESC
");
$years_stmt->execute([$teacher_id]);
$available_years = $years_stmt->fetchAll();
?>
<?php require_once 'includes/header.php'; displayHeader('My Attendance History'); ?>

<style>
    .filter-card {
        background-color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    }
    
    .stats-card {
        background: linear-gradient(135deg, var(--primary) 0%, #333 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .table th {
        background-color: var(--primary);
        color: white;
        border: none;
    }
    
    .pagination .page-link {
        color: var(--primary);
    }
    
    .pagination .page-item.active .page-link {
        background-color: var(--primary);
        border-color: var(--primary);
    }
    
    .nav-tabs .nav-link.active {
        background-color: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    
    .nav-tabs .nav-link {
        color: var(--primary);
    }
    
    .no-records {
        text-align: center;
        padding: 50px;
        color: #6c757d;
    }
    
    .export-buttons {
        margin-top: 20px;
        text-align: center;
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
                    <a class="nav-link active" href="attendance_history.php">
                        <i class="bi bi-calendar-check"></i> My Attendance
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

<div class="container mt-4">
    <h2 class="mb-4" style="color: var(--primary);">
        <i class="bi bi-calendar-check"></i> My Attendance History
    </h2>
    
    <!-- Statistics Card -->
    <div class="stats-card">
        <div class="row text-center">
            <div class="col-md-3 mb-3">
                <div class="stat-number"><?php echo $stats['total_days'] ?? 0; ?></div>
                <div class="stat-label">Total Days</div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-number"><?php echo $stats['on_time'] ?? 0; ?></div>
                <div class="stat-label">On Time Days</div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-number"><?php echo $stats['late'] ?? 0; ?></div>
                <div class="stat-label">Late Days</div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-number"><?php echo $stats['very_late'] ?? 0; ?></div>
                <div class="stat-label">Very Late Days</div>
            </div>
        </div>
        <?php if ($stats['avg_hours']): ?>
            <div class="text-center mt-2">
                <small>Average Hours/Day: <?php echo number_format($stats['avg_hours'], 2); ?> hrs</small>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Filters Card -->
    <div class="filter-card">
        <h5><i class="bi bi-filter"></i> Filter Records</h5>
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Month</label>
                <select class="form-select" name="month">
                    <option value="">All Months</option>
                    <?php foreach ($available_months as $month): ?>
                        <option value="<?php echo $month['month']; ?>" 
                            <?php echo ($month['month'] == $filter_month) ? 'selected' : ''; ?>>
                            <?php echo date('F Y', strtotime($month['month'] . '-01')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Year</label>
                <select class="form-select" name="year">
                    <option value="">All Years</option>
                    <?php foreach ($available_years as $year): ?>
                        <option value="<?php echo $year['year']; ?>" 
                            <?php echo ($year['year'] == $filter_year) ? 'selected' : ''; ?>>
                            <?php echo $year['year']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="On Time" <?php echo ($filter_status == 'On Time') ? 'selected' : ''; ?>>On Time</option>
                    <option value="Late" <?php echo ($filter_status == 'Late') ? 'selected' : ''; ?>>Late</option>
                    <option value="Very Late" <?php echo ($filter_status == 'Very Late') ? 'selected' : ''; ?>>Very Late</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </div>
        </form>
        
        <div class="mt-3">
            <a href="attendance_history.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x-circle"></i> Clear Filters
            </a>
        </div>
    </div>
    
    <!-- Attendance Records -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-list-ul"></i> Attendance Records 
                <span class="badge bg-primary"><?php echo $total_records; ?> records</span>
            </h5>
        </div>
        <div class="card-body">
            <?php if ($attendance): ?>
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
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance as $record): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo date('M j, Y', strtotime($record['date'])); ?></strong>
                                    </td>
                                    <td><?php echo date('D', strtotime($record['date'])); ?></td>
                                    <td>
                                        <?php echo formatTime($record['login_time']); ?>
                                        <?php if ($record['login_time']): ?>
                                            <br><small class="text-muted">
                                                <?php echo date('h:i:s A', strtotime($record['login_time'])); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['logout_time']): ?>
                                            <?php echo formatTime($record['logout_time']); ?>
                                            <br><small class="text-muted">
                                                <?php echo date('h:i:s A', strtotime($record['logout_time'])); ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-warning">Not logged out</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $record['status'])); ?>">
                                            <?php echo $record['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($record['total_hours']): ?>
                                            <span class="badge bg-info">
                                                <?php echo number_format($record['total_hours'], 2); ?> hrs
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="viewDetails(<?php echo $record['id']; ?>)">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&month=<?php echo $filter_month; ?>&year=<?php echo $filter_year; ?>&status=<?php echo $filter_status; ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&month=<?php echo $filter_month; ?>&year=<?php echo $filter_year; ?>&status=<?php echo $filter_status; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&month=<?php echo $filter_month; ?>&year=<?php echo $filter_year; ?>&status=<?php echo $filter_status; ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
                
                <div class="export-buttons">
                    <button class="btn btn-outline-success" onclick="exportToCSV()">
                        <i class="bi bi-file-earmark-excel"></i> Export to CSV
                    </button>
                    <button class="btn btn-outline-danger" onclick="printPage()">
                        <i class="bi bi-printer"></i> Print Report
                    </button>
                </div>
                
            <?php else: ?>
                <div class="no-records">
                    <i class="bi bi-calendar-x" style="font-size: 4rem; color: #6c757d;"></i>
                    <h4 class="mt-3">No Attendance Records Found</h4>
                    <p>You don't have any attendance records yet.</p>
                    <a href="teacher_dashboard.php" class="btn btn-primary">
                        <i class="bi bi-speedometer2"></i> Go to Dashboard
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Summary Info -->
    <div class="card mt-4">
        <div class="card-body">
            <h5><i class="bi bi-info-circle"></i> Attendance Information</h5>
            <div class="row">
                <div class="col-md-6">
                    <ul class="mb-0">
                        <li><strong>First Record:</strong> 
                            <?php echo $stats['first_date'] ? date('F j, Y', strtotime($stats['first_date'])) : 'No records'; ?>
                        </li>
                        <li><strong>Last Record:</strong> 
                            <?php echo $stats['last_date'] ? date('F j, Y', strtotime($stats['last_date'])) : 'No records'; ?>
                        </li>
                        <li><strong>Punctuality Rate:</strong> 
                            <?php 
                                $total = $stats['total_days'] ?? 0;
                                $on_time = $stats['on_time'] ?? 0;
                                echo ($total > 0) ? round(($on_time / $total) * 100, 1) . '%' : '0%'; 
                            ?>
                        </li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <ul class="mb-0">
                        <li><strong>School Hours:</strong> 7:00 AM - 1:50 PM</li>
                        <li><strong>Late After:</strong> 7:30 AM</li>
                        <li><strong>Very Late After:</strong> 8:00 AM</li>
                        <li><strong>Logout Time:</strong> After 1:50 PM</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: var(--primary); color: white;">
                <h5 class="modal-title">Attendance Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <!-- Details loaded via JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; displayFooter(); ?>

<script>
// View details function
function viewDetails(attendanceId) {
    // Show loading
    document.getElementById('detailsContent').innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Loading details...</p>
        </div>
    `;
    
    // Create modal instance
    const detailsModal = new bootstrap.Modal(document.getElementById('detailsModal'));
    detailsModal.show();
    
    // Fetch details via AJAX
    fetch(`get_attendance_details.php?id=${attendanceId}`)
        .then(response => response.text())
        .then(data => {
            document.getElementById('detailsContent').innerHTML = data;
        })
        .catch(error => {
            document.getElementById('detailsContent').innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    Error loading details. Please try again.
                </div>
            `;
        });
}

// Export to CSV
function exportToCSV() {
    // Get current filter parameters
    const params = new URLSearchParams(window.location.search);
    
    // Redirect to export script
    window.location.href = `export_attendance.php?${params.toString()}`;
}

// Print page
function printPage() {
    window.print();
}

// Update stats chart (simplified version)
document.addEventListener('DOMContentLoaded', function() {
    // Update current time
    function updateTime() {
        const now = new Date();
        document.getElementById('current-time').innerText = 
            now.toLocaleTimeString('en-US', {hour: '2-digit', minute:'2-digit', second: '2-digit'});
    }
    setInterval(updateTime, 1000);
    updateTime();
});
</script>