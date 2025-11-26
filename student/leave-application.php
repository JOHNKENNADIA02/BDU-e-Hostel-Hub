<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'student') {
    header("Location: login.php");
    exit();
}

// Get student details
$studentId = $_SESSION['student_id'];

$error = '';
$success = '';

// Handle leave application form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $startDate = $conn->real_escape_string($_POST['start_date']);
    $endDate = $conn->real_escape_string($_POST['end_date']);
    $reason = $conn->real_escape_string($_POST['reason']);
    
    // Validate inputs
    if (empty($startDate) || empty($endDate) || empty($reason)) {
        $error = "All fields are required";
    } elseif (strtotime($startDate) < strtotime(date('Y-m-d'))) {
        $error = "Start date cannot be in the past";
    } elseif (strtotime($endDate) < strtotime($startDate)) {
        $error = "End date cannot be before start date";
    } else {
        // Calculate number of days
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $interval = $start->diff($end);
        $days = $interval->days + 1; // Include both start and end dates
        
        // Check if reduction form is needed
        $reductionNeeded = ($days > 5) ? 1 : 0;
        
        // Insert leave application
        $sql = "INSERT INTO leave_applications (student_id, start_date, end_date, reason, reduction_form_generated) 
                VALUES ($studentId, '$startDate', '$endDate', '$reason', $reductionNeeded)";
        
        if ($conn->query($sql) === TRUE) {
            $leaveId = $conn->insert_id;
            
            // If reduction form is needed, create it
            if ($reductionNeeded) {
                $sql = "INSERT INTO reduction_forms (leave_application_id, reduction_days) 
                        VALUES ($leaveId, $days)";
                $conn->query($sql);
                
                $success = "Leave application submitted successfully. A reduction form has been generated for your $days days leave.";
            } else {
                $success = "Leave application submitted successfully.";
            }
        } else {
            $error = "Error submitting leave application: " . $conn->error;
        }
    }
}

// Get leave applications
$sql = "SELECT * FROM leave_applications 
        WHERE student_id = $studentId 
        ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Application - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Leave Application</p>
        </header>
        
        <nav class="navbar">
            <div class="nav-container">
                <a href="dashboard.php" class="nav-logo">Student Portal</a>
                <ul class="nav-menu">
                    <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                    <li class="nav-item"><a href="attendance.php" class="nav-link">Attendance</a></li>
                    <li class="nav-item"><a href="meal-booking.php" class="nav-link">Meal Booking</a></li>
                    <li class="nav-item"><a href="leave-application.php" class="nav-link">Leave Application</a></li>
                    <li class="nav-item"><a href="profile.php" class="nav-link">Profile</a></li>
                    <li class="nav-item"><a href="logout.php" class="nav-link">Logout</a></li>
                </ul>
            </div>
        </nav>
        
        <main>
            <h2>Leave Application</h2>
            
            <div class="form-container">
                <h3 class="form-title">Apply for Leave</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="reason">Reason for Leave</label>
                        <textarea id="reason" name="reason" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <p class="note"><strong>Note:</strong> If your leave exceeds 5 days, a reduction form will be automatically generated.</p>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Submit Application</button>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Leave Applications History</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Applied On</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Days</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Reduction Form</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    // Calculate number of days
                                    $start = new DateTime($row['start_date']);
                                    $end = new DateTime($row['end_date']);
                                    $interval = $start->diff($end);
                                    $days = $interval->days + 1; // Include both start and end dates
                                    
                                    echo "<tr>";
                                    echo "<td>" . date('d M Y', strtotime($row['created_at'])) . "</td>";
                                    echo "<td>" . date('d M Y', strtotime($row['start_date'])) . "</td>";
                                    echo "<td>" . date('d M Y', strtotime($row['end_date'])) . "</td>";
                                    echo "<td>" . $days . "</td>";
                                    echo "<td>" . $row['reason'] . "</td>";
                                    echo "<td>" . ucfirst($row['status']) . "</td>";
                                    echo "<td>" . ($row['reduction_form_generated'] ? 'Generated' : 'Not Required') . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7'>No leave applications found.</td></tr>";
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
