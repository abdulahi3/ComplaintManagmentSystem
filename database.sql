CREATE DATABASE IF NOT EXISTS complaint_management_system_copy
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE complaint_management_system_copy;

CREATE TABLE Users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    sex ENUM('Male', 'Female', 'Other') NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    user_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    user_status ENUM('active', 'not active') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    password_reset_hash CHAR(64) NULL,
    password_reset_expires DATETIME NULL,
    remember_token_hash CHAR(64) NULL,
    remember_expires DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE Categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE Complaints (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    status ENUM('pending', 'in progress', 'resolved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_complaint_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_complaint_category FOREIGN KEY (category_id) REFERENCES Categories(category_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Responses (
    response_id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    admin_id INT NOT NULL,
    response_message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_response_complaint FOREIGN KEY (complaint_id) REFERENCES Complaints(complaint_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_response_admin FOREIGN KEY (admin_id) REFERENCES Users(user_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO Categories (category_name, description) VALUES
('Roads', 'Problems related to roads and transportation'),
('Water Supply', 'Water shortages and water supply problems'),
('Electricity', 'Electricity outages and related problems'),
('Public Services', 'Problems related to public services'),
('Environment', 'Environmental and waste management complaints'),
('Education', 'Problems related to schools and education'),
('Healthcare', 'Problems related to hospitals and healthcare'),
('Other', 'Other types of complaints');
