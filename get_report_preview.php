<?php
/**
 * AJAX endpoint for report preview statistics
 */
require_once 'db_connection.php';
require_once 'session_manager.php';
requireAdmin();

$db = getDB();

// Get parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$teacher_id = $_GET['teacher_id'] ?? 'all';

// Build query for preview statistics
$query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late
    FROM attendance 
    WHERE date BETWEEN :start_date AND :end_date
";

$params = [':start_date' => $start_date, ':end_date' => $end_date];

if ($teacher_id != 'all') {
    $query .= " AND teacher_id = :teacher_id";
    $params[':teacher_id'] = $teacher_id;
}

$stmt = $db->prepare($query);
$stmt->execute($params);
$stats = $stmt->fetch();

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'total' => (int)($stats['total'] ?? 0),
    'on_time' => (int)($stats['on_time'] ?? 0),
    'late' => (int)($stats['late'] ?? 0),
    'very_late' => (int)($stats['very_late'] ?? 0)
]);
?>