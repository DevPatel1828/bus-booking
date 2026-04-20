-- MIT SmartRide Database Schema


-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'faculty', 'driver', 'admin') DEFAULT 'student',
    eco_points INT DEFAULT 0,
    is_verified BOOLEAN DEFAULT FALSE,
    otp_code VARCHAR(6) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 1a. Student Details (Extension)
CREATE TABLE IF NOT EXISTS student_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    roll_no VARCHAR(50) UNIQUE NOT NULL,
    department VARCHAR(50),
    course VARCHAR(100),
    batch_year INT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 1b. Faculty Details (Extension)
CREATE TABLE IF NOT EXISTS faculty_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    staff_id VARCHAR(50) UNIQUE NOT NULL,
    department VARCHAR(50),
    designation VARCHAR(100),
    office_room VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 2. Vehicles Table
    CREATE TABLE IF NOT EXISTS vehicles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vehicle_number VARCHAR(20) UNIQUE NOT NULL,
        brand VARCHAR(50),
        model_year INT,
        color VARCHAR(30),
        license_plate VARCHAR(20),
        fuel_type ENUM('electric', 'petrol', 'diesel', 'cng') DEFAULT 'electric',
        type ENUM('buggy_5s', 'buggy_7s', 'car_dzire', 'car_xylo', 'rickshaw_3s', 'e_scooter_2s') NOT NULL,
        capacity INT NOT NULL,
        driver_id INT DEFAULT NULL,
        status ENUM('available', 'booked', 'maintenance') DEFAULT 'available',
        last_lat DECIMAL(10, 8),
        last_lng DECIMAL(11, 8),
        FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL
    );

-- 3. Bookings Table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    vehicle_id INT NULL,
    driver_id INT NULL,
    pickup_loc VARCHAR(100) NOT NULL,
    drop_loc VARCHAR(100) NOT NULL,
    passengers INT DEFAULT 1,
    status ENUM('pending', 'assigned', 'on_way', 'completed', 'cancelled') DEFAULT 'pending',
    is_poolable BOOLEAN DEFAULT FALSE,
    pool_id INT NULL,
    route_distance FLOAT NULL,
    booking_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completion_time TIMESTAMP NULL,
    feedback TEXT,
    rating INT,
    admin_reply TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (driver_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS sos_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    booking_id INT NULL,
    latitude FLOAT NULL,
    longitude FLOAT NULL,
    status ENUM('active', 'resolved') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
);

CREATE TABLE IF NOT EXISTS lost_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT,
    item_desc TEXT,
    status ENUM('lost', 'investigating', 'found', 'returned') DEFAULT 'lost',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
);

