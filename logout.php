<?php
require_once 'db_connection.php';
require_once 'session_manager.php';

if (isLoggedIn()) {
    $db = getDB();
    $today = date('Y-m-d');
    $logoutTime = date('Y-m-d H:i:s');
    
    // Record logout for today if not already logged out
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
    }
}

// Destroy session
session_destroy();

// Redirect to appropriate login page
$loginType = $_SESSION['login_type'] ?? 'teacher';
if ($loginType === 'admin') {
    header('Location: admin_login.php');
} else {
    header('Location: teacher_login.php');
}
exit();
?>