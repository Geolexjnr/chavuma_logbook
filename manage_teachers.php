<?php
require_once 'db_connection.php';
require_once 'session_manager.php';
requireAdmin();

$db = getDB();
$message = '';

// Add new teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_teacher'])) {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    
    // Generate default password
    $default_password = DEFAULT_PASSWORD;
    $password_hash = password_hash($default_password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $db->prepare("
            INSERT INTO teachers (username, password_hash, name, email, phone, is_admin) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$username, $password_hash, $name, $email, $phone, $is_admin]);
        
        $message = '<div class="alert alert-success">Teacher added successfully. Default password: ' . DEFAULT_PASSWORD . '</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Error: Username might already exist.</div>';
    }
}

// Update teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_teacher'])) {
    $teacher_id = $_POST['teacher_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    
    $stmt = $db->prepare("
        UPDATE teachers 
        SET name = ?, email = ?, phone = ?, is_admin = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$name, $email, $phone, $is_admin, $teacher_id]);
    
    $message = '<div class="alert alert-success">Teacher updated successfully.</div>';
}

// Delete teacher
if (isset($_GET['delete'])) {
    $teacher_id = $_GET['delete'];
    
    // Prevent deleting self
    if ($teacher_id == getCurrentUserId()) {
        $message = '<div class="alert alert-danger">You cannot delete your own account.</div>';
    } else {
        $stmt = $db->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        $message = '<div class="alert alert-success">Teacher deleted successfully.</div>';
    }
}

// Reset password
if (isset($_GET['reset_password'])) {
    $teacher_id = $_GET['reset_password'];
    $default_password = DEFAULT_PASSWORD;
    $password_hash = password_hash($default_password, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("
        UPDATE teachers 
        SET password_hash = ?, force_password_change = TRUE, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$password_hash, $teacher_id]);
    $message = '<div class="alert alert-success">Password reset to default: ' . DEFAULT_PASSWORD . '</div>';
}

// Get all teachers
$teachersStmt = $db->query("SELECT * FROM teachers ORDER BY name");
$teachers = $teachersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teachers - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: <?php echo COLOR_PRIMARY; ?>;
            --secondary: <?php echo COLOR_SECONDARY; ?>;
            --light: <?php echo COLOR_LIGHT; ?>;
            --white: <?php echo COLOR_WHITE; ?>;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary) 0%, #333 100%);
            color: var(--white);
            padding: 20px 0;
            margin-bottom: 30px;
        }
        
        .table th {
            background-color: var(--primary);
            color: var(--white);
            border: none;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .btn-admin {
            background-color: var(--primary);
            color: var(--white);
            border: none;
        }
        
        .btn-admin:hover {
            background-color: var(--secondary);
            color: var(--white);
        }
        
        .modal-header {
            background-color: var(--primary);
            color: var(--white);
        }
        
        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="bi bi-people-fill"></i> Manage Teachers</h2>
                    <p class="mb-0">Chavuma Day Secondary School</p>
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
        
        <!-- Add Teacher Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person-plus"></i> Add New Teacher</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Username *</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    <div class="col-md-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_admin" id="is_admin">
                            <label class="form-check-label" for="is_admin">
                                Grant Administrator Privileges
                            </label>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" name="add_teacher" class="btn btn-admin">
                            <i class="bi bi-person-plus"></i> Add Teacher
                        </button>
                        <small class="text-muted ms-3">Default password: <?php echo DEFAULT_PASSWORD; ?></small>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Teachers List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-list-ul"></i> All Teachers</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><?php echo $teacher['id']; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($teacher['name']); ?>
                                        <?php if ($teacher['id'] == getCurrentUserId()): ?>
                                            <span class="badge bg-secondary">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($teacher['username']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                    <td>
                                        <?php if ($teacher['is_admin']): ?>
                                            <span class="badge bg-danger">Admin</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Teacher</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($teacher['created_at'])); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" data-bs-target="#editModal<?php echo $teacher['id']; ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        
                                        <a href="?reset_password=<?php echo $teacher['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning"
                                           onclick="return confirm('Reset password to default?')">
                                            <i class="bi bi-key"></i>
                                        </a>
                                        
                                        <?php if ($teacher['id'] != getCurrentUserId()): ?>
                                            <a href="?delete=<?php echo $teacher['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Are you sure you want to delete this teacher?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?php echo $teacher['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Teacher</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Full Name</label>
                                                        <input type="text" class="form-control" name="name" 
                                                               value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" class="form-control" name="email" 
                                                               value="<?php echo htmlspecialchars($teacher['email']); ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Phone</label>
                                                        <input type="text" class="form-control" name="phone" 
                                                               value="<?php echo htmlspecialchars($teacher['phone']); ?>">
                                                    </div>
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" name="is_admin" 
                                                               id="is_admin_<?php echo $teacher['id']; ?>"
                                                               <?php echo $teacher['is_admin'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="is_admin_<?php echo $teacher['id']; ?>">
                                                            Administrator
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="update_teacher" class="btn btn-admin">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>