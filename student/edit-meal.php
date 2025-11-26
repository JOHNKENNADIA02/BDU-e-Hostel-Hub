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

// Check if meal booking ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: meal-booking.php");
    exit();
}

$bookingId = intval($_GET['id']);

// Check if the booking belongs to the student
$sql = "SELECT * FROM meal_bookings WHERE id = $bookingId AND student_id = $studentId";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: meal-booking.php");
    exit();
}

$booking = $result->fetch_assoc();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $eggs = intval($_POST['eggs']);
    $chicken = isset($_POST['chicken']) ? 1 : 0;
    
    // Validate inputs
    if ($eggs < 0 || $eggs > 5) {
        $error = "Number of eggs must be between 0 and 5";
    } else {
        // Update booking
        $sql = "UPDATE meal_bookings SET eggs = $eggs, chicken = $chicken WHERE id = $bookingId";
        
        if ($conn->query($sql) === TRUE) {
            $success = "Meal booking updated successfully";
            // Refresh booking data
            $sql = "SELECT * FROM meal_bookings WHERE id = $bookingId";
            $result = $conn->query($sql);
            $booking = $result->fetch_assoc();
        } else {
            $error = "Error updating meal booking: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Meal Booking - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Edit Meal Booking</p>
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
            <h2>Edit Meal Booking</h2>
            
            <div class="form-container">
                <h3 class="form-title">Edit Meal for <?php echo date('d F Y', strtotime($booking['date'])); ?></h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?id=" . $bookingId; ?>" method="post">
                    <div class="form-group">
                        <label for="eggs">Number of Eggs (0-5)</label>
                        <input type="number" id="eggs" name="eggs" class="form-control" min="0" max="5" value="<?php echo $booking['eggs']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="chicken">Chicken</label>
                        <div class="checkbox-container">
                            <input type="checkbox" id="chicken" name="chicken" <?php echo $booking['chicken'] ? 'checked' : ''; ?>>
                            <label for="chicken">Yes, I want chicken</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Update Booking</button>
                        <a href="meal-booking.php" class="btn btn-secondary">Back to Meal Bookings</a>
                    </div>
                </form>
            </div>
        </main>
        
        <footer>
            <p>&copy; <?php echo date("Y"); ?> BDU e-HostelHub. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>
