<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$selected_month = $_GET['month'] ?? date('F');
$selected_year = $_GET['year'] ?? date('Y');

// Handle payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay_fee'])) {
    $fee_id = intval($_POST['fee_id']);
    $paid_amount = floatval($_POST['paid_amount']);
    $payment_method = $_POST['payment_method'];
    $payment_date = date('Y-m-d');
    
    // Get fee details
    $fee = $conn->query("SELECT * FROM fees WHERE id = $fee_id")->fetch_assoc();
    
    $new_paid = $fee['paid_amount'] + $paid_amount;
    $new_pending = $fee['pending_amount'] - $paid_amount;
    
    if ($new_pending < 0) $new_pending = 0;
    
    $stmt = $conn->prepare("UPDATE fees SET paid_amount = ?, pending_amount = ?, payment_date = ?, payment_method = ? WHERE id = ?");
    $stmt->bind_param("ddssi", $new_paid, $new_pending, $payment_date, $payment_method, $fee_id);
    $stmt->execute();
    
    $success = "Payment successfully add ho gaya!";
}

// Get all students with their fee status
$query = "SELECT s.*, c.class_name, 
          COALESCE(f.paid_amount, 0) as paid_amount,
          COALESCE(f.pending_amount, s.monthly_fee) as pending_amount,
          f.id as fee_id
          FROM students s 
          LEFT JOIN classes c ON s.class_id = c.id
          LEFT JOIN fees f ON s.id = f.student_id AND f.month = '$selected_month' AND f.year = '$selected_year'
          WHERE s.status = 'active'
          ORDER BY s.name";
$students = $conn->query($query);

// Generate fee records for current month if not exist
while ($row = $students->fetch_assoc()) {
    if ($row['fee_id'] === null) {
        $stmt = $conn->prepare("INSERT INTO fees (student_id, class_id, month, year, amount, paid_amount, pending_amount) VALUES (?, ?, ?, ?, ?, 0, ?)");
        $stmt->bind_param("iisidd", $row['id'], $row['class_id'], $selected_month, $selected_year, $row['monthly_fee'], $row['monthly_fee']);
        $stmt->execute();
    }
}

// Re-query after generating
$students = $conn->query($query);

// Get WhatsApp template
$whatsapp_template = getSetting('whatsapp_template');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees Management - Maktab Darul Farooqiya</title>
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
                    <a class="nav-link" href="attendance.php"><i class="fas fa-clipboard-check"></i> Attendance</a>
                    <a class="nav-link active" href="fees.php"><i class="fas fa-rupee-sign"></i> Fees</a>
                    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                    <a class="nav-link" href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Fees Management</h2>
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
                                    <label class="form-label">Month</label>
                                    <select class="form-select" name="month">
                                        <?php 
                                        $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                                        foreach ($months as $m): ?>
                                            <option value="<?php echo $m; ?>" <?php echo $selected_month == $m ? 'selected' : ''; ?>><?php echo $m; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Year</label>
                                    <select class="form-select" name="year">
                                        <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                            <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary">Filter Karein</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Fees Table -->
                <div class="card table-custom">
                    <div class="card-body">
                        <h5 class="mb-3">Fee Status - <?php echo $selected_month . ' ' . $selected_year; ?></h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Class</th>
                                        <th>Total Fee</th>
                                        <th>Paid</th>
                                        <th>Pending</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $students->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['student_id']; ?></td>
                                        <td><?php echo $row['name']; ?></td>
                                        <td><?php echo $row['class_name']; ?></td>
                                        <td><?php echo formatCurrency($row['monthly_fee']); ?></td>
                                        <td><?php echo formatCurrency($row['paid_amount']); ?></td>
                                        <td><?php echo formatCurrency($row['pending_amount']); ?></td>
                                        <td>
                                            <?php if ($row['pending_amount'] <= 0): ?>
                                                <span class="badge badge-active">Paid</span>
                                            <?php else: ?>
                                                <span class="badge badge-inactive">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['pending_amount'] > 0): ?>
                                                <button class="btn btn-sm btn-success" onclick="openPaymentModal(<?php echo $row['id']; ?>, <?php echo $row['fee_id']; ?>, <?php echo $row['pending_amount']; ?>, '<?php echo $row['name']; ?>', '<?php echo $row['class_name']; ?>')">
                                                    <i class="fas fa-rupee-sign"></i> Pay
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-whatsapp" onclick="sendWhatsApp(<?php echo htmlspecialchars(json_encode($row)); ?>)">
                                                    <i class="fab fa-whatsapp"></i> Receipt
                                                </button>
                                            <?php endif; ?>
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
    
    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Fee Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="">
                        <input type="hidden" name="fee_id" id="fee_id">
                        <input type="hidden" name="pay_fee" value="1">
                        <p><strong>Student:</strong> <span id="student_name"></span></p>
                        <p><strong>Class:</strong> <span id="class_name"></span></p>
                        <p><strong>Pending Amount:</strong> <span id="pending_amount"></span></p>
                        <div class="mb-3">
                            <label class="form-label">Payment Amount</label>
                            <input type="number" class="form-control" name="paid_amount" id="paid_amount" required step="0.01">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select class="form-select" name="payment_method">
                                <option value="Cash">Cash</option>
                                <option value="Online">Online</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Payment Save Karein</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function openPaymentModal(studentId, feeId, pending, name, className) {
            document.getElementById('fee_id').value = feeId;
            document.getElementById('student_name').textContent = name;
            document.getElementById('class_name').textContent = className;
            document.getElementById('pending_amount').textContent = '₹' + pending;
            document.getElementById('paid_amount').value = pending;
            new bootstrap.Modal(document.getElementById('paymentModal')).show();
        }
        
        function sendWhatsApp(student) {
            const template = `<?php echo addslashes($whatsapp_template); ?>`;
            const message = template
                .replace('{student_name}', student.name)
                .replace('{class_name}', student.class_name)
                .replace('{month}', '<?php echo $selected_month; ?>')
                .replace('{fee}', student.monthly_fee)
                .replace('{paid}', student.paid_amount)
                .replace('{pending}', student.pending_amount);
            
            const encoded = encodeURIComponent(message);
            window.open(`https://wa.me/${student.mobile}?text=${encoded}`, '_blank');
        }
    </script>
</body>
</html>
