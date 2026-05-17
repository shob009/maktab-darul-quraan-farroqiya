-- Maktab Darul Farooqiya Database Schema
-- Bad Wali Masjid, Ramganj, Jaipur

CREATE DATABASE IF NOT EXISTS maktab_db;
USE maktab_db;

-- Users Table (Admin and Ustad)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'ustad') NOT NULL,
    mobile VARCHAR(15),
    class_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active'
);

-- Classes Table
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    monthly_fee DECIMAL(10,2) NOT NULL,
    attendance_type ENUM('single', 'double') NOT NULL DEFAULT 'single',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active'
);

-- Students Table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    father_name VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    address TEXT,
    class_id INT NOT NULL,
    monthly_fee DECIMAL(10,2) NOT NULL,
    admission_date DATE NOT NULL,
    status ENUM('active', 'left') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);

-- Attendance Table
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    date DATE NOT NULL,
    morning_status ENUM('present', 'absent', 'leave') NULL,
    evening_status ENUM('present', 'absent', 'leave') NULL,
    marked_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(id),
    UNIQUE KEY unique_attendance (student_id, date)
);

-- Fees Table
CREATE TABLE fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    month VARCHAR(20) NOT NULL,
    year INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    pending_amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NULL,
    payment_method VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_fee (student_id, month, year)
);

-- Settings Table
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert Default Admin User
-- Password: admin123 (hashed with MD5 for simplicity, change to bcrypt in production)
INSERT INTO users (username, password, full_name, role, mobile, class_id) VALUES
('admin', MD5('admin123'), 'Admin', 'admin', '0000000000', NULL);

-- Insert Default Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('madrasa_name', 'Maktab Darul Farooqiya'),
('madrasa_address', 'Bad Wali Masjid, Ramganj, Jaipur'),
('hifz_fee', '500'),
('nazra_fee', '250'),
('whatsapp_template', 'Assalamu Alaikum,\nMaktab Darul Farooqiya\nBad Wali Masjid, Ramganj, Jaipur\n\nStudent: {student_name}\nClass: {class_name}\nMonth: {month}\nFee: ₹{fee}\nPaid: ₹{paid}\nPending: ₹{pending}\n\nJazakAllah Khair');

-- Insert Sample Classes
INSERT INTO classes (class_name, monthly_fee, attendance_type, description) VALUES
('Hifz - Class 1', 500, 'double', 'Hifz Class - Morning and Evening'),
('Hifz - Class 2', 500, 'double', 'Hifz Class - Morning and Evening'),
('Nazra - Class 1', 250, 'single', 'Nazra Class - Single Attendance'),
('Nazra - Class 2', 250, 'single', 'Nazra Class - Single Attendance');
