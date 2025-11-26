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
$userId = $_SESSION['user_id'];

$sql = "SELECT a.*, u.name, u.email, u.mobile 
        FROM admins a 
        JOIN users u ON a.user_id = u.id 
        WHERE a.id = $adminId";
$result = $conn->query($sql);
$admin = $result->fetch_assoc();

// Get hostel students count
$sql = "SELECT COUNT(*) as student_count 
        FROM students 
        WHERE hostel_name = '" . $admin['hostel_name'] . "'";
$studentCountResult = $conn->query($sql);
$studentCount = $studentCountResult->fetch_assoc();

// Get today's attendance count
$today = date('Y-m-d');
$sql = "SELECT 
            COUNT(*) as total_marked,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count
        FROM attendance 
        WHERE date = '$today' 
        AND marked_by = $adminId";
$attendanceResult = $conn->query($sql);
$attendance = $attendanceResult->fetch_assoc();

// Get pending leave applications count
$sql = "SELECT COUNT(*) as pending_leaves 
        FROM leave_applications la
        JOIN students s ON la.student_id = s.id
        WHERE s.hostel_name = '" . $admin['hostel_name'] . "' 
        AND la.status = 'pending'";
$leavesResult = $conn->query($sql);
$leaves = $leavesResult->fetch_assoc();

// Get today's meal bookings count
$sql = "SELECT 
            COUNT(*) as total_bookings,
            SUM(eggs) as total_eggs,
            SUM(chicken) as total_chicken
        FROM meal_bookings mb
        JOIN students s ON mb.student_id = s.id
        WHERE s.hostel_name = '" . $admin['hostel_name'] . "' 
        AND mb.date = '$today'";
$mealsResult = $conn->query($sql);
$meals = $mealsResult->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Admin Dashboard</p>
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
            <h2>Welcome, <?php echo $_SESSION['name']; ?>!</h2>
            
            <div class="dashboard">
                <div class="dashboard-card">
                    <h3>Admin Information</h3>
                    <p><strong>Name:</strong> <?php echo $admin['name']; ?></p>
                    <p><strong>Hostel:</strong> <?php echo $admin['hostel_name']; ?></p>
                    <p><strong>Email:</strong> <?php echo $admin['email']; ?></p>
                    <p><strong>Mobile:</strong> <?php echo $admin['mobile']; ?></p>
                </div>
                
                <div class="dashboard-card">
                    <h3>Hostel Summary</h3>
                    <p><strong>Total Students:</strong> <?php echo $studentCount['student_count']; ?></p>
                    <p><strong>Today's Attendance:</strong> 
                        <?php 
                        if ($attendance['total_marked'] > 0) {
                            echo $attendance['present_count'] . " present out of " . $attendance['total_marked'] . " marked";
                        } else {
                            echo "Not marked yet";
                        }
                        ?>
                    </p>
                    <p><strong>Pending Leave Applications:</strong> <?php echo $leaves['pending_leaves']; ?></p>
                    <a href="manage-attendance.php" class="btn">Mark Attendance</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Today's Meal Summary</h3>
                    <p><strong>Total Bookings:</strong> <?php echo $meals['total_bookings']; ?></p>
                    <p><strong>Total Eggs:</strong> <?php echo $meals['total_eggs'] ? $meals['total_eggs'] : 0; ?></p>
                    <p><strong>Total Chicken Portions:</strong> <?php echo $meals['total_chicken'] ? $meals['total_chicken'] : 0; ?></p>
                    <a href="view-meal-bookings.php" class="btn">View Meal Details</a>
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
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Get recent activities (attendance marking, leave approvals)
                            $sql = "SELECT 'Attendance Marked' as activity, date as activity_date, 
                                    (SELECT COUNT(*) FROM attendance WHERE date = a.date AND marked_by = $adminId) as details
                                    FROM attendance a
                                    WHERE marked_by = $adminId
                                    GROUP BY date
                                    UNION
                                    SELECT 
                                        CASE 
                                            WHEN status = 'approved' THEN 'Leave Approved' 
                                            WHEN status = 'rejected' THEN 'Leave Rejected' 
                                            ELSE 'Leave Updated'
                                        END as activity,
                                        la.created_at as activity_date,
                                        CONCAT(u.name, ' (', s.application_number, ')') as details
                                    FROM leave_applications la
                                    JOIN students s ON la.student_id = s.id
                                    JOIN users u ON s.user_id = u.id
                                    WHERE la.admin_id = $adminId
                                    ORDER BY activity_date DESC
                                    LIMIT 5";
                            $activitiesResult = $conn->query($sql);
                            
                            if ($activitiesResult->num_rows > 0) {
                                while ($activity = $activitiesResult->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . date('Y-m-d', strtotime($activity['activity_date'])) . "</td>";
                                    echo "<td>" . $activity['activity'] . "</td>";
                                    echo "<td>" . $activity['details'] . "</td>";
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
