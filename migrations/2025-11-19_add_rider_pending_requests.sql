-- Migration: ensure rider_pending_requests exists for rider applications
-- Run with: mysql -u root -p food_delivery_system < migrations/2025-11-19_add_rider_pending_requests.sql

CREATE TABLE IF NOT EXISTS rider_pending_requests (
    request_id INT PRIMARY KEY AUTO_INCREMENT,
    rider_name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    city_id INT NOT NULL,
    vehicle_type ENUM('bike', 'bicycle', 'scooter', 'car') DEFAULT 'bike',
    vehicle_number VARCHAR(50),
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
);

