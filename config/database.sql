CREATE DATABASE IF NOT EXISTS car_parking_db;
USE car_parking_db;

-- 1. Parking Slots
CREATE TABLE parking_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    row_id VARCHAR(10) NOT NULL,
    slot_number VARCHAR(10) NOT NULL,
    slot_code VARCHAR(20) NOT NULL UNIQUE,
    is_available TINYINT(1) DEFAULT 1 COMMENT '1=Available, 0=Occupied',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Rental Categories
CREATE TABLE rental_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Expense Categories
CREATE TABLE expense_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Customers / Vehicle Entries
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_no VARCHAR(50) NOT NULL,
    vehicle_details VARCHAR(255),
    address TEXT,
    place VARCHAR(100),
    contact_no VARCHAR(20) NOT NULL,
    reference_details VARCHAR(255),
    aadhar_copy VARCHAR(255),
    rc_copy VARCHAR(255),
    agreement_copy VARCHAR(255),
    slot_id INT NOT NULL,
    rental_category_id INT NOT NULL,
    in_date DATE NOT NULL,
    in_time TIME NOT NULL,
    rent_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    narration TEXT,
    status ENUM('Active', 'CheckedOut') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (slot_id) REFERENCES parking_slots(id) ON DELETE RESTRICT,
    FOREIGN KEY (rental_category_id) REFERENCES rental_categories(id) ON DELETE RESTRICT
);

-- 5. Expenses
CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expense_date DATE NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    paid_type ENUM('UPI', 'Cash', 'Card', 'NEFT', 'Others') NOT NULL,
    narration TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE RESTRICT
);

-- Sample Seed Data
INSERT INTO rental_categories (name, amount) VALUES 
('Monthly', 2500.00), ('Weekly', 700.00), ('Daily', 150.00);

INSERT INTO expense_categories (category_name) VALUES 
('Electricity'), ('Security Salary'), ('Cleaning & Maintenance'), ('Water Bill');

INSERT INTO parking_slots (row_id, slot_number, slot_code, is_available) VALUES
('A', '101', 'A101', 0), ('A', '102', 'A102', 1), ('A', '103', 'A103', 1),
('B', '101', 'B101', 0), ('B', '102', 'B102', 1), ('C', '101', 'C101', 1);

INSERT INTO customers (vehicle_no, vehicle_details, address, place, contact_no, reference_details, slot_id, rental_category_id, in_date, in_time, rent_amount, discount_amount, paid_amount, narration, status)
VALUES 
('TN-67-AB-1234', 'White Hyundai Creta', '12 Main Rd', 'Sivakasi', '9876543210', 'Mr. Ravi', 1, 1, '2026-12-01', '09:30:00', 2500.00, 200.00, 2000.00, 'Advance paid', 'Active'),
('TN-67-CD-5678', 'Silver Swift', '45 Gandhi St', 'Sattur', '9123456780', 'Direct', 4, 3, '2026-12-22', '08:00:00', 150.00, 0.00, 150.00, 'Paid via UPI', 'Active');

INSERT INTO expenses (expense_date, category_id, amount, paid_type, narration) VALUES
('2026-12-10', 1, 1850.00, 'UPI', 'November EB Bill'),
('2026-12-15', 3, 600.00, 'Cash', 'Floor wash & supplies');