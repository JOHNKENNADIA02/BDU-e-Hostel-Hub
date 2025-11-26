<?php
// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "bdu_hostel_hub";

// Create database connection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $database";
if ($conn->query($sql) !== TRUE) {
    die("Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db($database);

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    user_type ENUM('student', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating users table: " . $conn->error);
}

// Create students table
$sql = "CREATE TABLE IF NOT EXISTS students (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    application_number VARCHAR(50) NOT NULL UNIQUE,
    hostel_name ENUM('Bhavani', 'Cauvery', 'Vaigai', 'Porunai', 'Kurinji', 'Mullai', 'Ponni', 'Sindhu', 'Gangai') NOT NULL,
    room_number VARCHAR(10) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating students table: " . $conn->error);
}

// Create admins table
$sql = "CREATE TABLE IF NOT EXISTS admins (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    hostel_name ENUM('Bhavani', 'Cauvery', 'Vaigai', 'Porunai', 'Kurinji', 'Mullai', 'Ponni', 'Sindhu', 'Gangai') NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating admins table: " . $conn->error);
}

// Create attendance table
$sql = "CREATE TABLE IF NOT EXISTS attendance (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent') NOT NULL DEFAULT 'present',
    marked_by INT(11) NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES admins(id) ON DELETE CASCADE,
    UNIQUE KEY (student_id, date)
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating attendance table: " . $conn->error);
}

// Create meal_bookings table
$sql = "CREATE TABLE IF NOT EXISTS meal_bookings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    date DATE NOT NULL,
    eggs INT(2) NOT NULL DEFAULT 0,
    chicken BOOLEAN NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY (student_id, date)
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating meal_bookings table: " . $conn->error);
}

// Create leave_applications table
$sql = "CREATE TABLE IF NOT EXISTS leave_applications (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reduction_form_generated BOOLEAN NOT NULL DEFAULT 0,
    admin_id INT(11) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating leave_applications table: " . $conn->error);
}

// Create reduction_forms table
$sql = "CREATE TABLE IF NOT EXISTS reduction_forms (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    leave_application_id INT(11) NOT NULL,
    reduction_days INT(11) NOT NULL,
    status ENUM('pending', 'processed') NOT NULL DEFAULT 'pending',
    processed_by INT(11) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (leave_application_id) REFERENCES leave_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES admins(id) ON DELETE SET NULL
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating reduction_forms table: " . $conn->error);
}

// Function to generate a random password
function generatePassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

// Function to generate a username
function generateUsername($name, $userType) {
    global $conn;
    
    // Remove spaces and convert to lowercase
    $baseName = strtolower(str_replace(' ', '', $name));
    
    // Add prefix based on user type
    $prefix = ($userType == 'student') ? 'std_' : 'adm_';
    
    // Generate a base username
    $baseUsername = $prefix . $baseName;
    
    // Check if username exists
    $sql = "SELECT username FROM users WHERE username LIKE '$baseUsername%'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        // If username exists, add a number to make it unique
        return $baseUsername . ($result->num_rows + 1);
    } else {
        return $baseUsername;
    }
}
