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

// Delete the booking
$sql = "DELETE FROM meal_bookings WHERE id = $bookingId";

if ($conn->query($sql) === TRUE) {
    // Set success message in session
    $_SESSION['success_message'] = "Meal booking cancelled successfully";
} else {
    // Set error message in session
    $_SESSION['error_message'] = "Error cancelling meal booking: " . $conn->error;
}

// Redirect back to meal booking page
header("Location: meal-booking.php");
exit();
?>
