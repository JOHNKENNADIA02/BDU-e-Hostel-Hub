<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Get admin details
$adminId = $_SESSION['admin_id'];

$sql = "SELECT * FROM admins WHERE id = $adminId";
$result = $conn->query($sql);
$admin = $result->fetch_assoc();

$error = '';
$success = '';

// Handle reduction form processing
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $formId = intval($_POST['form_id']);
    
    $sql = "UPDATE reduction_forms 
            SET status = 'processed', processed_by = $adminId 
            WHERE id = $formId";
    
    if ($conn->query($sql) === TRUE) {
        $success = "Reduction form processed successfully.";
    } else {
        $error = "Error processing reduction form: " . $conn->error;
    }
}

// Get filter status
$status = isset($_GET['status']) ? $_GET['status'] : 'pending';

// Get reduction forms
$sql = "SELECT rf.*, la.start_date, la.end_date, s.application_number, s.room_number, u.name 
        FROM reduction_forms rf
        JOIN leave_applications la ON rf.leave_application_id = la.id
        JOIN students s ON la.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE s.hostel_name = '" . $admin['hostel_name'] . "' ";

if ($status != 'all') {
    $sql .= "AND rf.status = '$status' ";
}

$sql .= "ORDER BY rf.created_at DESC";
$formsResult = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reduction Forms - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Reduction Forms</p>
        </header>
        
        <nav class="navbar">
            <div class="nav-container">
                <a href="dashboard.php" class="nav-logo">Admin Portal</a>
                <ul class="nav-menu">
                    <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                    <li class="nav-item"><a href="manage-attendance.php" class="nav-link">Manage Attendance</a></li>
                    <li class="nav-item"><a href="view-meal-bookings.php" class="nav-link">View Meal Bookings</a></li>
                    <li class="nav-item"><a href="leave-applications.php" class="nav-link">Leave Applications</a></li>
                    <li class="nav-item"><a href="reduction-forms.php" class="nav-link">Reduction Forms</a></li>
                    <li class="nav-item"><a href="profile.php" class="nav-link">Profile</a></li>
                    <li class="nav-item"><a href="logout.php" class="nav-link">Logout</a></li>
                </ul>
            </div>
        </nav>
        
        <main>
            <h2>Reduction Forms for <?php echo $admin['hostel_name']; ?> Hostel</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="filter-container">
                <form action="" method="get" class="filter-form">
                    <div class="form-group">
                        <label for="status">Filter by Status:</label>
                        <select name="status" id="status" class="form-select">
                            <option value="pending" <?php echo ($status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="processed" <?php echo ($status == 'processed') ? 'selected' : ''; ?>>Processed</option>
                            <option value="all" <?php echo ($status == 'all') ? 'selected' : ''; ?>>All</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Reduction Forms</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Created On</th>
                                <th>Room No.</th>
                                <th>Application No.</th>
                                <th>Name</th>
                                <th>Leave Period</th>
                                <th>Days</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($formsResult->num_rows > 0) {
                                while ($form = $formsResult->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . date('d M Y', strtotime($form['created_at'])) . "</td>";
                                    echo "<td>" . $form['room_number'] . "</td>";
                                    echo "<td>" . $form['application_number'] . "</td>";
                                    echo "<td>" . $form['name'] . "</td>";
                                    echo "<td>" . date('d M Y', strtotime($form['start_date'])) . " to " . date('d M Y', strtotime($form['end_date'])) . "</td>";
                                    echo "<td>" . $form['reduction_days'] . "</td>";
                                    echo "<td>" . ucfirst($form['status']) . "</td>";
                                    echo "<td>";
                                    
                                    if ($form['status'] == 'pending') {
                                        echo "<form method='post' action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' style='display:inline;'>";
                                        echo "<input type='hidden' name='form_id' value='" . $form['id'] . "'>";
                                        echo "<button type='submit' class='btn btn-success'>Process Form</button>";
                                        echo "</form>";
                                    } else {
                                        echo "No actions available";
                                    }
                                    
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='8'>No reduction forms found.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
        
        <footer>
            <p>&copy; <?php echo date("Y"); ?> BDU e-HostelHub. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>
