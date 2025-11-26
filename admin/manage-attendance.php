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
$userId = $_SESSION['user_id'];

$sql = "SELECT * FROM admins WHERE id = $adminId";
$result = $conn->query($sql);
$admin = $result->fetch_assoc();

$error = '';
$success = '';

// Get date for attendance
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Handle attendance form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $attendanceDate = $conn->real_escape_string($_POST['attendance_date']);
    $studentIds = $_POST['student_id'];
    $statuses = $_POST['status'];
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Delete existing attendance records for this date
        $sql = "DELETE FROM attendance WHERE date = '$attendanceDate' AND marked_by = $adminId";
        $conn->query($sql);
        
        // Insert new attendance records
        $insertCount = 0;
        foreach ($studentIds as $index => $studentId) {
            $status = $statuses[$index];
            
            $sql = "INSERT INTO attendance (student_id, date, status, marked_by) 
                    VALUES ($studentId, '$attendanceDate', '$status', $adminId)";
            
            if ($conn->query($sql) === TRUE) {
                $insertCount++;
            }
        }
        
        // Commit transaction
        $conn->commit();
        
        $success = "Attendance marked successfully for $insertCount students.";
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Get students from the same hostel
$sql = "SELECT s.id, s.application_number, s.room_number, u.name 
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.hostel_name = '" . $admin['hostel_name'] . "'
        ORDER BY s.room_number, u.name";
$studentsResult = $conn->query($sql);

// Get existing attendance for the selected date
$attendanceMap = array();
$sql = "SELECT student_id, status FROM attendance WHERE date = '$date' AND marked_by = $adminId";
$attendanceResult = $conn->query($sql);

if ($attendanceResult->num_rows > 0) {
    while ($row = $attendanceResult->fetch_assoc()) {
        $attendanceMap[$row['student_id']] = $row['status'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attendance - BDU e-HostelHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>BDU e-HostelHub</h1>
            <p>Manage Attendance</p>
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
            <h2>Manage Attendance for <?php echo $admin['hostel_name']; ?> Hostel</h2>
            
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
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="attendance_date" value="<?php echo $date; ?>">
                
                <div class="dashboard-card">
                    <h3>Attendance for <?php echo date('d F Y', strtotime($date)); ?></h3>
                    
                    <div class="attendance-actions">
                        <button type="button" class="btn btn-secondary" id="markAllPresent">Mark All Present</button>
                        <button type="button" class="btn btn-secondary" id="markAllAbsent">Mark All Absent</button>
                    </div>
                    
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Room No.</th>
                                    <th>Application No.</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($studentsResult->num_rows > 0) {
                                    while ($student = $studentsResult->fetch_assoc()) {
                                        $status = isset($attendanceMap[$student['id']]) ? $attendanceMap[$student['id']] : 'present';
                                        
                                        echo "<tr>";
                                        echo "<td>" . $student['room_number'] . "</td>";
                                        echo "<td>" . $student['application_number'] . "</td>";
                                        echo "<td>" . $student['name'] . "</td>";
                                        echo "<td>
                                                <input type='hidden' name='student_id[]' value='" . $student['id'] . "'>
                                                <select name='status[]' class='form-select status-select'>
                                                    <option value='present' " . ($status == 'present' ? 'selected' : '') . ">Present</option>
                                                    <option value='absent' " . ($status == 'absent' ? 'selected' : '') . ">Absent</option>
                                                </select>
                                              </td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4'>No students found in this hostel.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Save Attendance</button>
                    </div>
                </div>
            </form>
        </main>
        
        <footer>
            <p>&copy; <?php echo date("Y"); ?> BDU e-HostelHub. All rights reserved.</p>
        </footer>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const markAllPresentBtn = document.getElementById('markAllPresent');
            const markAllAbsentBtn = document.getElementById('markAllAbsent');
            const statusSelects = document.querySelectorAll('.status-select');
            
            markAllPresentBtn.addEventListener('click', function() {
                statusSelects.forEach(select => {
                    select.value = 'present';
                });
            });
            
            markAllAbsentBtn.addEventListener('click', function() {
                statusSelects.forEach(select => {
                    select.value = 'absent';
                });
            });
        });
    </script>
</body>
</html>
