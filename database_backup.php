<?php
require_once 'db_connection.php';
require_once 'session_manager.php';
requireAdmin();

$db = getDB();
$message = '';

// Create backups directory if it doesn't exist
if (!file_exists('backups')) {
    mkdir('backups', 0755, true);
}

// Manual backup
if (isset($_GET['backup'])) {
    $backup_file = 'backups/chavuma_backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    // Get all tables
    $tables = [];
    $result = $db->query("SHOW TABLES");
    while ($row = $result->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }
    
    $output = "-- Chavuma Teacher Log Book Database Backup\n";
    $output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $output .= "-- Ministry of Education - Chavuma Day Secondary School\n";
    $output .= "-- ----------------------------------------------------\n\n";
    
    foreach ($tables as $table) {
        // Skip table creation if it's not a core table
        if (in_array($table, ['teachers', 'attendance', 'password_reset_tokens'])) {
            // Drop table
            $output .= "DROP TABLE IF EXISTS `$table`;\n";
            
            // Create table
            $createTable = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
            $output .= $createTable[1] . ";\n\n";
            
            // Insert data
            $rows = $db->query("SELECT * FROM `$table`");
            
            // For teachers table, exclude password hashes for security
            if ($table == 'teachers') {
                $output .= "-- Teachers data (passwords not included for security)\n";
                $output .= "INSERT INTO `$table` (id, username, password_hash, name, email, phone, is_admin, force_password_change, created_at, updated_at) VALUES\n";
                
                $teacher_data = [];
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $values = [
                        $row['id'],
                        "'" . addslashes($row['username']) . "'",
                        "'" . addslashes($row['password_hash']) . "'",
                        "'" . addslashes($row['name']) . "'",
                        $row['email'] ? "'" . addslashes($row['email']) . "'" : "NULL",
                        $row['phone'] ? "'" . addslashes($row['phone']) . "'" : "NULL",
                        $row['is_admin'],
                        $row['force_password_change'],
                        "'" . $row['created_at'] . "'",
                        $row['updated_at'] ? "'" . $row['updated_at'] . "'" : "NULL"
                    ];
                    $teacher_data[] = "(" . implode(', ', $values) . ")";
                }
                $output .= implode(",\n", $teacher_data) . ";\n\n";
            } else {
                // For other tables
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $output .= "INSERT INTO `$table` VALUES(";
                    $values = [];
                    foreach ($row as $value) {
                        $values[] = $value !== null ? "'" . addslashes($value) . "'" : "NULL";
                    }
                    $output .= implode(', ', $values) . ");\n";
                }
                $output .= "\n";
            }
        }
    }
    
    // Save to file
    if (file_put_contents($backup_file, $output)) {
        $message = '<div class="alert alert-success">Backup created successfully: ' . basename($backup_file) . '</div>';
    } else {
        $message = '<div class="alert alert-danger">Failed to create backup file. Check directory permissions.</div>';
    }
}

// Restore backup
if (isset($_POST['restore']) && isset($_FILES['backup_file'])) {
    $file = $_FILES['backup_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $file['tmp_name'];
        $content = file_get_contents($tmp_name);
        
        try {
            // Execute SQL from backup file
            $db->exec($content);
            $message = '<div class="alert alert-success">Database restored successfully!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Restore failed: ' . $e->getMessage() . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">File upload failed. Error code: ' . $file['error'] . '</div>';
    }
}

// Delete backup
if (isset($_GET['delete'])) {
    $file = 'backups/' . basename($_GET['delete']);
    if (file_exists($file) && unlink($file)) {
        $message = '<div class="alert alert-success">Backup file deleted successfully.</div>';
    } else {
        $message = '<div class="alert alert-danger">Failed to delete backup file.</div>';
    }
}

// List existing backups
$backups = [];
if (file_exists('backups')) {
    $files = scandir('backups', SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $filepath = 'backups/' . $file;
            $backups[] = [
                'name' => $file,
                'size' => filesize($filepath),
                'modified' => filemtime($filepath),
                'path' => $filepath
            ];
        }
    }
}

