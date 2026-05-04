-- ApexCare Hospital Management System
-- Import this file into phpMyAdmin / MySQL from XAMPP.

CREATE DATABASE IF NOT EXISTS hms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hms_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS bills;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT NULL UNIQUE,
    role ENUM('admin', 'doctor', 'staff') NOT NULL DEFAULT 'staff',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id VARCHAR(24) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    date_of_birth DATE NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    blood_group VARCHAR(5) DEFAULT NULL,
    medical_history TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id VARCHAR(24) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    qualification VARCHAR(120) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    consultation_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    available_days VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id VARCHAR(24) NOT NULL UNIQUE,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason TEXT DEFAULT NULL,
    status ENUM('scheduled', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_appointments_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_appointments_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id VARCHAR(24) NOT NULL UNIQUE,
    patient_id INT NOT NULL,
    appointment_id INT DEFAULT NULL,
    services TEXT NOT NULL,
    doctor_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    medicine_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    lab_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    other_charges DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'partial', 'paid') NOT NULL DEFAULT 'pending',
    payment_date DATETIME DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bills_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_bills_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    UNIQUE KEY uq_bill_appointment (appointment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_users_role_status ON users(role, status);
CREATE INDEX idx_patients_name ON patients(last_name, first_name);
CREATE INDEX idx_doctors_specialization ON doctors(specialization);
CREATE INDEX idx_appointments_schedule ON appointments(appointment_date, appointment_time);
CREATE INDEX idx_appointments_doctor_schedule ON appointments(doctor_id, appointment_date, appointment_time);
CREATE INDEX idx_bills_status_created ON bills(payment_status, created_at);

-- Password for all seeded users: admin123
INSERT INTO users (username, password, full_name, email, role, status) VALUES
('admin', '$2y$10$Oi2.9DENm7oWVc/LyIDo3Oa9AwXiGvXp4YQ3rDxwZBGjWJ9.yVE.6', 'System Administrator', 'admin@apexcare.local', 'admin', 'active'),
('doctor', '$2y$10$Oi2.9DENm7oWVc/LyIDo3Oa9AwXiGvXp4YQ3rDxwZBGjWJ9.yVE.6', 'Dr. Emma Carter', 'doctor@apexcare.local', 'doctor', 'active'),
('staff', '$2y$10$Oi2.9DENm7oWVc/LyIDo3Oa9AwXiGvXp4YQ3rDxwZBGjWJ9.yVE.6', 'Front Desk Staff', 'staff@apexcare.local', 'staff', 'active');

INSERT INTO doctors (doctor_id, first_name, last_name, specialization, qualification, phone, email, consultation_fee, available_days) VALUES
('DOC-1001', 'Emma', 'Carter', 'Cardiology', 'MBBS, MD Cardiology', '9876543210', 'emma.carter@apexcare.local', 900.00, 'Mon, Tue, Thu, Fri'),
('DOC-1002', 'Rahul', 'Mehta', 'Orthopedics', 'MBBS, MS Orthopedics', '9876543211', 'rahul.mehta@apexcare.local', 750.00, 'Mon, Wed, Fri, Sat'),
('DOC-1003', 'Aisha', 'Khan', 'Dermatology', 'MBBS, MD Dermatology', '9876543212', 'aisha.khan@apexcare.local', 650.00, 'Tue, Thu, Sat'),
('DOC-1004', 'Daniel', 'Joseph', 'Pediatrics', 'MBBS, DCH', '9876543213', 'daniel.joseph@apexcare.local', 700.00, 'Mon, Tue, Wed, Fri'),
('DOC-1005', 'Neha', 'Verma', 'General Medicine', 'MBBS, MD Medicine', '9876543214', 'neha.verma@apexcare.local', 550.00, 'Mon, Tue, Wed, Thu, Fri, Sat');

INSERT INTO patients (patient_id, first_name, last_name, gender, date_of_birth, phone, email, address, blood_group, medical_history) VALUES
('PAT-2001', 'Arjun', 'Sharma', 'male', '1988-04-18', '9123456780', 'arjun.sharma@email.com', '22 Green Park, New Delhi', 'O+', 'Hypertension'),
('PAT-2002', 'Maya', 'Nair', 'female', '1994-10-22', '9123456781', 'maya.nair@email.com', '14 Lake Road, Kochi', 'A+', 'No chronic illness'),
('PAT-2003', 'Rohan', 'Singh', 'male', '1979-01-09', '9123456782', 'rohan.singh@email.com', '8 Sunrise Colony, Jaipur', 'B+', 'Type 2 diabetes'),
('PAT-2004', 'Sara', 'Thomas', 'female', '2001-07-30', '9123456783', 'sara.thomas@email.com', '5 Hill View, Bengaluru', 'AB-', 'Dust allergy'),
('PAT-2005', 'Karan', 'Patel', 'male', '1985-12-11', '9123456784', 'karan.patel@email.com', '17 River Street, Ahmedabad', 'O-', 'Post-surgery follow-up');

INSERT INTO appointments (appointment_id, patient_id, doctor_id, appointment_date, appointment_time, reason, status) VALUES
('APT-3001', 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:00:00', 'Cardiac follow-up review', 'completed'),
('APT-3002', 2, 4, CURDATE(), '10:30:00', 'Pediatric wellness consultation', 'scheduled'),
('APT-3003', 3, 2, CURDATE(), '12:15:00', 'Joint pain evaluation', 'scheduled'),
('APT-3004', 4, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'Skin irritation diagnosis', 'scheduled'),
('APT-3005', 5, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '11:45:00', 'General check-up and reports review', 'scheduled');

INSERT INTO bills (bill_id, patient_id, appointment_id, services, doctor_fee, medicine_cost, lab_cost, other_charges, total_amount, payment_status, payment_date, notes) VALUES
('BILL-4001', 1, 1, 'Cardiology consultation, ECG review, medication advice', 900.00, 250.00, 300.00, 50.00, 1500.00, 'paid', DATE_SUB(NOW(), INTERVAL 1 DAY), 'Collected at front desk'),
('BILL-4002', 3, NULL, 'Orthopedic consultation, pain management prescription', 750.00, 180.00, 0.00, 0.00, 930.00, 'pending', NULL, 'Awaiting payment'),
('BILL-4003', 4, NULL, 'Dermatology consultation and topical medication', 650.00, 220.00, 0.00, 80.00, 950.00, 'partial', NULL, 'Part-payment received');
