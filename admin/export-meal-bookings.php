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

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="meal_bookings_' . $date . '.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Add CSV header
fputcsv($output, array('Room Number', 'Application Number', 'Name', 'Eggs', 'Chicken'));

// Add data rows
if ($bookingsResult->num_rows > 0) {
    while ($booking = $bookingsResult->fetch_assoc()) {
        fputcsv($output, array(
            $booking['room_number'],
            $booking['application_number'],
            $booking['name'],
            $booking['eggs'],
            $booking['chicken'] ? 'Yes' : 'No'
        ));
    }
}

// Close output stream
fclose($output);
exit();
?>
