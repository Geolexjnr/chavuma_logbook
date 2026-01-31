<?php
require_once 'db_connection.php';
require_once 'session_manager.php';
require_once 'includes/functions.php';
requireAdmin();

$db = getDB();

// Include TCPDF library for PDF generation
$tcpdf_path = 'vendor/tcpdf/tcpdf.php';
if (file_exists($tcpdf_path)) {
    require_once($tcpdf_path);
} else {
    // Fallback if TCPDF is not installed
    function generatePDFFallback($content) {
        header('Content-Type: text/html');
        echo "<h2>TCPDF Library Not Installed</h2>";
        echo "<p>Please install TCPDF for PDF report generation.</p>";
        echo "<p>Download from: <a href='https://github.com/tecnickcom/TCPDF'>https://github.com/tecnickcom/TCPDF</a></p>";
        echo "<p>Place in: vendor/tcpdf/</p>";
        exit();
    }
}

// Get all teachers for dropdown
$teachersStmt = $db->query("SELECT id, name FROM teachers WHERE is_admin = 0 ORDER BY name");
$teachers = $teachersStmt->fetchAll();

// Default date range (current month)
$default_start = date('Y-m-01');
$default_end = date('Y-m-t');
$default_teacher = 'all';

// Generate PDF report
if (isset($_GET['generate_pdf'])) {
    $start_date = $_GET['start_date'] ?? $default_start;
    $end_date = $_GET['end_date'] ?? $default_end;
    $teacher_id = $_GET['teacher_id'] ?? 'all';
    $report_type = $_GET['report_type'] ?? 'detailed';
    
    // Validate dates
    if (!isValidDate($start_date) || !isValidDate($end_date)) {
        die("Invalid date format. Use YYYY-MM-DD.");
    }
    
    if (strtotime($start_date) > strtotime($end_date)) {
        die("Start date cannot be after end date.");
    }
    
    // Build query
    $query = "
    SELECT a.*, t.name, t.username 
    FROM attendance a 
    JOIN teachers t ON a.teacher_id = t.id 
    WHERE a.date BETWEEN :start_date AND :end_date
    AND t.is_admin = 0  -- ADD THIS LINE to exclude admins
    ";
    
    $params = [':start_date' => $start_date, ':end_date' => $end_date];
    
    if ($teacher_id != 'all') {
        $query .= " AND a.teacher_id = :teacher_id";
        $params[':teacher_id'] = $teacher_id;
    }
    
    $query .= " ORDER BY a.date DESC, t.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    // Get teacher name for title
    $teacher_name = 'All Teachers';
    if ($teacher_id != 'all') {
        $teacher_stmt = $db->prepare("SELECT name FROM teachers WHERE id = ?");
        $teacher_stmt->execute([$teacher_id]);
        $teacher = $teacher_stmt->fetch();
        $teacher_name = $teacher['name'] ?? 'Unknown Teacher';
    }
    
    // Check if TCPDF is available
    if (!class_exists('TCPDF')) {
        generatePDFFallback($records);
    }
    
    // Create PDF
    $pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Chavuma Log Book');
    $pdf->SetAuthor('Ministry of Education');
    $pdf->SetTitle('Attendance Report');
    $pdf->SetSubject('Teacher Attendance Report');
    
    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Add a page
    $pdf->AddPage();
    
    // Ministry and School Header
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'MINISTRY OF EDUCATION', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'CHAVUMA DAY SECONDARY SCHOOL', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 10, 'TEACHER ATTENDANCE REPORT', 0, 1, 'C');
    
    // Report details
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, 'Period: ' . date('F j, Y', strtotime($start_date)) . ' to ' . date('F j, Y', strtotime($end_date)), 0, 1, 'C');
    $pdf->Cell(0, 6, 'Teacher: ' . $teacher_name, 0, 1, 'C');
    $pdf->Cell(0, 6, 'Generated on: ' . date('F j, Y \a\t h:i A'), 0, 1, 'C');
    
    $pdf->Ln(10);
    
    if (empty($records)) {
        $pdf->SetFont('helvetica', 'I', 12);
        $pdf->Cell(0, 10, 'No attendance records found for the selected period.', 0, 1, 'C');
    } else {
        // Create table header
        $pdf->SetFont('helvetica', 'B', 10);
        $header = array('Date', 'Teacher', 'Login Time', 'Logout Time', 'Status', 'Hours');
        $w = array(25, 55, 35, 35, 25, 20);
        
        for($i = 0; $i < count($header); $i++) {
            $pdf->Cell($w[$i], 7, $header[$i], 1, 0, 'C');
        }
        $pdf->Ln();
        
        // Table data
        $pdf->SetFont('helvetica', '', 9);
        foreach($records as $record) {
            $pdf->Cell($w[0], 6, date('M j', strtotime($record['date'])), 'LR', 0, 'C');
            $pdf->Cell($w[1], 6, $record['name'], 'LR', 0, 'L');
            $pdf->Cell($w[2], 6, date('h:i A', strtotime($record['login_time'])), 'LR', 0, 'C');
            $pdf->Cell($w[3], 6, $record['logout_time'] ? date('h:i A', strtotime($record['logout_time'])) : '--', 'LR', 0, 'C');
            $pdf->Cell($w[4], 6, $record['status'], 'LR', 0, 'C');
            $pdf->Cell($w[5], 6, $record['total_hours'] ? number_format($record['total_hours'], 2) : '--', 'LR', 0, 'C');
            $pdf->Ln();
        }
        
        // Closing line
        $pdf->Cell(array_sum($w), 0, '', 'T');
        
        // Summary statistics
        $pdf->Ln(10);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 10, 'Summary Statistics', 0, 1);
        
        // Calculate statistics
        $summaryQuery = "
        SELECT 
            COUNT(*) as total_records,
            COUNT(DISTINCT teacher_id) as total_teachers,
            SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time,
            SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late,
            AVG(total_hours) as avg_hours
        FROM attendance a
        JOIN teachers t ON a.teacher_id = t.id  -- ADD JOIN
        WHERE a.date BETWEEN :start_date AND :end_date
        AND t.is_admin = 0  -- ADD THIS LINE
        ";
        
        if ($teacher_id != 'all') {
            $summaryQuery .= " AND teacher_id = :teacher_id";
        }
        
        $summaryStmt = $db->prepare($summaryQuery);
        $summaryStmt->execute($params);
        $summary = $summaryStmt->fetch();
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, 'Total Records: ' . $summary['total_records'], 0, 1);
        $pdf->Cell(0, 6, 'Total Teachers: ' . $summary['total_teachers'], 0, 1);
        $pdf->Cell(0, 6, 'On Time: ' . $summary['on_time'], 0, 1);
        $pdf->Cell(0, 6, 'Late: ' . $summary['late'], 0, 1);
        $pdf->Cell(0, 6, 'Very Late: ' . $summary['very_late'], 0, 1);
        $pdf->Cell(0, 6, 'Average Hours/Day: ' . number_format($summary['avg_hours'] ?? 0, 2), 0, 1);
        
        // Punctuality rate
        if ($summary['total_records'] > 0) {
            $punctuality_rate = round(($summary['on_time'] / $summary['total_records']) * 100, 1);
            $pdf->Cell(0, 6, 'Punctuality Rate: ' . $punctuality_rate . '%', 0, 1);
        }
        
        // School information footer
        $pdf->Ln(10);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->Cell(0, 6, 'Ministry of Education - Chavuma Day Secondary School', 0, 1, 'C');
        $pdf->Cell(0, 6, 'School Hours: 7:00 AM - 1:50 PM | Late after: 7:30 AM | Very Late after: 8:00 AM', 0, 1, 'C');
    }
    
    // Output PDF
    $filename = 'attendance_report_' . date('Ymd_His') . '.pdf';
    $pdf->Output($filename, 'D');
    exit();
}

