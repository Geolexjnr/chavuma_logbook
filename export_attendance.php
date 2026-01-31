<?php
/**
 * Export attendance history to CSV
 */
require_once 'db_connection.php';
require_once 'session_manager.php';
requireLogin();

$db = getDB();
$teacher_id = getCurrentUserId();

// Build query with filters
$query = "SELECT * FROM attendance WHERE teacher_id = ?";
$params = [$teacher_id];

if (isset($_GET['month']) && !empty($_GET['month'])) {
    $query .= " AND DATE_FORMAT(date, '%Y-%m') = ?";
    $params[] = $_GET['month'];
}

if (isset($_GET['year']) && !empty($_GET['year']) && !isset($_GET['month'])) {
    $query .= " AND YEAR(date) = ?";
    $params[] = $_GET['year'];
}

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $query .= " AND status = ?";
    $params[] = $_GET['status'];
}

$query .= " ORDER BY date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Get teacher info
$teacher_stmt = $db->prepare("SELECT name, username FROM teachers WHERE id = ?");
$teacher_stmt->execute([$teacher_id]);
$teacher = $teacher_stmt->fetch();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="attendance_history_' . date('Y-m-d') . '.csv"');

// Create output stream
$output = fopen('php://output', 'w');

// Add headers
fputcsv($output, ['Ministry of Education - Chavuma Day Secondary School']);
fputcsv($output, ['Teacher Attendance History']);
fputcsv($output, ['Teacher: ' . $teacher['name'] . ' (' . $teacher['username'] . ')']);
fputcsv($output, ['Generated: ' . date('F j, Y h:i A')]);
fputcsv($output, []); // Empty line

// Column headers
fputcsv($output, ['Date', 'Day', 'Login Time', 'Logout Time', 'Status', 'Hours', 'Notes']);

// Data rows
foreach ($records as $record) {
    $row = [
        date('Y-m-d', strtotime($record['date'])),
        date('D', strtotime($record['date'])),
        date('h:i A', strtotime($record['login_time'])),
        $record['logout_time'] ? date('h:i A', strtotime($record['logout_time'])) : 'Not logged out',
        $record['status'],
        $record['total_hours'] ? number_format($record['total_hours'], 2) . ' hrs' : '',
        $record['status'] == 'On Time' ? 'Punctual' : 'Late arrival'
    ];
    fputcsv($output, $row);
}

fclose($output);
exit;