-- Seed Data
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE users;
TRUNCATE TABLE vehicles;
TRUNCATE TABLE bookings;
TRUNCATE TABLE sos_alerts;
TRUNCATE TABLE lost_items;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (name, email, phone, password, role, is_verified) VALUES 
('Admin User', 'admin@mit.edu', '9998887776', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('Rajesh Kumar', 'driver@mit.edu', '9888777666', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'driver', 1),
('Suresh Singh', 'suresh@mit.edu', '9888777667', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'driver', 1),
('Vikas Gupta', 'vikas@mit.edu', '9888777668', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'driver', 1),
('Amit Patel', 'amit@mit.edu', '9888777669', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'driver', 1),
('Manoj Tiwari', 'manoj@mit.edu', '9888777670', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'driver', 1),
('Prof. Sharma', 'faculty@mit.edu', '9777111222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'faculty', 1),
('Student Demo', 'student@mit.edu', '9777666555', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1);

INSERT INTO student_details (user_id, roll_no, department, course, batch_year) VALUES 
((SELECT id FROM users WHERE email='student@mit.edu'), 'MIT-2024-001', 'Mechanical Eng', 'B.Tech', 2024);

INSERT INTO faculty_details (user_id, staff_id, department, designation, office_room) VALUES 
((SELECT id FROM users WHERE email='faculty@mit.edu'), 'FAC-001', 'Computer Science', 'Senior Professor', 'CS-101');

INSERT INTO vehicles (vehicle_number, brand, model_year, color, license_plate, fuel_type, type, capacity, driver_id, status) VALUES 
('MIT-BG-01', 'Maini', 2023, 'White', 'MC-01-A1', 'electric', 'buggy_5s', 5, (SELECT id FROM users WHERE email='driver@mit.edu' LIMIT 1), 'available'),
('MIT-BG-02', 'Maini', 2024, 'Silver', 'MC-02-B2', 'electric', 'buggy_7s', 7, (SELECT id FROM users WHERE email='suresh@mit.edu' LIMIT 1), 'available'),
('MIT-BG-03', 'Maini', 2022, 'Blue', 'MC-03-C3', 'electric', 'buggy_5s', 5, (SELECT id FROM users WHERE email='vikas@mit.edu' LIMIT 1), 'available'),
('MIT-CR-01', 'Suzuki', 2021, 'White', 'MH12-AQ-1234', 'petrol', 'car_dzire', 4, (SELECT id FROM users WHERE email='amit@mit.edu' LIMIT 1), 'maintenance'),
('MIT-CR-02', 'Mahindra', 2023, 'Black', 'MH12-XY-9000', 'diesel', 'car_xylo', 7, (SELECT id FROM users WHERE email='manoj@mit.edu' LIMIT 1), 'available'),
('MIT-RK-01', 'Bajaj', 2024, 'Yellow', 'MH12-RK-001', 'cng', 'rickshaw_3s', 3, NULL, 'available'),
('MIT-ES-01', 'Ola', 2024, 'Green', 'MH12-ES-101', 'electric', 'e_scooter_2s', 2, NULL, 'available');

INSERT INTO bookings (user_id, vehicle_id, driver_id, pickup_loc, drop_loc, passengers, status, booking_time, completion_time, rating) VALUES
((SELECT id FROM users WHERE email='student@mit.edu' LIMIT 1), (SELECT id FROM vehicles WHERE vehicle_number='MIT-BG-01' LIMIT 1), (SELECT id FROM users WHERE email='driver@mit.edu' LIMIT 1), 'Main Gate', 'Library', 2, 'completed', '2026-04-16 09:00:00', '2026-04-16 09:12:00', 5),
((SELECT id FROM users WHERE email='student@mit.edu' LIMIT 1), (SELECT id FROM vehicles WHERE vehicle_number='MIT-BG-02' LIMIT 1), (SELECT id FROM users WHERE email='suresh@mit.edu' LIMIT 1), 'Hostel Block A', 'Academic Block', 3, 'completed', '2026-04-16 10:30:00', '2026-04-16 10:45:00', 4),
((SELECT id FROM users WHERE email='student@mit.edu' LIMIT 1), (SELECT id FROM vehicles WHERE vehicle_number='MIT-CR-02' LIMIT 1), (SELECT id FROM users WHERE email='manoj@mit.edu' LIMIT 1), 'Sports Complex', 'Main Gate', 1, 'completed', '2026-04-16 11:00:00', '2026-04-16 11:10:00', 5),
((SELECT id FROM users WHERE email='student@mit.edu' LIMIT 1), (SELECT id FROM vehicles WHERE vehicle_number='MIT-BG-03' LIMIT 1), (SELECT id FROM users WHERE email='vikas@mit.edu' LIMIT 1), 'Library', 'Hostel Block C', 4, 'completed', '2026-04-16 13:10:00', '2026-04-16 13:22:00', 5),
((SELECT id FROM users WHERE email='student@mit.edu' LIMIT 1), (SELECT id FROM vehicles WHERE vehicle_number='MIT-BG-01' LIMIT 1), (SELECT id FROM users WHERE email='driver@mit.edu' LIMIT 1), 'Academic Block', 'Main Gate', 1, 'completed', '2026-04-16 14:00:00', '2026-04-16 14:08:00', 4);