// Generate CSV report
if (isset($_GET['generate_csv'])) {
    $start_date = $_GET['start_date'] ?? $default_start;
    $end_date = $_GET['end_date'] ?? $default_end;
    $teacher_id = $_GET['teacher_id'] ?? 'all';
    
    // Build query
    $query = "
        SELECT a.*, t.name, t.username 
        FROM attendance a 
        JOIN teachers t ON a.teacher_id = t.id 
        WHERE a.date BETWEEN :start_date AND :end_date
    ";
    
    $params = [':start_date' => $start_date, ':end_date' => $end_date];
    
    if ($teacher_id != 'all') {
        $query .= " AND a.teacher_id = :teacher_id";
        $params[':teacher_id'] = $teacher_id;
    }
    
    $query .= " ORDER BY a.date DESC, t.name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    // Get teacher name for filename
    $teacher_name = 'all_teachers';
    if ($teacher_id != 'all') {
        $teacher_stmt = $db->prepare("SELECT name FROM teachers WHERE id = ?");
        $teacher_stmt->execute([$teacher_id]);
        $teacher = $teacher_stmt->fetch();
        $teacher_name = strtolower(str_replace(' ', '_', $teacher['name'] ?? 'teacher'));
    }
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_' . $teacher_name . '_' . date('Y-m-d') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($output, ['Ministry of Education - Chavuma Day Secondary School']);
    fputcsv($output, ['Teacher Attendance Report']);
    fputcsv($output, ['Period: ' . date('F j, Y', strtotime($start_date)) . ' to ' . date('F j, Y', strtotime($end_date))]);
    fputcsv($output, ['Generated: ' . date('F j, Y h:i A')]);
    fputcsv($output, []); // Empty line
    
    // Column headers
    fputcsv($output, ['Date', 'Teacher', 'Username', 'Login Time', 'Logout Time', 'Status', 'Hours', 'Day']);
    
    // Data rows
    foreach ($records as $record) {
        $row = [
            $record['date'],
            $record['name'],
            $record['username'],
            date('h:i A', strtotime($record['login_time'])),
            $record['logout_time'] ? date('h:i A', strtotime($record['logout_time'])) : 'Not logged out',
            $record['status'],
            $record['total_hours'] ? number_format($record['total_hours'], 2) . ' hrs' : '',
            date('l', strtotime($record['date']))
        ];
        fputcsv($output, $row);
    }
    
    // Summary row
    fputcsv($output, []); // Empty line
    
    // Calculate summary
    $summaryQuery = "
        SELECT 
            COUNT(*) as total_records,
            SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time,
            SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late
        FROM attendance a
        JOIN teachers t ON a.teacher_id = t.id
        WHERE a.date BETWEEN :start_date AND :end_date
        AND t.is_admin = 0
";
    
    if ($teacher_id != 'all') {
        $summaryQuery .= " AND teacher_id = :teacher_id";
    }
    
    $summaryStmt = $db->prepare($summaryQuery);
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch();
    
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Records:', $summary['total_records']]);
    fputcsv($output, ['On Time:', $summary['on_time']]);
    fputcsv($output, ['Late:', $summary['late']]);
    fputcsv($output, ['Very Late:', $summary['very_late']]);
    
    fclose($output);
    exit();
}
?>
<?php require_once 'includes/header.php'; displayHeader('Generate Reports'); ?>

