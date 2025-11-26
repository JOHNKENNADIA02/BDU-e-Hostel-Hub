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

$sql = "SELECT s.*, u.name, u.email, u.mobile, u.username 
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = $studentId";
$result = $conn->query($sql);
$student = $result->fetch_assoc();

$error = '';
$success = '';

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $mobile = $conn->real_escape_string($_POST['mobile']);
    $roomNumber = $conn->real_escape_string($_POST['room_number']);
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($name) || empty($email) || empty($mobile) || empty($roomNumber)) {
        $error = "Name, email, mobile, and room number are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Update user information
            $sql = "UPDATE users SET name = '$name', email = '$email', mobile = '$mobile' WHERE id = $userId";
            if ($conn->query($sql) !== TRUE) {
                throw new Exception("Error updating user information: " . $conn->error);
            }
            
            // Update student information
            $sql = "UPDATE students SET room_number = '$roomNumber' WHERE id = $studentId";
            if ($conn->query($sql) !== TRUE) {
                throw new Exception("Error updating student information: " . $conn->error);
            }
            
            // Update password if provided
            if (!empty($currentPassword) && !empty($newPassword)) {
                if ($newPassword !== $confirmPassword) {
                    throw new Exception("New password and confirm password do not match");
                }
                
                // Verify current password
                $sql = "SELECT password FROM users WHERE id = $userId";
                $result = $conn->query($sql);
                $user = $result->fetch_assoc();
                
                if (!password_verify($currentPassword, $user['password'])) {
                    throw new Exception("Current password is incorrect");
                }
                
                // Update password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET password = '$hashedPassword' WHERE id = $userId";
                
                if ($conn->query($sql) !== TRUE) {
                    throw new Exception("Error updating password: " . $conn->error);
                }
            }
            
            // Commit transaction
            $conn->commit();
            
            $success = "Profile updated successfully";
            
            // Update session variables
            $_SESSION['name'] = $name;
            
            // Refresh student data
            $sql = "SELECT s.*, u.name, u.email, u.mobile, u.username 
                    FROM students s 
                    JOIN users u ON s.user_id = u.id 
                    WHERE s.id = $studentId";
            $result = $conn->query($sql);
            $student = $result->fetch_assoc();
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Student Profile</p>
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
            <h2>Profile Information</h2>
            
            <div class="form-container">
                <h3 class="form-title">Update Profile</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" class="form-control" value="<?php echo $student['username']; ?>" readonly>
                        <small class="form-text">Username cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="application_number">Application Number</label>
                        <input type="text" id="application_number" class="form-control" value="<?php echo $student['application_number']; ?>" readonly>
                        <small class="form-text">Application number cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="hostel_name">Hostel Name</label>
                        <input type="text" id="hostel_name" class="form-control" value="<?php echo $student['hostel_name']; ?>" readonly>
                        <small class="form-text">Hostel name cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?php echo $student['name']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo $student['email']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="mobile">Mobile Number</label>
                        <input type="tel" id="mobile" name="mobile" class="form-control" value="<?php echo $student['mobile']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="room_number">Room Number</label>
                        <input type="text" id="room_number" name="room_number" class="form-control" value="<?php echo $student['room_number']; ?>" required>
                    </div>
                    
                    <h4 class="form-subtitle">Change Password</h4>
                    <p class="form-text">Leave blank if you don't want to change your password</p>
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Update Profile</button>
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
