<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$selected_date = $_GET['date'] ?? date('Y-m-d');
$selected_class = $_GET['class_id'] ?? '';

// Get classes
$classes = $conn->query("SELECT * FROM classes WHERE status = 'active'");

// Get students based on filters
$where = "WHERE s.status = 'active'";
$params = [];
$types = "";

if (!empty($selected_class)) {
    $where .= " AND s.class_id = ?";
    $params[] = $selected_class;
    $types .= "i";
}

$query = "SELECT s.*, c.class_name, c.attendance_type FROM students s LEFT JOIN classes c ON s.class_id = c.id $where ORDER BY s.name";
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $students = $stmt->get_result();
} else {
    $students = $conn->query($query);
}

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = $_POST['date'];
    $marked_by = $_SESSION['user_id'];
    
    foreach ($_POST['attendance'] as $student_id => $attendance_data) {
        $class_id = $attendance_data['class_id'];
        $morning_status = $attendance_data['morning_status'] ?? null;
        $evening_status = $attendance_data['evening_status'] ?? null;
        
        // Check if attendance already exists
        $check = $conn->query("SELECT id FROM attendance WHERE student_id = $student_id AND date = '$date'");
        
        if ($check->num_rows > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE attendance SET morning_status = ?, evening_status = ?, marked_by = ? WHERE student_id = ? AND date = ?");
            $stmt->bind_param("ssiis", $morning_status, $evening_status, $marked_by, $student_id, $date);
            $stmt->execute();
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO attendance (student_id, class_id, date, morning_status, evening_status, marked_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssi", $student_id, $class_id, $date, $morning_status, $evening_status, $marked_by);
            $stmt->execute();
        }
    }
    
    $success = "Attendance successfully save ho gaya!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Maktab Darul Farooqiya</title>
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
                    <a class="nav-link" href="ustad.php"><i class="fas fa-users"></i> Ustad</a>
                    <a class="nav-link active" href="attendance.php"><i class="fas fa-clipboard-check"></i> Attendance</a>
                    <a class="nav-link" href="fees.php"><i class="fas fa-rupee-sign"></i> Fees</a>
                    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                    <a class="nav-link" href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Attendance Management</h2>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <!-- Filters -->
                <div class="card form-card mb-4">
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Date</label>
                                    <input type="date" class="form-control" name="date" value="<?php echo $selected_date; ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Class</label>
                                    <select class="form-select" name="class_id">
                                        <option value="">All Classes</option>
                                        <?php while ($row = $classes->fetch_assoc()): ?>
                                            <option value="<?php echo $row['id']; ?>" <?php echo $selected_class == $row['id'] ? 'selected' : ''; ?>>
                                                <?php echo $row['class_name']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary">Filter Karein</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Attendance Form -->
                <form method="POST" action="">
                    <input type="hidden" name="date" value="<?php echo $selected_date; ?>">
                    <div class="card table-custom">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5>Attendance - <?php echo formatDateHindi($selected_date); ?></h5>
                                <div>
                                    <button type="button" class="btn btn-sm btn-success" onclick="markAll('present')">Sab Hazir</button>
                                    <button type="button" class="btn btn-sm btn-warning" onclick="markAll('leave')">Sab Rukhsat</button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>Class</th>
                                            <th>Morning</th>
                                            <th>Evening</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = $students->fetch_assoc()): 
                                            // Get existing attendance
                                            $existing = $conn->query("SELECT * FROM attendance WHERE student_id = {$row['id']} AND date = '$selected_date'")->fetch_assoc();
                                            $morning = $existing['morning_status'] ?? '';
                                            $evening = $existing['evening_status'] ?? '';
                                        ?>
                                        <tr>
                                            <td><?php echo $row['student_id']; ?></td>
                                            <td><?php echo $row['name']; ?></td>
                                            <td><?php echo $row['class_name']; ?></td>
                                            <td>
                                                <div class="attendance-radio">
                                                    <input type="radio" name="attendance[<?php echo $row['id']; ?>][morning_status]" value="present" id="m_present_<?php echo $row['id']; ?>" <?php echo $morning == 'present' ? 'checked' : ''; ?>>
                                                    <label for="m_present_<?php echo $row['id']; ?>" class="present">Hazir</label>
                                                    
                                                    <input type="radio" name="attendance[<?php echo $row['id']; ?>][morning_status]" value="absent" id="m_absent_<?php echo $row['id']; ?>" <?php echo $morning == 'absent' ? 'checked' : ''; ?>>
                                                    <label for="m_absent_<?php echo $row['id']; ?>" class="absent">Gair Hazir</label>
                                                    
                                                    <input type="radio" name="attendance[<?php echo $row['id']; ?>][morning_status]" value="leave" id="m_leave_<?php echo $row['id']; ?>" <?php echo $morning == 'leave' ? 'checked' : ''; ?>>
                                                    <label for="m_leave_<?php echo $row['id']; ?>" class="leave">Rukhsat</label>
                                                </div>
                                                <input type="hidden" name="attendance[<?php echo $row['id']; ?>][class_id]" value="<?php echo $row['class_id']; ?>">
                                            </td>
                                            <td>
                                                <?php if ($row['attendance_type'] == 'double'): ?>
                                                    <div class="attendance-radio">
                                                        <input type="radio" name="attendance[<?php echo $row['id']; ?>][evening_status]" value="present" id="e_present_<?php echo $row['id']; ?>" <?php echo $evening == 'present' ? 'checked' : ''; ?>>
                                                        <label for="e_present_<?php echo $row['id']; ?>" class="present">Hazir</label>
                                                        
                                                        <input type="radio" name="attendance[<?php echo $row['id']; ?>][evening_status]" value="absent" id="e_absent_<?php echo $row['id']; ?>" <?php echo $evening == 'absent' ? 'checked' : ''; ?>>
                                                        <label for="e_absent_<?php echo $row['id']; ?>" class="absent">Gair Hazir</label>
                                                        
                                                        <input type="radio" name="attendance[<?php echo $row['id']; ?>][evening_status]" value="leave" id="e_leave_<?php echo $row['id']; ?>" <?php echo $evening == 'leave' ? 'checked' : ''; ?>>
                                                        <label for="e_leave_<?php echo $row['id']; ?>" class="leave">Rukhsat</label>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A (Single Attendance)</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary btn-lg">Attendance Save Karein</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function markAll(status) {
            const radios = document.querySelectorAll('input[type="radio"][value="' + status + '"]');
            radios.forEach(radio => radio.checked = true);
        }
    </script>
</body>
</html>
