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

// Handle leave application approval/rejection
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $leaveId = intval($_POST['leave_id']);
    $action = $conn->real_escape_string($_POST['action']);
    
    if ($action == 'approve' || $action == 'reject') {
        $status = ($action == 'approve') ? 'approved' : 'rejected';
        
        $sql = "UPDATE leave_applications 
                SET status = '$status', admin_id = $adminId 
                WHERE id = $leaveId";
        
        if ($conn->query($sql) === TRUE) {
            $success = "Leave application " . $status . " successfully.";
            
            // If approved and leave is more than 5 days, ensure reduction form is generated
            if ($status == 'approved') {
                $sql = "SELECT * FROM leave_applications WHERE id = $leaveId";
                $leaveResult = $conn->query($sql);
                $leave = $leaveResult->fetch_assoc();
                
                // Calculate number of days
                $start = new DateTime($leave['start_date']);
                $end = new DateTime($leave['end_date']);
                $interval = $start->diff($end);
                $days = $interval->days + 1; // Include both start and end dates
                
                if ($days > 5 && $leave['reduction_form_generated'] == 0) {
                    // Update leave application
                    $sql = "UPDATE leave_applications SET reduction_form_generated = 1 WHERE id = $leaveId";
                    $conn->query($sql);
                    
                    // Create reduction form
                    $sql = "INSERT INTO reduction_forms (leave_application_id, reduction_days) 
                            VALUES ($leaveId, $days)";
                    $conn->query($sql);
                    
                    $success .= " A reduction form has been generated for this leave.";
                }
            }
        } else {
            $error = "Error updating leave application: " . $conn->error;
        }
    }
}

// Get filter status
$status = isset($_GET['status']) ? $_GET['status'] : 'pending';

// Get leave applications
$sql = "SELECT la.*, s.application_number, s.room_number, u.name 
        FROM leave_applications la
        JOIN students s ON la.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE s.hostel_name = '" . $admin['hostel_name'] . "' ";

if ($status != 'all') {
    $sql .= "AND la.status = '$status' ";
}

$sql .= "ORDER BY la.created_at DESC";
$leavesResult = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Applications - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Leave Applications</p>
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
            <h2>Leave Applications for <?php echo $admin['hostel_name']; ?> Hostel</h2>
            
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
                            <option value="approved" <?php echo ($status == 'approved') ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo ($status == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                            <option value="all" <?php echo ($status == 'all') ? 'selected' : ''; ?>>All</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Leave Applications</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Applied On</th>
                                <th>Room No.</th>
                                <th>Application No.</th>
                                <th>Name</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Days</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($leavesResult->num_rows > 0) {
                                while ($leave = $leavesResult->fetch_assoc()) {
                                    // Calculate number of days
                                    $start = new DateTime($leave['start_date']);
                                    $end = new DateTime($leave['end_date']);
                                    $interval = $start->diff($end);
                                    $days = $interval->days + 1; // Include both start and end dates
                                    
                                    echo "<tr>";
                                    echo "<td>" . date('d M Y', strtotime($leave['created_at'])) . "</td>";
                                    echo "<td>" . $leave['room_number'] . "</td>";
                                    echo "<td>" . $leave['application_number'] . "</td>";
                                    echo "<td>" . $leave['name'] . "</td>";
                                    echo "<td>" . date('d M Y', strtotime($leave['start_date'])) . "</td>";
                                    echo "<td>" . date('d M Y', strtotime($leave['end_date'])) . "</td>";
                                    echo "<td>" . $days . "</td>";
                                    echo "<td>" . $leave['reason'] . "</td>";
                                    echo "<td>" . ucfirst($leave['status']) . "</td>";
                                    echo "<td>";
                                    
                                    if ($leave['status'] == 'pending') {
                                        echo "<form method='post' action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' style='display:inline;'>";
                                        echo "<input type='hidden' name='leave_id' value='" . $leave['id'] . "'>";
                                        echo "<input type='hidden' name='action' value='approve'>";
                                        echo "<button type='submit' class='btn btn-success'>Approve</button>";
                                        echo "</form> ";
                                        
                                        echo "<form method='post' action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' style='display:inline;'>";
                                        echo "<input type='hidden' name='leave_id' value='" . $leave['id'] . "'>";
                                        echo "<input type='hidden' name='action' value='reject'>";
                                        echo "<button type='submit' class='btn btn-danger'>Reject</button>";
                                        echo "</form>";
                                    } else {
                                        echo "No actions available";
                                    }
                                    
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='10'>No leave applications found.</td></tr>";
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
