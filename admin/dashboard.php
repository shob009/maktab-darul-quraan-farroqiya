<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get dashboard statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'")->fetch_assoc()['count'];
$total_ustad = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'ustad' AND status = 'active'")->fetch_assoc()['count'];
$total_classes = $conn->query("SELECT COUNT(*) as count FROM classes WHERE status = 'active'")->fetch_assoc()['count'];

// Today's attendance
$today = date('Y-m-d');
$present_today = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE date = '$today' AND (morning_status = 'present' OR evening_status = 'present')")->fetch_assoc()['count'];
$absent_today = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE date = '$today' AND (morning_status = 'absent' OR evening_status = 'absent')")->fetch_assoc()['count'];
$leave_today = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE date = '$today' AND (morning_status = 'leave' OR evening_status = 'leave')")->fetch_assoc()['count'];

// Fee statistics
$current_month = date('F');
$current_year = date('Y');
$monthly_collection = $conn->query("SELECT SUM(paid_amount) as total FROM fees WHERE month = '$current_month' AND year = $current_year")->fetch_assoc()['total'] ?? 0;
$pending_fees = $conn->query("SELECT SUM(pending_amount) as total FROM fees WHERE pending_amount > 0")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Maktab Darul Farooqiya</title>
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
                    <a class="nav-link active" href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                    <a class="nav-link" href="students.php"><i class="fas fa-user-graduate"></i> Students</a>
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
                    <h2>Admin Dashboard</h2>
                    <div class="text-end">
                        <span class="text-muted">Welcome, <?php echo $_SESSION['full_name']; ?></span>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="stat-label mb-1">Total Students</p>
                                        <h3 class="stat-value"><?php echo $total_students; ?></h3>
                                    </div>
                                    <i class="fas fa-user-graduate stat-icon"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="stat-label mb-1">Total Ustad</p>
                                        <h3 class="stat-value"><?php echo $total_ustad; ?></h3>
                                    </div>
                                    <i class="fas fa-users stat-icon"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="stat-label mb-1">Total Classes</p>
                                        <h3 class="stat-value"><?php echo $total_classes; ?></h3>
                                    </div>
                                    <i class="fas fa-chalkboard stat-icon"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="stat-label mb-1">Monthly Collection</p>
                                        <h3 class="stat-value"><?php echo formatCurrency($monthly_collection); ?></h3>
                                    </div>
                                    <i class="fas fa-rupee-sign stat-icon"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Today's Attendance -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="stat-label mb-1">Aaj Hazir</p>
                                        <h3 class="stat-value text-success"><?php echo $present_today; ?></h3>
                                    </div>
                                    <i class="fas fa-check-circle stat-icon text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="stat-label mb-1">Aaj Gair Hazir</p>
                                        <h3 class="stat-value text-danger"><?php echo $absent_today; ?></h3>
                                    </div>
                                    <i class="fas fa-times-circle stat-icon text-danger"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="stat-label mb-1">Aaj Rukhsat</p>
                                        <h3 class="stat-value text-warning"><?php echo $leave_today; ?></h3>
                                    </div>
                                    <i class="fas fa-clock stat-icon text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pending Fees -->
                <div class="card stat-card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="stat-label mb-1">Total Pending Fees</p>
                                <h3 class="stat-value text-danger"><?php echo formatCurrency($pending_fees); ?></h3>
                            </div>
                            <a href="fees.php" class="btn btn-primary">View Details</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
