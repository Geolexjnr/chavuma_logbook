<?php
/**
 * Get attendance details for modal view (AJAX endpoint)
 */
require_once 'db_connection.php';
require_once 'session_manager.php';
requireLogin();

if (!isset($_GET['id'])) {
    die('<div class="alert alert-danger">No attendance ID provided.</div>');
}

$attendance_id = (int)$_GET['id'];
$teacher_id = getCurrentUserId();

$db = getDB();

// Get attendance details
$stmt = $db->prepare("
    SELECT a.*, t.name 
    FROM attendance a 
    JOIN teachers t ON a.teacher_id = t.id 
    WHERE a.id = ? AND a.teacher_id = ?
");
$stmt->execute([$attendance_id, $teacher_id]);
$record = $stmt->fetch();

if (!$record) {
    die('<div class="alert alert-danger">Attendance record not found or access denied.</div>');
}

// Calculate hours if not already calculated
if (!$record['total_hours'] && $record['logout_time']) {
    $login = new DateTime($record['login_time']);
    $logout = new DateTime($record['logout_time']);
    $interval = $login->diff($logout);
    $total_hours = $interval->h + ($interval->i / 60);
} else {
    $total_hours = $record['total_hours'];
}

// Format times
$login_time = date('h:i:s A', strtotime($record['login_time']));
$logout_time = $record['logout_time'] ? date('h:i:s A', strtotime($record['logout_time'])) : 'Not logged out';
$date = date('l, F j, Y', strtotime($record['date']));

// Determine status color
$status_class = '';
switch ($record['status']) {
    case 'On Time': $status_class = 'success'; break;
    case 'Late': $status_class = 'warning'; break;
    case 'Very Late': $status_class = 'danger'; break;
    default: $status_class = 'secondary';
}
?>

<div class="attendance-details">
    <h5><?php echo htmlspecialchars($record['name']); ?></h5>
    <p class="text-muted"><?php echo $date; ?></p>
    
    <table class="table table-sm">
        <tr>
            <th width="40%">Login Time:</th>
            <td><?php echo $login_time; ?></td>
        </tr>
        <tr>
            <th>Logout Time:</th>
            <td><?php echo $logout_time; ?></td>
        </tr>
        <tr>
            <th>Status:</th>
            <td>
                <span class="badge bg-<?php echo $status_class; ?>">
                    <?php echo $record['status']; ?>
                </span>
            </td>
        </tr>
        <tr>
            <th>Total Hours:</th>
            <td>
                <?php if ($total_hours): ?>
                    <span class="badge bg-info"><?php echo number_format($total_hours, 2); ?> hours</span>
                <?php else: ?>
                    <span class="text-muted">Not calculated</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th>Record ID:</th>
            <td><code><?php echo $record['id']; ?></code></td>
        </tr>
        <tr>
            <th>Date Recorded:</th>
            <td><?php echo date('M j, Y \a\t h:i A', strtotime($record['login_time'])); ?></td>
        </tr>
    </table>
    
    <div class="alert alert-info mt-3">
        <i class="bi bi-info-circle"></i>
        <strong>Note:</strong> This is your personal attendance record. 
        For any discrepancies, please contact the school administration.
    </div>
</div>