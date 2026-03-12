-- =====================================================
-- RoyalTouch Beauty Salon Database Schema
-- =====================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS royaltouch_salon;
USE royaltouch_salon;

-- =====================================================
-- TABLE 1: Users (Clients & Admins)
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    user_type ENUM('client', 'admin') DEFAULT 'client',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_user_type (user_type)
);

-- =====================================================
-- TABLE 2: Services
-- =====================================================
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    duration INT NOT NULL COMMENT 'Duration in minutes',
    category VARCHAR(50),
    icon VARCHAR(50),
    image VARCHAR(255),
    available BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_available (available)
);

-- =====================================================
-- TABLE 3: Bookings
-- =====================================================
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    service_type ENUM('at-salon', 'home-service') DEFAULT 'at-salon',
    address VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    zipcode VARCHAR(20),
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('Pending', 'Approved', 'Declined', 'Completed', 'Cancelled') DEFAULT 'Pending',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME,
    declined_at DATETIME,
    completed_at DATETIME,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_client_id (client_id),
    INDEX idx_status (status),
    INDEX idx_appointment_date (appointment_date)
);

-- =====================================================
-- TABLE 4: Booking Services (Many-to-Many)
-- =====================================================
CREATE TABLE IF NOT EXISTS booking_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    service_id INT NOT NULL,
    price DECIMAL(10,2) NOT NULL COMMENT 'Price at time of booking',
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    INDEX idx_booking_id (booking_id),
    INDEX idx_service_id (service_id)
);

-- =====================================================
-- TABLE 5: Hair Styles Gallery
-- =====================================================
CREATE TABLE IF NOT EXISTS hair_styles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    length ENUM('Short', 'Medium', 'Long') NOT NULL,
    category JSON,
    features JSON,
    description TEXT,
    price DECIMAL(10,2),
    icon VARCHAR(10),
    difficulty ENUM('Easy', 'Medium', 'Hard') DEFAULT 'Medium',
    maintenance ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_length (length),
    INDEX idx_difficulty (difficulty)
);

-- =====================================================
-- TABLE 6: Inventory
-- =====================================================
CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    quantity INT NOT NULL DEFAULT 0,
    reorder_level INT DEFAULT 10,
    cost DECIMAL(10,2),
    supplier VARCHAR(100),
    last_restocked DATETIME,
    expiry_date DATE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_quantity (quantity)
);

-- =====================================================
-- TABLE 7: Staff
-- =====================================================
CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    position VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    specialty TEXT,
    years_experience INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0.00,
    photo VARCHAR(255),
    active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_position (position),
    INDEX idx_active (active)
);

-- =====================================================
-- TABLE 8: Reviews
-- =====================================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    service_id INT,
    staff_id INT,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    INDEX idx_client_id (client_id),
    INDEX idx_service_id (service_id),
    INDEX idx_rating (rating)
);

-- =====================================================
-- TABLE 9: Salon Information
-- =====================================================
CREATE TABLE IF NOT EXISTS salon_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) DEFAULT 'RoyalTouch Beauty Salon',
    description TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    address VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    zipcode VARCHAR(20),
    opening_hours JSON,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- Insert Default Services Data
-- =====================================================
INSERT INTO services (name, description, price, duration, category, icon, image, available) VALUES
('Manicure', 'Professional nail care and beautiful designs', 25.00, 45, 'nails', 'fa-hand-sparkles', 'manicure.jpg', TRUE),
('Pedicure', 'Relaxing foot care and stylish treatments', 35.00, 60, 'feet', 'fa-spa', 'pedicure.jpg', TRUE),
('Hair Styling', 'Professional cutting and styling expertise', 50.00, 90, 'hair', 'fa-scissors', 'hairstyling.jpg', TRUE),
('Hair Coloring', 'Full or partial coloring with premium dyes', 60.00, 120, 'hair', 'fa-palette', 'haircolouring.jpg', TRUE),
('Facial Treatment', 'Rejuvenating facials for all skin types', 45.00, 60, 'facial', 'fa-face-smile', 'facials.jpg', TRUE),
('Massage Therapy', 'Relaxing and therapeutic massage sessions', 55.00, 60, 'massage', 'fa-hands', 'massage.jpg', TRUE);

-- =====================================================
-- Insert Default Staff Data
-- =====================================================
INSERT INTO staff (name, position, email, phone, specialty, years_experience, rating) VALUES
('Sarah Johnson', 'Lead Stylist', 'sarah@royaltouch.com', '(555) 234-5678', 'Hair Styling & Coloring', 8, 4.90),
('Emma Williams', 'Nail Technician', 'emma@royaltouch.com', '(555) 345-6789', 'Manicure & Pedicure', 5, 4.80),
('Lisa Chen', 'Esthetician', 'lisa@royaltouch.com', '(555) 456-7890', 'Facial Treatments', 6, 4.90),
('Maya Patel', 'Massage Therapist', 'maya@royaltouch.com', '(555) 567-8901', 'Massage Therapy', 7, 4.95);

-- =====================================================
-- Insert Default Salon Info
-- =====================================================
INSERT INTO salon_info (name, description, phone, email, address, city, state, opening_hours) VALUES
('RoyalTouch Beauty Salon', 'Your Premier Destination for Luxury Beauty & Wellness Services', '(555) 123-4567', 'info@royaltouch.com', '123 Beauty Lane', 'Glamour City', 'GC', '{"monday": "9:00 AM - 6:00 PM", "tuesday": "9:00 AM - 6:00 PM", "wednesday": "9:00 AM - 6:00 PM", "thursday": "9:00 AM - 8:00 PM", "friday": "9:00 AM - 8:00 PM", "saturday": "10:00 AM - 6:00 PM", "sunday": "12:00 PM - 5:00 PM"}');

-- =====================================================
-- Sample Query Examples
-- =====================================================

-- Get all bookings with client info
-- SELECT b.*, u.name as client_name, u.email as client_email 
-- FROM bookings b 
-- JOIN users u ON b.client_id = u.id;

-- Get booking with services
-- SELECT b.*, s.name as service_name, s.price as service_price
-- FROM bookings b
-- JOIN booking_services bs ON b.id = bs.booking_id
-- JOIN services s ON bs.service_id = s.id;

-- Get all pending bookings
-- SELECT * FROM bookings WHERE status = 'Pending';

-- Get client booking history
-- SELECT b.*, u.name as client_name 
-- FROM bookings b 
-- JOIN users u ON b.client_id = u.id 
-- WHERE u.id = ?;

-- Get inventory low stock items
-- SELECT * FROM inventory WHERE quantity <= reorder_level;

-- Get staff by rating
-- SELECT * FROM staff ORDER BY rating DESC;

-- Get average rating per service
-- SELECT s.name, AVG(r.rating) as avg_rating, COUNT(r.id) as review_count
-- FROM services s
-- LEFT JOIN reviews r ON s.id = r.service_id
-- GROUP BY s.id;

