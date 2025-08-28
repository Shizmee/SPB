-- Database alterations for new role system
-- Run this script to update existing database

-- Update existing users to have appropriate roles
-- Change any existing 'admin' users to 'manager'
UPDATE users SET role = 'manager' WHERE role = 'admin';

-- Add missing columns to users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login TIMESTAMP NULL AFTER created_at;
ALTER TABLE users ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive') DEFAULT 'active' AFTER role;

-- Add sample users for testing different roles
INSERT INTO users (username, email, password, role) VALUES 
('supervisor1', 'supervisor1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor'),
('supervisor2', 'supervisor2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor'),
('user1', 'user1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('user2', 'user2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('user3', 'user3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user')
ON DUPLICATE KEY UPDATE role = VALUES(role);

-- Add missing trip_details column to speedboat_readings table
ALTER TABLE speedboat_readings ADD COLUMN IF NOT EXISTS trip_details VARCHAR(200) AFTER captain;

-- Alter speedboat_readings table to change refueled from BOOLEAN to DECIMAL
-- This allows storing the actual amount of fuel refueled instead of just yes/no
ALTER TABLE speedboat_readings 
MODIFY COLUMN refueled DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Amount of fuel refueled in liters';

-- Update existing records to set refueled to 0.00 where it was FALSE
UPDATE speedboat_readings SET refueled = 0.00 WHERE refueled = 0 OR refueled IS NULL;

-- Update existing records to set refueled to 1.00 where it was TRUE (for backward compatibility)
UPDATE speedboat_readings SET refueled = 1.00 WHERE refueled = 1;

-- Alter dhoni_readings table to change refueled from BOOLEAN to DECIMAL
-- This allows storing the actual amount of fuel refueled instead of just yes/no
ALTER TABLE dhoni_readings 
MODIFY COLUMN refueled DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Amount of fuel refueled in liters';

-- Update existing records to set refueled to 0.00 where it was FALSE
UPDATE dhoni_readings SET refueled = 0.00 WHERE refueled = 0 OR refueled IS NULL;

-- Update existing records to set refueled to 1.00 where it was TRUE (for backward compatibility)
UPDATE dhoni_readings SET refueled = 1.00 WHERE refueled = 1;

-- Add Total Pax column to speedboat_readings table
ALTER TABLE speedboat_readings 
ADD COLUMN total_pax INT DEFAULT 0 AFTER boat_name;

-- Add Total Pax column to dhoni_readings table
ALTER TABLE dhoni_readings 
ADD COLUMN total_pax INT DEFAULT 0 AFTER boat_name;

-- Update buggy_readings table structure to match other readings tables
ALTER TABLE buggy_readings 
ADD COLUMN total_pax INT DEFAULT 0 AFTER vehicle_id;

ALTER TABLE buggy_readings 
ADD COLUMN trip_details TEXT AFTER total_pax;

ALTER TABLE buggy_readings 
ADD COLUMN fuel_level DECIMAL(5,2) DEFAULT 0.00 AFTER total_km;

ALTER TABLE buggy_readings 
ADD COLUMN refueled DECIMAL(5,2) DEFAULT 0.00 AFTER fuel_level;

-- Create call_logs table for Operator Module
CREATE TABLE IF NOT EXISTS call_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    call_date DATE NOT NULL,
    room_number VARCHAR(20) NOT NULL,
    call_received_time TIME NOT NULL,
    call_details TEXT,
    requested_time_operator TIME,
    copied_time_porter TIME,
    guest_received_time_porter TIME,
    guest_drop_off_time_porter TIME,
    guest_waited_time VARCHAR(20),
    remarks TEXT,
    operator_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (operator_id) REFERENCES users(id)
);

-- Add user_module_permissions table
CREATE TABLE IF NOT EXISTS user_module_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    module_name VARCHAR(100) NOT NULL,
    can_access BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_module (user_id, module_name)
);

-- Insert default modules
INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'call_log', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor', 'user');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'call_report', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor', 'user');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'buggy_readings', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor', 'user');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'speedboat_readings', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor', 'user');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'dhoni_readings', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor', 'user');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'buggy_reports', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'speedboat_reports', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'dhoni_reports', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'users', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'vehicles', TRUE FROM users u WHERE u.role IN ('manager', 'supervisor');

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'add_user', TRUE FROM users u WHERE u.role = 'manager';

INSERT IGNORE INTO user_module_permissions (user_id, module_name, can_access) 
SELECT u.id, 'user_rights', TRUE FROM users u WHERE u.role = 'manager';

-- Note: The password hash above is for 'password' - you should change these in production
-- To generate a new password hash, use: echo password_hash('your_password', PASSWORD_DEFAULT);

-- Demo credentials:
-- Manager: username='manager', password='manager123'
-- Supervisor: username='supervisor1', password='password'
-- User: username='user1', password='password'
