-- BDU e-HostelHub Database Setup
-- This SQL file creates the database and all required tables for the BDU e-HostelHub system

-- Create database
CREATE DATABASE IF NOT EXISTS bdu_hostel_hub;
USE bdu_hostel_hub;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    user_type ENUM('student', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create students table
CREATE TABLE IF NOT EXISTS students (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    application_number VARCHAR(50) NOT NULL UNIQUE,
    hostel_name ENUM('Bhavani', 'Cauvery', 'Vaigai', 'Porunai', 'Kurinji', 'Mullai', 'Ponni', 'Sindhu', 'Gangai') NOT NULL,
    room_number VARCHAR(10) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    hostel_name ENUM('Bhavani', 'Cauvery', 'Vaigai', 'Porunai', 'Kurinji', 'Mullai', 'Ponni', 'Sindhu', 'Gangai') NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create attendance table
CREATE TABLE IF NOT EXISTS attendance (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent') NOT NULL DEFAULT 'present',
    marked_by INT(11) NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES admins(id) ON DELETE CASCADE,
    UNIQUE KEY (student_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create meal_bookings table
CREATE TABLE IF NOT EXISTS meal_bookings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) NOT NULL,
    date DATE NOT NULL,
    eggs INT(2) NOT NULL DEFAULT 0,
    chicken BOOLEAN NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY (student_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create leave_applications table
CREATE TABLE IF NOT EXISTS leave_applications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create reduction_forms table
CREATE TABLE IF NOT EXISTS reduction_forms (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    leave_application_id INT(11) NOT NULL,
    reduction_days INT(11) NOT NULL,
    status ENUM('pending', 'processed') NOT NULL DEFAULT 'pending',
    processed_by INT(11) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (leave_application_id) REFERENCES leave_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create triggers

-- Trigger to automatically generate reduction form for leaves > 5 days
DELIMITER //
CREATE TRIGGER after_leave_approval
AFTER UPDATE ON leave_applications
FOR EACH ROW
BEGIN
    DECLARE days_count INT;
    
    IF NEW.status = 'approved' AND OLD.status = 'pending' THEN
        -- Calculate number of days
        SET days_count = DATEDIFF(NEW.end_date, NEW.start_date) + 1;
        
        -- If leave is more than 5 days and reduction form not generated
        IF days_count > 5 AND NEW.reduction_form_generated = 0 THEN
            -- Update leave application
            UPDATE leave_applications SET reduction_form_generated = 1 WHERE id = NEW.id;
            
            -- Create reduction form
            INSERT INTO reduction_forms (leave_application_id, reduction_days) 
            VALUES (NEW.id, days_count);
        END IF;
    END IF;
END //
DELIMITER ;

-- Add indexes for better performance
CREATE INDEX idx_students_hostel ON students(hostel_name);
CREATE INDEX idx_attendance_date ON attendance(date);
CREATE INDEX idx_meal_bookings_date ON meal_bookings(date);
CREATE INDEX idx_leave_applications_status ON leave_applications(status);
CREATE INDEX idx_reduction_forms_status ON reduction_forms(status);