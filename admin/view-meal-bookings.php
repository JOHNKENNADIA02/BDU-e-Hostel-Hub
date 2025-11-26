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

// Get date for meal bookings
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get meal bookings for the selected date
$sql = "SELECT mb.*, s.application_number, s.room_number, u.name 
        FROM meal_bookings mb
        JOIN students s ON mb.student_id = s.id
        JOIN users u ON s.user_id = u.id
        WHERE s.hostel_name = '" . $admin['hostel_name'] . "' 
        AND mb.date = '$date'
        ORDER BY s.room_number, u.name";
$bookingsResult = $conn->query($sql);

// Get summary of meal bookings
$sql = "SELECT 
            COUNT(*) as total_bookings,
            SUM(eggs) as total_eggs,
            SUM(chicken) as total_chicken
        FROM meal_bookings mb
        JOIN students s ON mb.student_id = s.id
        WHERE s.hostel_name = '" . $admin['hostel_name'] . "' 
        AND mb.date = '$date'";
$summaryResult = $conn->query($sql);
$summary = $summaryResult->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Meal Bookings - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>View Meal Bookings</p>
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
            <h2>Meal Bookings for <?php echo $admin['hostel_name']; ?> Hostel</h2>
            
            <div class="filter-container">
                <form action="" method="get" class="filter-form">
                    <div class="form-group">
                        <label for="date">Select Date:</label>
                        <input type="date" id="date" name="date" class="form-control" value="<?php echo $date; ?>">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Meal Bookings Summary for <?php echo date('d F Y', strtotime($date)); ?></h3>
                <p><strong>Total Bookings:</strong> <?php echo $summary['total_bookings']; ?></p>
                <p><strong>Total Eggs:</strong> <?php echo $summary['total_eggs'] ? $summary['total_eggs'] : 0; ?></p>
                <p><strong>Total Chicken Portions:</strong> <?php echo $summary['total_chicken'] ? $summary['total_chicken'] : 0; ?></p>
                
                <div class="print-export">
                    <button onclick="window.print()" class="btn">Print Report</button>
                    <a href="export-meal-bookings.php?date=<?php echo $date; ?>" class="btn">Export to CSV</a>
                </div>
            </div>
            
            <div class="dashboard-card">
                <h3>Meal Bookings Details</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Room No.</th>
                                <th>Application No.</th>
                                <th>Name</th>
                                <th>Eggs</th>
                                <th>Chicken</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($bookingsResult->num_rows > 0) {
                                while ($booking = $bookingsResult->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . $booking['room_number'] . "</td>";
                                    echo "<td>" . $booking['application_number'] . "</td>";
                                    echo "<td>" . $booking['name'] . "</td>";
                                    echo "<td>" . $booking['eggs'] . "</td>";
                                    echo "<td>" . ($booking['chicken'] ? 'Yes' : 'No') . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No meal bookings found for this date.</td></tr>";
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
