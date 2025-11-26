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

// Get month and year for filtering
$month = isset($_GET['month']) ? intval($_GET['month']) : date('m');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Get attendance records for the selected month
$sql = "SELECT * FROM attendance 
        WHERE student_id = $studentId 
        AND MONTH(date) = $month 
        AND YEAR(date) = $year
        ORDER BY date DESC";
$result = $conn->query($sql);

// Get attendance summary
$sql = "SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days
        FROM attendance 
        WHERE student_id = $studentId
        AND MONTH(date) = $month 
        AND YEAR(date) = $year";
$summaryResult = $conn->query($sql);
$summary = $summaryResult->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Student Attendance</p>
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
            <h2>Attendance Records</h2>
            
            <div class="filter-container">
                <form action="" method="get" class="filter-form">
                    <div class="form-group">
                        <label for="month">Month:</label>
                        <select name="month" id="month" class="form-select">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($i == $month) ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Year:</label>
                        <select name="year" id="year" class="form-select">
                            <?php for ($i = date('Y'); $i >= date('Y') - 5; $i--): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($i == $year) ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Attendance Summary for <?php echo date('F Y', mktime(0, 0, 0, $month, 1, $year)); ?></h3>
                <?php if ($summary['total_days'] > 0): ?>
                    <p><strong>Total Days:</strong> <?php echo $summary['total_days']; ?></p>
                    <p><strong>Present Days:</strong> <?php echo $summary['present_days']; ?></p>
                    <p><strong>Absent Days:</strong> <?php echo $summary['total_days'] - $summary['present_days']; ?></p>
                    <p><strong>Attendance Percentage:</strong> 
                        <?php echo round(($summary['present_days'] / $summary['total_days']) * 100, 2); ?>%
                    </p>
                <?php else: ?>
                    <p>No attendance records found for this month.</p>
                <?php endif; ?>
            </div>
            
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Marked By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                // Get admin name who marked attendance
                                $adminId = $row['marked_by'];
                                $adminSql = "SELECT u.name FROM users u 
                                            JOIN admins a ON u.id = a.user_id 
                                            WHERE a.id = $adminId";
                                $adminResult = $conn->query($adminSql);
                                $admin = $adminResult->fetch_assoc();
                                
                                echo "<tr>";
                                echo "<td>" . date('d F Y', strtotime($row['date'])) . "</td>";
                                echo "<td>" . ucfirst($row['status']) . "</td>";
                                echo "<td>" . $admin['name'] . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3'>No attendance records found for this month.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
        
        <footer>
            <p>&copy; <?php echo date("Y"); ?> BDU e-HostelHub. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>
