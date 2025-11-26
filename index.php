<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BDU e-HostelHub - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>A comprehensive hostel management system</p>
        </header>
        
        <main class="home-main">
            <div class="welcome-section">
                <h2>Welcome to BDU e-HostelHub</h2>
                <p>Simplifying and automating hostel operations for administrators and students.</p>
            </div>
            
            <div class="login-options">
                <div class="login-card">
                    <h3>Student Portal</h3>
                    <p>Access attendance, meal booking, and leave applications</p>
                    <a href="student/login.php" class="btn">Student Login</a>
                    <a href="student/register.php" class="btn btn-secondary">Register as Student</a>
                </div>
                
                <div class="login-card">
                    <h3>Admin Portal</h3>
                    <p>Manage attendance, meal bookings, and leave applications</p>
                    <a href="admin/login.php" class="btn">Admin Login</a>
                    <a href="admin/register.php" class="btn btn-secondary">Register as Admin</a>
                </div>
            </div>
            
            <div class="features">
                <h2>Key Features</h2>
                <div class="feature-grid">
                    <div class="feature-item">
                        <h3>Attendance Management</h3>
                        <p>Track and manage student attendance efficiently</p>
                    </div>
                    <div class="feature-item">
                        <h3>Meal Booking</h3>
                        <p>Book eggs and chicken for meals as per preference</p>
                    </div>
                    <div class="feature-item">
                        <h3>Leave Processing</h3>
                        <p>Apply for leave and track approval status</p>
                    </div>
                    <div class="feature-item">
                        <h3>Reduction Form</h3>
                        <p>Automatic generation for leaves exceeding 5 days</p>
                    </div>
                </div>
            </div>
        </main>
        
        <footer>
            <p>&copy; <?php echo date("Y"); ?> BDU e-HostelHub. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>
