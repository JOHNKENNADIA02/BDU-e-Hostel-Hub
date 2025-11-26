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

// Handle meal booking form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date = $conn->real_escape_string($_POST['date']);
    $eggs = intval($_POST['eggs']);
    $chicken = isset($_POST['chicken']) ? 1 : 0;
    
    // Validate inputs
    if (empty($date)) {
        $error = "Date is required";
    } elseif ($eggs < 0 || $eggs > 5) {
        $error = "Number of eggs must be between 0 and 5";
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $error = "Cannot book meals for past dates";
    } else {
        // Check if booking already exists for this date
        $sql = "SELECT id FROM meal_bookings WHERE student_id = $studentId AND date = '$date'";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            // Update existing booking
            $bookingId = $result->fetch_assoc()['id'];
            $sql = "UPDATE meal_bookings SET eggs = $eggs, chicken = $chicken WHERE id = $bookingId";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Meal booking updated successfully";
            } else {
                $error = "Error updating meal booking: " . $conn->error;
            }
        } else {
            // Create new booking
            $sql = "INSERT INTO meal_bookings (student_id, date, eggs, chicken) VALUES ($studentId, '$date', $eggs, $chicken)";
            
            if ($conn->query($sql) === TRUE) {
                $success = "Meal booked successfully";
            } else {
                $error = "Error booking meal: " . $conn->error;
            }
        }
    }
}

// Get upcoming meal bookings
$sql = "SELECT * FROM meal_bookings 
        WHERE student_id = $studentId 
        AND date >= CURDATE()
        ORDER BY date ASC";
$upcomingResult = $conn->query($sql);

// Get past meal bookings
$sql = "SELECT * FROM meal_bookings 
        WHERE student_id = $studentId 
        AND date < CURDATE()
        ORDER BY date DESC
        LIMIT 10";
$pastResult = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meal Booking - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Meal Booking</p>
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
            <h2>Meal Booking</h2>
            
            <div class="form-container">
                <h3 class="form-title">Book Your Meal</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <label for="date">Date</label>
                        <input type="date" id="date" name="date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="eggs">Number of Eggs (0-5)</label>
                        <input type="number" id="eggs" name="eggs" class="form-control" min="0" max="5" value="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="chicken">Chicken</label>
                        <div class="checkbox-container">
                            <input type="checkbox" id="chicken" name="chicken">
                            <label for="chicken">Yes, I want chicken</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Book Meal</button>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Upcoming Meal Bookings</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Eggs</th>
                                <th>Chicken</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($upcomingResult->num_rows > 0) {
                                while ($row = $upcomingResult->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . date('d F Y', strtotime($row['date'])) . "</td>";
                                    echo "<td>" . $row['eggs'] . "</td>";
                                    echo "<td>" . ($row['chicken'] ? 'Yes' : 'No') . "</td>";
                                    echo "<td>
                                            <a href='edit-meal.php?id=" . $row['id'] . "' class='btn btn-secondary'>Edit</a>
                                            <a href='delete-meal.php?id=" . $row['id'] . "' class='btn btn-danger' onclick='return confirm(\"Are you sure you want to cancel this booking?\")'>Cancel</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4'>No upcoming meal bookings found.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="dashboard-card">
                <h3>Past Meal Bookings</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Eggs</th>
                                <th>Chicken</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($pastResult->num_rows > 0) {
                                while ($row = $pastResult->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . date('d F Y', strtotime($row['date'])) . "</td>";
                                    echo "<td>" . $row['eggs'] . "</td>";
                                    echo "<td>" . ($row['chicken'] ? 'Yes' : 'No') . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3'>No past meal bookings found.</td></tr>";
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
