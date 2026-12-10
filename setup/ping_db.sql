-- PING IT Service Desk Management System
-- Database Creation Script

CREATE DATABASE IF NOT EXISTS ping_db;
USE ping_db;

-- Users table handles employees, agents, and admins
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('employee', 'agent', 'admin') NOT NULL DEFAULT 'employee',
    department VARCHAR(100),
    phone VARCHAR(20),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services Table
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Request Types Table
CREATE TABLE IF NOT EXISTS request_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    UNIQUE KEY (service_id, name),
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Agent Services Mapping
CREATE TABLE IF NOT EXISTS agent_services (
    agent_id INT NOT NULL,
    service_id INT NOT NULL,
    PRIMARY KEY (agent_id, service_id),
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Requests Table
CREATE TABLE IF NOT EXISTS requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_number VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    request_type_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    requested_priority ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL,
    current_priority ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL,
    status ENUM('New', 'Assigned', 'In Progress', 'Waiting for Employee', 'Resolved', 'Closed', 'Reopened') NOT NULL DEFAULT 'New',
    assigned_agent_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    closed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (request_type_id) REFERENCES request_types(id),
    FOREIGN KEY (assigned_agent_id) REFERENCES users(id)
);

-- Request Comments (Visible to Employee and Agent)
CREATE TABLE IF NOT EXISTS request_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    user_id INT NOT NULL, -- Either agent or employee
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Request Work Notes (Visible only to Agents and Admin)
CREATE TABLE IF NOT EXISTS request_work_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    agent_id INT NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES users(id)
);

-- Request History (Audit log)
CREATE TABLE IF NOT EXISTS request_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    old_value TEXT,
    new_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert Default Admin
-- Password is 'admin123'
INSERT INTO users (name, email, password, role, status) VALUES 
('System Admin', 'admin@ping.local', '$2y$10$SluALtm9oCk3flPw8X571ukrDqi8j9NeC51/EtwTq8A0Z0McrF3RS', 'admin', 'active')
ON DUPLICATE KEY UPDATE id=id;

-- Insert Default Services
INSERT IGNORE INTO services (name) VALUES 
('Access & Security'),
('Computer & Device Support'),
('Network & Internet'),
('Email & Communication'),
('Software & Applications'),
('Files, Storage & Printing');

-- Insert Default Request Types
-- Service 1: Access & Security
INSERT IGNORE INTO request_types (service_id, name) VALUES 
(1, 'Password Reset'), (1, 'Account Unlock'), (1, 'Account Access'), (1, 'Permission Request'), (1, 'MFA / Authentication'), (1, 'Security Access');

-- Service 2: Computer & Device Support
INSERT IGNORE INTO request_types (service_id, name) VALUES 
(2, 'Desktop'), (2, 'Laptop'), (2, 'Hardware Issue'), (2, 'Monitor / Display'), (2, 'Keyboard / Mouse'), (2, 'Operating System'), (2, 'Peripheral Device');

-- Service 3: Network & Internet
INSERT IGNORE INTO request_types (service_id, name) VALUES 
(3, 'Wi-Fi'), (3, 'LAN Connection'), (3, 'Internet Connection'), (3, 'VPN'), (3, 'DNS'), (3, 'Network Access'), (3, 'Slow Connection'), (3, 'Network Outage');

-- Service 4: Email & Communication
INSERT IGNORE INTO request_types (service_id, name) VALUES 
(4, 'Email'), (4, 'Outlook'), (4, 'Shared Mailbox'), (4, 'Calendar'), (4, 'Microsoft Teams'), (4, 'Email Access'), (4, 'Communication Issue');

-- Service 5: Software & Applications
INSERT IGNORE INTO request_types (service_id, name) VALUES 
(5, 'Software Installation'), (5, 'Application Error'), (5, 'Application Login'), (5, 'Application Configuration'), (5, 'Software Update'), (5, 'Business Application'), (5, 'License Issue');

-- Service 6: Files, Storage & Printing
INSERT IGNORE INTO request_types (service_id, name) VALUES 
(6, 'Shared Folder'), (6, 'File/Folder Access'), (6, 'File Recovery'), (6, 'Storage'), (6, 'Printer'), (6, 'Scanner'), (6, 'Printing');