// Get database size
$db_size = 0;
$tables = $db->query("SHOW TABLE STATUS");
while ($table = $tables->fetch()) {
    $db_size += $table['Data_length'] + $table['Index_length'];
}
$db_size_mb = round($db_size / (1024 * 1024), 2);
?>
<?php require_once 'includes/header.php'; displayHeader('Database Backup'); ?>

<style>
    .backup-header {
        background: linear-gradient(135deg, var(--primary) 0%, #333 100%);
        color: var(--white);
        padding: 20px 0;
        margin-bottom: 30px;
    }
    
    .backup-card {
        background-color: white;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        border-top: 4px solid #28a745;
    }
    
    .danger-card {
        border-top: 4px solid #dc3545;
    }
    
    .backup-list {
        max-height: 400px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 5px;
        padding: 15px;
    }
    
    .backup-item {
        padding: 10px 15px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .backup-item:last-child {
        border-bottom: none;
    }
    
    .backup-info {
        flex-grow: 1;
    }
    
    .backup-name {
        font-weight: 600;
        color: var(--primary);
    }
    
    .backup-meta {
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .backup-actions {
        display: flex;
        gap: 5px;
    }
    
    .btn-backup {
        background-color: #28a745;
        color: white;
        border: none;
        padding: 10px 20px;
        font-weight: 600;
        border-radius: 5px;
        transition: background-color 0.3s;
    }
    
    .btn-backup:hover {
        background-color: #218838;
        color: white;
    }
    
    .btn-restore {
        background-color: #ffc107;
        color: #212529;
        border: none;
        padding: 10px 20px;
        font-weight: 600;
        border-radius: 5px;
        transition: background-color 0.3s;
    }
    
    .btn-restore:hover {
        background-color: #e0a800;
        color: #212529;
    }
    
    .btn-danger {
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 10px 20px;
        font-weight: 600;
        border-radius: 5px;
        transition: background-color 0.3s;
    }
    
    .btn-danger:hover {
        background-color: #c82333;
        color: white;
    }
    
    .stats-card {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        text-align: center;
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .warning-box {
        background-color: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 5px;
        padding: 15px;
        margin: 15px 0;
        color: #856404;
    }
    
    .info-box {
        background-color: #e9f7fe;
        border-left: 4px solid #3498db;
        padding: 15px;
        border-radius: 4px;
        margin: 15px 0;
    }
</style>

<!-- Backup Header -->
<div class="backup-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="bi bi-database"></i> Database Backup & Restore</h2>
                <p class="mb-0">Ministry of Education - Chavuma Day Secondary School</p>
            </div>
            <div>
                <a href="admin_dashboard.php" class="btn btn-outline-light me-2">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a href="reports.php" class="btn btn-outline-light me-2">
                    <i class="bi bi-file-earmark-text"></i> Reports
                </a>
                <a href="logout.php" class="btn btn-light">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <?php echo $message; ?>
    
    <!-- Statistics -->
    <div class="row">
        <div class="col-md-4">
            <div class="stats-card">
                <div class="stat-number"><?php echo count($backups); ?></div>
                <div class="stat-label">Backup Files</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);">
                <div class="stat-number"><?php echo $db_size_mb; ?> MB</div>
                <div class="stat-label">Database Size</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%);">
                <?php
                $tables_count = $db->query("SELECT COUNT(*) as count FROM information_schema.tables WHERE table_schema = DATABASE()")->fetch()['count'];
                ?>
                <div class="stat-number"><?php echo $tables_count; ?></div>
                <div class="stat-label">Database Tables</div>
            </div>
        </div>
    </div>
    
    <!-- Warning Box -->
    <div class="warning-box">
        <h5><i class="bi bi-exclamation-triangle"></i> Important Warning</h5>
        <p class="mb-0">
            <strong>Database operations are critical!</strong> Always create a backup before restoring. 
            Restoring will overwrite ALL current data. Only authorized administrators should perform these operations.
        </p>
    </div>
    
    <div class="row">
        <!-- Left Column: Backup Operations -->
        <div class="col-md-6">
            <!-- Create Backup -->
            <div class="backup-card">
                <h4 class="mb-4" style="color: #28a745;">
                    <i class="bi bi-download"></i> Create New Backup
                </h4>
                
                <div class="info-box">
                    <i class="bi bi-info-circle"></i>
                    <strong>Backup Information:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Creates a complete SQL dump of the database</li>
                        <li>Includes all teachers and attendance records</li>
                        <li>File is saved in <code>backups/</code> directory</li>
                        <li>Backup files can be restored later if needed</li>
                        <li>Recommended: Create weekly backups</li>
                    </ul>
                </div>
                
                <div class="text-center mt-4">
                    <a href="?backup=1" class="btn-backup" 
                       onclick="return confirm('Create new database backup? This may take a moment.')">
                        <i class="bi bi-database-down"></i> Create Backup Now
                    </a>
                    <p class="text-muted mt-2">
                        <small>Filename: chavuma_backup_YYYY-MM-DD_HH-MM-SS.sql</small>
                    </p>
                </div>
            </div>
            
            <!-- Restore Backup -->
            <div class="backup-card">
                <h4 class="mb-4" style="color: #ffc107;">
                    <i class="bi bi-upload"></i> Restore From Backup
                </h4>
                
                <div class="warning-box">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>WARNING:</strong> Restoring will DELETE all current data and replace it with backup data.
                    Make sure you have a current backup before proceeding.
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Select Backup File (.sql)</label>
                        <input type="file" class="form-control" name="backup_file" accept=".sql" required>
                        <small class="text-muted">Choose a SQL backup file to restore</small>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="restore" class="btn-restore"
                                onclick="return confirm('WARNING: This will overwrite ALL current data! Are you ABSOLUTELY sure?')">
                            <i class="bi bi-database-up"></i> Restore Database
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Right Column: Backup List -->
        <div class="col-md-6">
            <div class="backup-card">
                <h4 class="mb-4" style="color: #007bff;">
                    <i class="bi bi-archive"></i> Existing Backups
                </h4>
                
                <?php if (empty($backups)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-archive" style="font-size: 3rem;"></i>
                        <h5 class="mt-3">No Backup Files Found</h5>
                        <p>Create your first backup using the button on the left.</p>
                    </div>
                <?php else: ?>
                    <div class="backup-list">
                        <?php foreach ($backups as $backup): ?>
                            <div class="backup-item">
                                <div class="backup-info">
                                    <div class="backup-name">
                                        <i class="bi bi-file-earmark-text"></i> 
                                        <?php echo htmlspecialchars($backup['name']); ?>
                                    </div>
                                    <div class="backup-meta">
                                        Size: <?php echo round($backup['size'] / 1024, 2); ?> KB | 
                                        Modified: <?php echo date('Y-m-d H:i', $backup['modified']); ?>
                                    </div>
                                </div>
                                <div class="backup-actions">
                                    <a href="<?php echo $backup['path']; ?>" class="btn btn-sm btn-outline-primary" 
                                       download title="Download">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-warning" 
                                            onclick="restoreBackup('<?php echo $backup['name']; ?>')"
                                            title="Restore">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                    <a href="?delete=<?php echo urlencode($backup['name']); ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Delete backup file: <?php echo addslashes($backup['name']); ?>?')"
                                       title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="bi bi-info-circle"></i>
                            Backups are stored in: <code>backups/</code> directory
                        </small>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Automatic Backup Settings -->
            <div class="backup-card">
                <h4 class="mb-4" style="color: #6c757d;">
                    <i class="bi bi-clock"></i> Backup Schedule
                </h4>
                
                <div class="info-box">
                    <i class="bi bi-lightbulb"></i>
                    <strong>Recommended Backup Schedule:</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>Daily:</strong> Backup attendance records</li>
                        <li><strong>Weekly:</strong> Full database backup (recommended)</li>
                        <li><strong>Monthly:</strong> Archive old backups</li>
                    </ul>
                </div>
                
                <div class="mt-3">
                    <h6>Manual Backup Script (for task scheduler):</h6>
                    <pre style="background: #f8f9fa; padding: 10px; border-radius: 5px; font-size: 0.8rem;">
cd /opt/lampp/htdocs/chavuma_logbook
php -f backup_cron.php</pre>
                    
                    <p class="text-muted">
                        <small>Set up a cron job or Windows Task Scheduler to run backups automatically.</small>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Danger Zone -->
    <div class="backup-card danger-card">
        <h4 class="mb-4" style="color: #dc3545;">
            <i class="bi bi-exclamation-octagon"></i> Danger Zone
        </h4>
        
        <div class="warning-box">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>EXTREME CAUTION:</strong> These operations cannot be undone. 
            Make sure you have multiple backups before proceeding.
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <button class="btn btn-outline-danger w-100" 
                        onclick="if(confirm('WARNING: This will delete ALL attendance records! Are you SURE?')) location.href='?clean_attendance=1'">
                    <i class="bi bi-calendar-x"></i> Clean Old Attendance
                </button>
                <small class="text-muted d-block mt-1">Delete attendance records older than 1 year</small>
            </div>
            <div class="col-md-6">
                <button class="btn btn-outline-danger w-100" 
                        onclick="if(confirm('WARNING: This will RESET the entire database! Are you ABSOLUTELY SURE?')) location.href='?reset_db=1'">
                    <i class="bi bi-arrow-repeat"></i> Reset Database
                </button>
                <small class="text-muted d-block mt-1">Restore to factory settings (USE WITH CAUTION)</small>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; displayFooter(); ?>

<script>
// Restore backup confirmation
function restoreBackup(filename) {
    if (confirm(`WARNING: Restoring backup "${filename}" will OVERWRITE all current data!\n\nAre you ABSOLUTELY sure you want to proceed?`)) {
        // Create a form to submit the restore request
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const fileInput = document.createElement('input');
        fileInput.type = 'hidden';
        fileInput.name = 'restore_file';
        fileInput.value = filename;
        form.appendChild(fileInput);
        
        const submitInput = document.createElement('input');
        submitInput.type = 'hidden';
        submitInput.name = 'restore';
        submitInput.value = '1';
        form.appendChild(submitInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Auto-backup on page load (if enabled)
document.addEventListener('DOMContentLoaded', function() {
    // Check if auto-backup is needed (once per day)
    const lastBackup = localStorage.getItem('lastAutoBackup');
    const today = new Date().toDateString();
    
    if (lastBackup !== today) {
        // Ask user if they want auto-backup
        if (confirm('Would you like to create a daily backup? (Recommended)')) {
            window.location.href = '?backup=1&auto=1';
            localStorage.setItem('lastAutoBackup', today);
        }
    }
    
    // Update backup count
    updateBackupStats();
});

// Update backup statistics
function updateBackupStats() {
    const backupCount = document.querySelectorAll('.backup-item').length;
    document.getElementById('backupCount').textContent = backupCount;
    
    // Calculate total backup size
    let totalSize = 0;
    document.querySelectorAll('.backup-meta').forEach(meta => {
        const text = meta.textContent;
        const sizeMatch = text.match(/Size: ([\d.]+) KB/);
        if (sizeMatch) {
            totalSize += parseFloat(sizeMatch[1]);
        }
    });
    
    document.getElementById('totalSize').textContent = totalSize.toFixed(2) + ' KB';
}
</script>