<style>
    .reports-header {
        background: linear-gradient(135deg, var(--primary) 0%, #333 100%);
        color: var(--white);
        padding: 20px 0;
        margin-bottom: 30px;
    }
    
    .report-card {
        background-color: white;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        border-top: 4px solid #dc3545;
    }
    
    .report-type-card {
        background-color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        border: 1px solid #dee2e6;
        transition: transform 0.2s;
        height: 100%;
    }
    
    .report-type-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .report-icon {
        font-size: 3rem;
        color: #dc3545;
        margin-bottom: 15px;
    }
    
    .btn-report {
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 12px 25px;
        font-weight: 600;
        border-radius: 5px;
        transition: background-color 0.3s;
        width: 100%;
        margin-top: 15px;
    }
    
    .btn-report:hover {
        background-color: #bb2d3b;
        color: white;
    }
    
    .btn-csv {
        background-color: #28a745;
        color: white;
        border: none;
        padding: 12px 25px;
        font-weight: 600;
        border-radius: 5px;
        transition: background-color 0.3s;
        width: 100%;
        margin-top: 10px;
    }
    
    .btn-csv:hover {
        background-color: #218838;
        color: white;
    }
    
    .form-control, .form-select {
        border: 1px solid var(--secondary);
        border-radius: 5px;
        padding: 10px 15px;
        margin-bottom: 15px;
    }
    
    .report-info {
        background-color: #e9f7fe;
        border-left: 4px solid #3498db;
        padding: 15px;
        border-radius: 4px;
        margin: 20px 0;
    }
    
    .tcpdf-warning {
        background-color: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 5px;
        padding: 15px;
        margin: 20px 0;
        color: #856404;
    }
</style>

<!-- Reports Header -->
<div class="reports-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="bi bi-file-earmark-text"></i> Generate Reports</h2>
                <p class="mb-0">Ministry of Education - Chavuma Day Secondary School</p>
            </div>
            <div>
                <a href="admin_dashboard.php" class="btn btn-outline-light me-2">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a href="manage_teachers.php" class="btn btn-outline-light me-2">
                    <i class="bi bi-people"></i> Manage Teachers
                </a>
                <a href="logout.php" class="btn btn-light">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <?php if (!file_exists($tcpdf_path)): ?>
        <div class="tcpdf-warning">
            <h5><i class="bi bi-exclamation-triangle"></i> TCPDF Library Not Installed</h5>
            <p>PDF report generation requires TCPDF library. Please install it:</p>
            <ol>
                <li>Download from: <a href="https://github.com/tecnickcom/TCPDF" target="_blank">https://github.com/tecnickcom/TCPDF</a></li>
                <li>Extract to: <code>vendor/tcpdf/</code></li>
                <li>Make sure <code>vendor/tcpdf/tcpdf.php</code> exists</li>
            </ol>
            <p><strong>Note:</strong> CSV exports will still work without TCPDF.</p>
        </div>
    <?php endif; ?>
    
    <!-- Report Parameters Card -->
    <div class="report-card">
        <h4 class="mb-4" style="color: #dc3545;">
            <i class="bi bi-gear"></i> Report Parameters
        </h4>
        
        <form method="GET" id="reportForm">
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-control" name="start_date" 
                           value="<?php echo $default_start; ?>" required>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-control" name="end_date" 
                           value="<?php echo $default_end; ?>" required>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Teacher</label>
                    <select class="form-select" name="teacher_id">
                        <option value="all">All Teachers</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>">
                                <?php echo htmlspecialchars($teacher['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Report Type</label>
                    <select class="form-select" name="report_type">
                        <option value="detailed">Detailed Report</option>
                        <option value="summary">Summary Only</option>
                    </select>
                </div>
            </div>
            
            <div class="report-info">
                <i class="bi bi-info-circle"></i>
                <strong>Report Information:</strong>
                <ul class="mb-0 mt-2">
                    <li>PDF Reports include detailed attendance records and summary statistics</li>
                    <li>CSV Reports can be opened in Excel for further analysis</li>
                    <li>Default range: Current month (<?php echo date('F Y'); ?>)</li>
                    <li>Select "All Teachers" for school-wide reports</li>
                </ul>
            </div>
        </form>
    </div>
    
    <!-- Report Types -->
    <div class="row">
        <div class="col-md-4">
            <div class="report-type-card text-center">
                <div class="report-icon">
                    <i class="bi bi-file-pdf"></i>
                </div>
                <h4>PDF Report</h4>
                <p>Generate professional PDF report with Ministry header and detailed statistics.</p>
                <p class="text-muted"><small>Requires TCPDF library</small></p>
                <button type="button" class="btn-report" 
                        onclick="generateReport('pdf')" 
                        <?php echo !file_exists($tcpdf_path) ? 'disabled' : ''; ?>>
                    <i class="bi bi-download"></i> Download PDF
                </button>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="report-type-card text-center">
                <div class="report-icon">
                    <i class="bi bi-file-excel"></i>
                </div>
                <h4>CSV Export</h4>
                <p>Export data to CSV format for Excel analysis. Includes summary statistics.</p>
                <p class="text-muted"><small>Compatible with Microsoft Excel</small></p>
                <button type="button" class="btn-csv" onclick="generateReport('csv')">
                    <i class="bi bi-download"></i> Download CSV
                </button>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="report-type-card text-center">
                <div class="report-icon">
                    <i class="bi bi-printer"></i>
                </div>
                <h4>Quick Reports</h4>
                <p>Generate pre-configured reports for common time periods.</p>
                <div class="d-grid gap-2 mt-3">
                    <button type="button" class="btn btn-outline-primary" onclick="setDateRange('today')">
                        Today's Report
                    </button>
                    <button type="button" class="btn btn-outline-primary" onclick="setDateRange('week')">
                        This Week
                    </button>
                    <button type="button" class="btn btn-outline-primary" onclick="setDateRange('month')">
                        This Month
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Report Preview (Optional) -->
    <div class="report-card">
        <h4 class="mb-4" style="color: #dc3545;">
            <i class="bi bi-eye"></i> Quick Preview
        </h4>
        
        <div class="row text-center">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title" id="previewTotal">0</h5>
                        <p class="card-text">Total Records</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-success" id="previewOnTime">0</h5>
                        <p class="card-text">On Time</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-warning" id="previewLate">0</h5>
                        <p class="card-text">Late</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-danger" id="previewVeryLate">0</h5>
                        <p class="card-text">Very Late</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <button type="button" class="btn btn-outline-secondary" onclick="updatePreview()">
                <i class="bi bi-arrow-clockwise"></i> Update Preview
            </button>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; displayFooter(); ?>

<script>
// Generate report based on type
function generateReport(type) {
    const form = document.getElementById('reportForm');
    const formData = new FormData(form);
    
    if (type === 'pdf') {
        formData.append('generate_pdf', '1');
    } else if (type === 'csv') {
        formData.append('generate_csv', '1');
    }
    
    // Convert form data to URL parameters
    const params = new URLSearchParams(formData);
    
    // Submit form
    window.location.href = `reports.php?${params.toString()}`;
}

// Set date range for quick reports
function setDateRange(range) {
    const today = new Date();
    let startDate, endDate;
    
    switch(range) {
        case 'today':
            startDate = endDate = today.toISOString().split('T')[0];
            break;
        case 'week':
            // Start of week (Monday)
            const day = today.getDay();
            const diff = today.getDate() - day + (day === 0 ? -6 : 1); // Adjust when day is Sunday
            startDate = new Date(today.setDate(diff)).toISOString().split('T')[0];
            endDate = new Date().toISOString().split('T')[0];
            break;
        case 'month':
            // Start of month
            startDate = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
            endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0).toISOString().split('T')[0];
            break;
    }
    
    document.querySelector('input[name="start_date"]').value = startDate;
    document.querySelector('input[name="end_date"]').value = endDate;
    
    // Update preview
    updatePreview();
}

// Update preview statistics
function updatePreview() {
    const formData = new FormData(document.getElementById('reportForm'));
    const params = new URLSearchParams(formData);
    
    // Show loading
    document.getElementById('previewTotal').innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    document.getElementById('previewOnTime').innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    document.getElementById('previewLate').innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    document.getElementById('previewVeryLate').innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    
    // Fetch preview data via AJAX
    fetch(`get_report_preview.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('previewTotal').textContent = data.total || 0;
            document.getElementById('previewOnTime').textContent = data.on_time || 0;
            document.getElementById('previewLate').textContent = data.late || 0;
            document.getElementById('previewVeryLate').textContent = data.very_late || 0;
        })
        .catch(error => {
            console.error('Error fetching preview:', error);
            document.getElementById('previewTotal').textContent = 'Error';
            document.getElementById('previewOnTime').textContent = 'Error';
            document.getElementById('previewLate').textContent = 'Error';
            document.getElementById('previewVeryLate').textContent = 'Error';
        });
}

// Initialize preview on page load
document.addEventListener('DOMContentLoaded', function() {
    // Update preview after a short delay
    setTimeout(updatePreview, 1000);
    
    // Add event listeners to form inputs
    const formInputs = document.querySelectorAll('#reportForm input, #reportForm select');
    formInputs.forEach(input => {
        input.addEventListener('change', updatePreview);
    });
});
</script>