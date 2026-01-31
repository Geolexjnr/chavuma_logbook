<?php
// In teacher_dashboard.php, modify the logout section

// Check if current time allows logout
$currentTime = date('H:i:s');
$canLogoutNow = ($currentTime >= SCHOOL_END_TIME);

// ... in the HTML section where logout button is shown ...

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
?>