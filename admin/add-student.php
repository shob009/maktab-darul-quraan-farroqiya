<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $father_name = trim($_POST['father_name']);
    $mobile = trim($_POST['mobile']);
    $address = trim($_POST['address']);
    $class_id = intval($_POST['class_id']);
    $admission_date = $_POST['admission_date'];
    
    if (empty($name) || empty($father_name) || empty($mobile) || empty($class_id) || empty($admission_date)) {
        $error = 'Sab zaroori fields bharein';
    } else {
        // Get class fee
        $class = $conn->query("SELECT monthly_fee FROM classes WHERE id = $class_id")->fetch_assoc();
        $monthly_fee = $class['monthly_fee'];
        
        // Generate student ID
        $student_id = generateStudentID();
        
        $stmt = $conn->prepare("INSERT INTO students (student_id, name, father_name, mobile, address, class_id, monthly_fee, admission_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("ssssisds", $student_id, $name, $father_name, $mobile, $address, $class_id, $monthly_fee, $admission_date);
        
        if ($stmt->execute()) {
            $success = 'Student successfully add ho gaya! Student ID: ' . $student_id;
        } else {
            $error = 'Error: ' . $stmt->error;
        }
    }
}

// Get all classes
$classes = $conn->query("SELECT * FROM classes WHERE status = 'active'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - Maktab Darul Farooqiya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-3 text-center border-bottom">
                    <h4 class="madrasa-title mb-1">مكتب</h4>
                    <small class="text-white-50">Admin Panel</small>
                </div>
                <nav class="nav flex-column mt-3">
                    <a class="nav-link" href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                    <a class="nav-link active" href="students.php"><i class="fas fa-user-graduate"></i> Students</a>
                    <a class="nav-link" href="classes.php"><i class="fas fa-chalkboard-teacher"></i> Classes</a>
                    <a class="nav-link" href="ustad.php"><i class="fas fa-users"></i> Ustad</a>
                    <a class="nav-link" href="attendance.php"><i class="fas fa-clipboard-check"></i> Attendance</a>
                    <a class="nav-link" href="fees.php"><i class="fas fa-rupee-sign"></i> Fees</a>
                    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                    <a class="nav-link" href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Naya Student Jodein</h2>
                    <a href="students.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Wapas Jayein</a>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="card form-card">
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Student Name *</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Father Name *</label>
                                    <input type="text" class="form-control" name="father_name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Mobile Number *</label>
                                    <input type="text" class="form-control" name="mobile" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="1"></textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Class *</label>
                                    <select class="form-select" name="class_id" required onchange="updateFee()">
                                        <option value="">Select Class</option>
                                        <?php while ($row = $classes->fetch_assoc()): ?>
                                            <option value="<?php echo $row['id']; ?>" data-fee="<?php echo $row['monthly_fee']; ?>">
                                                <?php echo $row['class_name']; ?> - ₹<?php echo $row['monthly_fee']; ?>/month
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Monthly Fee (Auto)</label>
                                    <input type="text" class="form-control" id="monthly_fee" name="monthly_fee" readonly>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Admission Date *</label>
                                    <input type="date" class="form-control" name="admission_date" required value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">Student Save Karein</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateFee() {
            const select = document.querySelector('select[name="class_id"]');
            const feeInput = document.getElementById('monthly_fee');
            const selectedOption = select.options[select.selectedIndex];
            const fee = selectedOption.getAttribute('data-fee');
            feeInput.value = fee ? '₹' + fee : '';
        }
    </script>
</body>
</html>
