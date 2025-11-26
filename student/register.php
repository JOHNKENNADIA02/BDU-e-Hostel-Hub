<?php
session_start();
require_once '../config/database.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = $conn->real_escape_string($_POST['name']);
    $applicationNumber = $conn->real_escape_string($_POST['application_number']);
    $hostelName = $conn->real_escape_string($_POST['hostel_name']);
    $roomNumber = $conn->real_escape_string($_POST['room_number']);
    $mobile = $conn->real_escape_string($_POST['mobile']);
    $email = $conn->real_escape_string($_POST['email']);
    
    // Validate inputs
    if (empty($name) || empty($applicationNumber) || empty($hostelName) || empty($roomNumber) || empty($mobile) || empty($email)) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if application number already exists
        $sql = "SELECT id FROM students WHERE application_number = '$applicationNumber'";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            $error = "Application number already registered";
        } else {
            // Generate username and password
            $username = generateUsername($name, 'student');
            $rawPassword = generatePassword();
            $hashedPassword = password_hash($rawPassword, PASSWORD_DEFAULT);
            
            // Begin transaction
            $conn->begin_transaction();
            
            try {
                // Insert into users table
                $sql = "INSERT INTO users (username, password, name, email, mobile, user_type) 
                        VALUES ('$username', '$hashedPassword', '$name', '$email', '$mobile', 'student')";
                
                if ($conn->query($sql) !== TRUE) {
                    throw new Exception("Error creating user: " . $conn->error);
                }
                
                $userId = $conn->insert_id;
                
                // Insert into students table
                $sql = "INSERT INTO students (user_id, application_number, hostel_name, room_number) 
                        VALUES ($userId, '$applicationNumber', '$hostelName', '$roomNumber')";
                
                if ($conn->query($sql) !== TRUE) {
                    throw new Exception("Error creating student profile: " . $conn->error);
                }
                
                // Commit transaction
                $conn->commit();
                
                $success = "Registration successful! Your username is <strong>$username</strong> and password is <strong>$rawPassword</strong>. Please save these credentials.";
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $error = $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Student Registration</p>
        </header>
        
        <main>
            <div class="form-container">
                <h2 class="form-title">Student Registration</h2>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="application_number">Application Number</label>
                        <input type="text" id="application_number" name="application_number" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="hostel_name">Hostel Name</label>
                        <select id="hostel_name" name="hostel_name" class="form-select" required>
                            <option value="">Select Hostel</option>
                            <option value="Bhavani">Bhavani</option>
                            <option value="Cauvery">Cauvery</option>
                            <option value="Vaigai">Vaigai</option>
                            <option value="Porunai">Porunai</option>
                            <option value="Kurinji">Kurinji</option>
                            <option value="Mullai">Mullai</option>
                            <option value="Ponni">Ponni</option>
                            <option value="Sindhu">Sindhu</option>
                            <option value="Gangai">Gangai</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="room_number">Room Number</label>
                        <input type="text" id="room_number" name="room_number" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="mobile">Mobile Number</label>
                        <input type="tel" id="mobile" name="mobile" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Register</button>
                        <a href="../index.php" class="btn btn-secondary">Back to Home</a>
                    </div>
                </form>
                
                <div class="login-link">
                    <p>Already registered? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </main>
        
        <footer>
            <p>&copy; <?php echo date("Y"); ?> BDU e-HostelHub. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>
