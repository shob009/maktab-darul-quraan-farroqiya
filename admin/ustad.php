<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error = '';
$success = '';

// Handle add/edit/delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("UPDATE users SET status = 'inactive' WHERE id = $id");
    redirect('ustad.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $full_name = trim($_POST['full_name']);
    $mobile = trim($_POST['mobile']);
    $class_id = intval($_POST['class_id']);
    
    if (empty($username) || empty($password) || empty($full_name)) {
        $error = 'Username, password aur name zaroori hain';
    } else {
        if (isset($_POST['edit_id'])) {
            $id = intval($_POST['edit_id']);
            if (!empty($password)) {
                $hashed_password = md5($password);
                $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, full_name = ?, mobile = ?, class_id = ? WHERE id = ?");
                $stmt->bind_param("ssssii", $username, $hashed_password, $full_name, $mobile, $class_id, $id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = ?, full_name = ?, mobile = ?, class_id = ? WHERE id = ?");
                $stmt->bind_param("sssii", $username, $full_name, $mobile, $class_id, $id);
            }
            if ($stmt->execute()) {
                $success = 'Ustad successfully update ho gaya!';
            }
        } else {
            $hashed_password = md5($password);
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role, mobile, class_id) VALUES (?, ?, ?, 'ustad', ?, ?)");
            $stmt->bind_param("ssssi", $username, $hashed_password, $full_name, $mobile, $class_id);
            if ($stmt->execute()) {
                $success = 'Ustad successfully add ho gaya!';
            }
        }
    }
}

// Get all ustad with their class names
$ustads = $conn->query("SELECT u.*, c.class_name FROM users u LEFT JOIN classes c ON u.class_id = c.id WHERE u.role = 'ustad' ORDER BY u.id DESC");

// Get all classes
$classes = $conn->query("SELECT * FROM classes WHERE status = 'active'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ustad Management - Maktab Darul Farooqiya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-3 text-center border-bottom">
                    <h4 class="madrasa-title mb-1">مكتب</h4>
                    <small class="text-white-50">Admin Panel</small>
                </div>
                <nav class="nav flex-column mt-3">
                    <a class="nav-link" href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                    <a class="nav-link" href="students.php"><i class="fas fa-user-graduate"></i> Students</a>
                    <a class="nav-link" href="classes.php"><i class="fas fa-chalkboard-teacher"></i> Classes</a>
                    <a class="nav-link active" href="ustad.php"><i class="fas fa-users"></i> Ustad</a>
                    <a class="nav-link" href="attendance.php"><i class="fas fa-clipboard-check"></i> Attendance</a>
                    <a class="nav-link" href="fees.php"><i class="fas fa-rupee-sign"></i> Fees</a>
                    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                    <a class="nav-link" href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Ustad Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ustadModal"><i class="fas fa-plus"></i> Naya Ustad Jodein</button>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="card table-custom">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Mobile</th>
                                        <th>Assigned Class</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $ustads->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['full_name']; ?></td>
                                        <td><?php echo $row['username']; ?></td>
                                        <td><?php echo $row['mobile'] ?: '-'; ?></td>
                                        <td><?php echo $row['class_name'] ?: 'Not Assigned'; ?></td>
                                        <td>
                                            <?php if ($row['status'] == 'active'): ?>
                                                <span class="badge badge-active">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-inactive">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="editUstad(<?php echo htmlspecialchars(json_encode($row)); ?>)"><i class="fas fa-edit"></i></button>
                                            <a href="ustad.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Ustad delete karna hai?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Ustad Modal -->
    <div class="modal fade" id="ustadModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Naya Ustad Jodein</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="ustadForm" method="POST" action="">
                        <input type="hidden" id="edit_id" name="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="full_name" id="full_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username" id="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password *<?php if (isset($_POST['edit_id'])) echo ' (Chhod dein agar change nahi karna)'; ?></label>
                            <input type="password" class="form-control" name="password" id="password" <?php if (!isset($_POST['edit_id'])) echo 'required'; ?>>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mobile Number</label>
                            <input type="text" class="form-control" name="mobile" id="mobile">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Assign Class</label>
                            <select class="form-select" name="class_id" id="class_id">
                                <option value="">Select Class</option>
                                <?php 
                                $classes_result = $conn->query("SELECT * FROM classes WHERE status = 'active'");
                                while ($class = $classes_result->fetch_assoc()): ?>
                                    <option value="<?php echo $class['id']; ?>"><?php echo $class['class_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save Karein</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editUstad(data) {
            document.getElementById('modalTitle').textContent = 'Edit Ustad';
            document.getElementById('edit_id').value = data.id;
            document.getElementById('full_name').value = data.full_name;
            document.getElementById('username').value = data.username;
            document.getElementById('password').value = '';
            document.getElementById('password').removeAttribute('required');
            document.getElementById('mobile').value = data.mobile || '';
            document.getElementById('class_id').value = data.class_id || '';
            new bootstrap.Modal(document.getElementById('ustadModal')).show();
        }
        
        document.getElementById('ustadModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('ustadForm').reset();
            document.getElementById('edit_id').value = '';
            document.getElementById('password').setAttribute('required', 'required');
            document.getElementById('modalTitle').textContent = 'Naya Ustad Jodein';
        });
    </script>
</body>
</html>
