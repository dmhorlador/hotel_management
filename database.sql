-- ============================================================
-- Hotel Reservation System - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS hotel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('guest', 'admin') DEFAULT 'guest',
    is_active TINYINT(1) DEFAULT 1,
    email_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(255),
    reset_token VARCHAR(255),
    reset_token_expires DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Room categories
CREATE TABLE IF NOT EXISTS room_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL,
    max_occupancy INT NOT NULL DEFAULT 2,
    amenities JSON,
    image_url VARCHAR(500),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Rooms table
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(10) NOT NULL UNIQUE,
    room_type_id INT NOT NULL,
    floor INT DEFAULT 1,
    status ENUM('available', 'occupied', 'maintenance', 'cleaning') DEFAULT 'available',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE RESTRICT
);

-- Reservations table
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_code VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    adults INT DEFAULT 1,
    children INT DEFAULT 0,
    total_nights INT NOT NULL,
    price_per_night DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    special_requests TEXT,
    status ENUM('pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled') DEFAULT 'pending',
    cancellation_reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    paypal_order_id VARCHAR(255),
    paypal_transaction_id VARCHAR(255),
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'USD',
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT 'paypal',
    payer_email VARCHAR(255),
    payer_name VARCHAR(200),
    raw_response JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE RESTRICT
);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    is_approved TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================
-- Seed Data
-- ============================================================

-- Admin user (password: Admin@1234)
INSERT INTO users (first_name, last_name, email, password_hash, role, is_active, email_verified) VALUES
('Admin', 'User', 'admin@grandhotel.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 1);

-- Room types
INSERT INTO room_types (name, description, base_price, max_occupancy, amenities, image_url) VALUES
('Standard Room', 'Comfortable room with all essential amenities for a pleasant stay.', 89.00, 2,
 JSON_ARRAY("Free WiFi", "Air Conditioning", "Flat-screen TV", "Private Bathroom", "Daily Housekeeping"),
 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=800'),
('Deluxe Room', 'Spacious deluxe room with premium furnishings and city views.', 149.00, 2,
 JSON_ARRAY("Free WiFi", "Air Conditioning", "55\" Smart TV", "Mini Bar", "Work Desk", "Premium Toiletries", "City View"),
 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800'),
('Junior Suite', 'Elegant suite with separate living area and luxurious bathrooms.', 229.00, 3,
 JSON_ARRAY("Free WiFi", "Air Conditioning", "65\" Smart TV", "Mini Bar", "Living Area", "Jacuzzi", "Premium Toiletries", "Panoramic View", "Welcome Fruit Basket"),
 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800'),
('Presidential Suite', 'The ultimate luxury experience with a private terrace and butler service.', 499.00, 4,
 JSON_ARRAY("Free WiFi", "Air Conditioning", "Multiple 4K TVs", "Full Bar", "Separate Living & Dining", "Private Terrace", "Jacuzzi & Steam Room", "Butler Service", "Private Chef on Request", "Panoramic City View"),
 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=800');

-- Rooms
INSERT INTO rooms (room_number, room_type_id, floor, status) VALUES
('101', 1, 1, 'available'), ('102', 1, 1, 'available'), ('103', 1, 1, 'available'),
('201', 1, 2, 'available'), ('202', 1, 2, 'available'),
('203', 2, 2, 'available'), ('204', 2, 2, 'available'),
('301', 2, 3, 'available'), ('302', 2, 3, 'available'),
('303', 3, 3, 'available'), ('304', 3, 3, 'available'),
('401', 3, 4, 'available'), ('402', 3, 4, 'available'),
('501', 4, 5, 'available'), ('502', 4, 5, 'available');
