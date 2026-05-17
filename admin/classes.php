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
    $conn->query("UPDATE classes SET status = 'inactive' WHERE id = $id");
    redirect('classes.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $class_name = trim($_POST['class_name']);
    $monthly_fee = floatval($_POST['monthly_fee']);
    $attendance_type = $_POST['attendance_type'];
    $description = trim($_POST['description']);
    
    if (empty($class_name) || empty($monthly_fee)) {
        $error = 'Class name aur fee zaroori hain';
    } else {
        if (isset($_POST['edit_id'])) {
            $id = intval($_POST['edit_id']);
            $stmt = $conn->prepare("UPDATE classes SET class_name = ?, monthly_fee = ?, attendance_type = ?, description = ? WHERE id = ?");
            $stmt->bind_param("sdssi", $class_name, $monthly_fee, $attendance_type, $description, $id);
            if ($stmt->execute()) {
                $success = 'Class successfully update ho gaya!';
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO classes (class_name, monthly_fee, attendance_type, description) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sdss", $class_name, $monthly_fee, $attendance_type, $description);
            if ($stmt->execute()) {
                $success = 'Class successfully add ho gaya!';
            }
        }
    }
}

// Get all classes
$classes = $conn->query("SELECT * FROM classes ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes - Maktab Darul Farooqiya</title>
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
                    <a class="nav-link active" href="classes.php"><i class="fas fa-chalkboard-teacher"></i> Classes</a>
                    <a class="nav-link" href="ustad.php"><i class="fas fa-users"></i> Ustad</a>
                    <a class="nav-link" href="attendance.php"><i class="fas fa-clipboard-check"></i> Attendance</a>
                    <a class="nav-link" href="fees.php"><i class="fas fa-rupee-sign"></i> Fees</a>
                    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                    <a class="nav-link" href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Classes Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#classModal"><i class="fas fa-plus"></i> Naya Class Jodein</button>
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
                                        <th>Class Name</th>
                                        <th>Monthly Fee</th>
                                        <th>Attendance Type</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $classes->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['class_name']; ?></td>
                                        <td><?php echo formatCurrency($row['monthly_fee']); ?></td>
                                        <td><?php echo $row['attendance_type'] == 'double' ? 'Double (Morning/Evening)' : 'Single'; ?></td>
                                        <td><?php echo $row['description'] ?: '-'; ?></td>
                                        <td>
                                            <?php if ($row['status'] == 'active'): ?>
                                                <span class="badge badge-active">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-inactive">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="editClass(<?php echo htmlspecialchars(json_encode($row)); ?>)"><i class="fas fa-edit"></i></button>
                                            <a href="classes.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Class delete karna hai?')"><i class="fas fa-trash"></i></a>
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
    
    <!-- Class Modal -->
    <div class="modal fade" id="classModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Naya Class Jodein</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="classForm" method="POST" action="">
                        <input type="hidden" id="edit_id" name="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Class Name *</label>
                            <input type="text" class="form-control" name="class_name" id="class_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Monthly Fee (₹) *</label>
                            <input type="number" class="form-control" name="monthly_fee" id="monthly_fee" required step="0.01">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Attendance Type *</label>
                            <select class="form-select" name="attendance_type" id="attendance_type" required>
                                <option value="single">Single (Nazra)</option>
                                <option value="double">Double (Hifz - Morning/Evening)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="description" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save Karein</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editClass(data) {
            document.getElementById('modalTitle').textContent = 'Edit Class';
            document.getElementById('edit_id').value = data.id;
            document.getElementById('class_name').value = data.class_name;
            document.getElementById('monthly_fee').value = data.monthly_fee;
            document.getElementById('attendance_type').value = data.attendance_type;
            document.getElementById('description').value = data.description || '';
            new bootstrap.Modal(document.getElementById('classModal')).show();
        }
        
        document.getElementById('classModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('classForm').reset();
            document.getElementById('edit_id').value = '';
            document.getElementById('modalTitle').textContent = 'Naya Class Jodein';
        });
    </script>
</body>
</html>
