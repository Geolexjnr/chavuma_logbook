<?php
/**
 * Common Functions for Chavuma Log Book
 */

// Format time for display
function formatTime($time) {
    if (!$time || $time == '0000-00-00 00:00:00' || $time == 'NULL') {
        return '--';
    }
    return date('h:i A', strtotime($time));
}

// Format date for display
function formatDate($date) {
    if (!$date || $date == '0000-00-00' || $date == 'NULL') {
        return '--';
    }
    return date('M j, Y', strtotime($date));
}

// Get status badge class
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'On Time':
            return 'status-ontime';
        case 'Late':
            return 'status-late';
        case 'Very Late':
            return 'status-verylate';
        case 'Admin Login':
            return 'status-admin';
        default:
            return 'status-default';
    }
}

// Check if user can logout (after 1:50 PM)
function canLogoutNow() {
    $currentTime = date('H:i:s');
    return ($currentTime >= SCHOOL_END_TIME);
}

// Calculate hours between login and logout
function calculateHours($loginTime, $logoutTime) {
    if (!$logoutTime || $logoutTime == '0000-00-00 00:00:00' || $logoutTime == 'NULL') {
        return null;
    }
    
    try {
        $login = new DateTime($loginTime);
        $logout = new DateTime($logoutTime);
        $interval = $login->diff($logout);
        
        return $interval->h + ($interval->i / 60);
    } catch (Exception $e) {
        return null;
    }
}

// Get teacher statistics
function getTeacherStats($teacher_id) {
    $db = getDB();
    $monthStart = date('Y-m-01');
    $monthEnd = date('Y-m-t');
    
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'On Time' THEN 1 ELSE 0 END) as on_time_days,
            SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_days,
            SUM(CASE WHEN status = 'Very Late' THEN 1 ELSE 0 END) as very_late_days,
            AVG(total_hours) as avg_hours
        FROM attendance 
        WHERE teacher_id = ? AND date BETWEEN ? AND ?
    ");
    $stmt->execute([$teacher_id, $monthStart, $monthEnd]);
    
    return $stmt->fetch();
}

// Check if teacher already logged in today
function isAlreadyLoggedInToday($teacher_id) {
    $db = getDB();
    $today = date('Y-m-d');
    
    $stmt = $db->prepare("
        SELECT * FROM attendance 
        WHERE teacher_id = ? AND date = ? AND logout_time IS NULL
    ");
    $stmt->execute([$teacher_id, $today]);
    
    return $stmt->rowCount() > 0;
}

// Sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Check if date is valid
function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

// Generate random password
function generateRandomPassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}

// Redirect with message
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit();
}

// Display flash message
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        
        echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>";
        echo htmlspecialchars($message);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}
?>