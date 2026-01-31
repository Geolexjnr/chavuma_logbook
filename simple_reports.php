<?php
/**
 * Simple HTML reports if TCPDF is not available
 */
require_once 'db_connection.php';
require_once 'session_manager.php';
requireAdmin();

$db = getDB();

// Get parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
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

// Get teacher name for title
$teacher_name = 'All Teachers';
if ($teacher_id != 'all') {
    $teacher_stmt = $db->prepare("SELECT name FROM teachers WHERE id = ?");
    $teacher_stmt->execute([$teacher_id]);
    $teacher = $teacher_stmt->fetch();
    $teacher_name = $teacher['name'] ?? 'Unknown Teacher';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin: 0; }
        .header h2 { margin: 5px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .summary { margin: 20px 0; padding: 15px; background-color: #f8f9fa; border-radius: 5px; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>MINISTRY OF EDUCATION</h1>
        <h2>CHAVUMA DAY SECONDARY SCHOOL</h2>
        <h3>Teacher Attendance Report</h3>
        <p>Period: <?php echo date('F j, Y', strtotime($start_date)); ?> to <?php echo date('F j, Y', strtotime($end_date)); ?></p>
        <p>Teacher: <?php echo $teacher_name; ?></p>
        <p>Generated: <?php echo date('F j, Y \a\t h:i A'); ?></p>
    </div>
    
    <?php if (empty($records)): ?>
        <p style="text-align: center; font-style: italic;">No attendance records found for the selected period.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Teacher</th>
                    <th>Login Time</th>
                    <th>Logout Time</th>
                    <th>Status</th>
                    <th>Hours</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                        <td><?php echo date('h:i A', strtotime($record['login_time'])); ?></td>
                        <td><?php echo $record['logout_time'] ? date('h:i A', strtotime($record['logout_time'])) : '--'; ?></td>
                        <td><?php echo $record['status']; ?></td>
                        <td><?php echo $record['total_hours'] ? number_format($record['total_hours'], 2) : '--'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php
        // Calculate summary
        $summaryQuery = "
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time,
                SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
                SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late,
                AVG(total_hours) as avg_hours
            FROM attendance 
            WHERE date BETWEEN :start_date AND :end_date
        ";
        
        if ($teacher_id != 'all') {
            $summaryQuery .= " AND teacher_id = :teacher_id";
        }
        
        $summaryStmt = $db->prepare($summaryQuery);
        $summaryStmt->execute($params);
        $summary = $summaryStmt->fetch();
        ?>
        
        <div class="summary">
            <h4>Summary Statistics</h4>
            <p>Total Records: <?php echo $summary['total']; ?></p>
            <p>On Time: <?php echo $summary['on_time']; ?></p>
            <p>Late: <?php echo $summary['late']; ?></p>
            <p>Very Late: <?php echo $summary['very_late']; ?></p>
            <p>Average Hours/Day: <?php echo number_format($summary['avg_hours'] ?? 0, 2); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="no-print" style="margin-top: 30px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Print Report
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            Close
        </button>
    </div>
</body>
</html>