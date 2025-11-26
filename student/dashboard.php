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
$userId = $_SESSION['user_id'];

$sql = "SELECT s.*, u.name, u.email, u.mobile 
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = $studentId";
$result = $conn->query($sql);
$student = $result->fetch_assoc();

// Get attendance count
$sql = "SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days
        FROM attendance 
        WHERE student_id = $studentId";
$attendanceResult = $conn->query($sql);
$attendance = $attendanceResult->fetch_assoc();

// Get pending leave applications
$sql = "SELECT COUNT(*) as pending_leaves 
        FROM leave_applications 
        WHERE student_id = $studentId AND status = 'pending'";
$leavesResult = $conn->query($sql);
$leaves = $leavesResult->fetch_assoc();

// Get upcoming meal bookings
$sql = "SELECT COUNT(*) as upcoming_meals 
        FROM meal_bookings 
        WHERE student_id = $studentId AND date >= CURDATE()";
$mealsResult = $conn->query($sql);
$meals = $mealsResult->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Student Dashboard</p>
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
            <h2>Welcome, <?php echo $_SESSION['name']; ?>!</h2>
            
            <div class="dashboard">
                <div class="dashboard-card">
                    <h3>Student Information</h3>
                    <p><strong>Name:</strong> <?php echo $student['name']; ?></p>
                    <p><strong>Application Number:</strong> <?php echo $student['application_number']; ?></p>
                    <p><strong>Hostel:</strong> <?php echo $student['hostel_name']; ?></p>
                    <p><strong>Room Number:</strong> <?php echo $student['room_number']; ?></p>
                    <p><strong>Email:</strong> <?php echo $student['email']; ?></p>
                    <p><strong>Mobile:</strong> <?php echo $student['mobile']; ?></p>
                </div>
                
                <div class="dashboard-card">
                    <h3>Attendance Summary</h3>
                    <?php if ($attendance['total_days'] > 0): ?>
                        <p><strong>Total Days:</strong> <?php echo $attendance['total_days']; ?></p>
                        <p><strong>Present Days:</strong> <?php echo $attendance['present_days']; ?></p>
                        <p><strong>Absent Days:</strong> <?php echo $attendance['total_days'] - $attendance['present_days']; ?></p>
                        <p><strong>Attendance Percentage:</strong> 
                            <?php echo round(($attendance['present_days'] / $attendance['total_days']) * 100, 2); ?>%
                        </p>
                    <?php else: ?>
                        <p>No attendance records found.</p>
                    <?php endif; ?>
                    <a href="attendance.php" class="btn">View Attendance</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Quick Actions</h3>
                    <a href="meal-booking.php" class="btn">Book Meal</a>
                    <a href="leave-application.php" class="btn">Apply for Leave</a>
                    <p><strong>Pending Leave Applications:</strong> <?php echo $leaves['pending_leaves']; ?></p>
                    <p><strong>Upcoming Meal Bookings:</strong> <?php echo $meals['upcoming_meals']; ?></p>
                </div>
            </div>
            
            <div class="dashboard-card">
                <h3>Recent Activities</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Activity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Get recent activities (leave applications and meal bookings)
                            $sql = "SELECT 'Leave Application' as activity_type, created_at as date, status 
                                    FROM leave_applications 
                                    WHERE student_id = $studentId
                                    UNION
                                    SELECT 'Meal Booking' as activity_type, created_at as date, 'booked' as status 
                                    FROM meal_bookings 
                                    WHERE student_id = $studentId
                                    ORDER BY date DESC
                                    LIMIT 5";
                            $activitiesResult = $conn->query($sql);
                            
                            if ($activitiesResult->num_rows > 0) {
                                while ($activity = $activitiesResult->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . date('Y-m-d', strtotime($activity['date'])) . "</td>";
                                    echo "<td>" . $activity['activity_type'] . "</td>";
                                    echo "<td>" . ucfirst($activity['status']) . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3'>No recent activities found.</td></tr>";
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
