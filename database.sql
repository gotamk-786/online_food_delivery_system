-- Create Database
CREATE DATABASE IF NOT EXISTS food_delivery_system;
USE food_delivery_system;

-- =====================================
-- 1. CITIES TABLE (Foundation)
-- =====================================
CREATE TABLE cities (
    city_id INT PRIMARY KEY AUTO_INCREMENT,
    city_name VARCHAR(100) NOT NULL UNIQUE,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================
-- 2. ADMIN TABLE
-- =====================================
CREATE TABLE admin_users (
    admin_id INT PRIMARY KEY AUTO_INCREMENT,
    admin_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================
-- 3. CUSTOMER TABLE
-- =====================================
CREATE TABLE customer_users (
    customer_id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    city_id INT NOT NULL,
    address TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
);

-- =====================================
-- 4. RESTAURANT USERS TABLE
-- =====================================
CREATE TABLE restaurant_users (
    restaurant_id INT PRIMARY KEY AUTO_INCREMENT,
    restaurant_name VARCHAR(200) NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    city_id INT NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    description TEXT,
    cuisine_type VARCHAR(100),
    rating DECIMAL(3,2) DEFAULT 0.00,
    is_open TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
);

-- =====================================
-- 5. RESTAURANT PENDING REQUESTS
-- =====================================
CREATE TABLE restaurant_pending_requests (
    request_id INT PRIMARY KEY AUTO_INCREMENT,
    restaurant_name VARCHAR(200) NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    city_id INT NOT NULL,
    address TEXT NOT NULL,
    description TEXT,
    cuisine_type VARCHAR(100),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
);

-- =====================================
-- 6. RESTAURANT HOURS TABLE
-- =====================================
CREATE TABLE restaurant_hours (
    hours_id INT PRIMARY KEY AUTO_INCREMENT,
    restaurant_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    opening_time TIME NOT NULL,
    closing_time TIME NOT NULL,
    is_closed TINYINT(1) DEFAULT 0,
    FOREIGN KEY (restaurant_id) REFERENCES restaurant_users(restaurant_id) ON DELETE CASCADE
);

-- =====================================
-- 7. RESTAURANT OPEN/CLOSE REQUESTS
-- =====================================
CREATE TABLE restaurant_open_close_requests (
    request_id INT PRIMARY KEY AUTO_INCREMENT,
    restaurant_id INT NOT NULL,
    request_type ENUM('open', 'close') NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    admin_response TEXT,
    responded_at TIMESTAMP NULL,
    FOREIGN KEY (restaurant_id) REFERENCES restaurant_users(restaurant_id) ON DELETE CASCADE
);

-- =====================================
-- 8. RIDER TABLE
-- =====================================
CREATE TABLE rider_users (
    rider_id INT PRIMARY KEY AUTO_INCREMENT,
    rider_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    city_id INT NOT NULL,
    vehicle_type ENUM('bike', 'bicycle', 'scooter', 'car') DEFAULT 'bike',
    vehicle_number VARCHAR(50),
    is_available TINYINT(1) DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    total_deliveries INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
);

-- =====================================
-- 9. RIDER PENDING REQUESTS TABLE
-- =====================================
CREATE TABLE rider_pending_requests (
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

-- =====================================
-- 9. MENU CATEGORIES TABLE
-- =====================================
CREATE TABLE menu_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    restaurant_id INT NOT NULL,
    category_name VARCHAR(100) NOT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurant_users(restaurant_id) ON DELETE CASCADE
);

-- =====================================
-- 10. MENU ITEMS TABLE
-- =====================================
CREATE TABLE menu_items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1,
    is_vegetarian TINYINT(1) DEFAULT 0,
    preparation_time INT DEFAULT 15,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES menu_categories(category_id) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurant_users(restaurant_id) ON DELETE CASCADE
);

-- =====================================
-- 11. CUSTOMER ORDERS TABLE
-- =====================================
CREATE TABLE customer_orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    rider_id INT,
    order_status ENUM('pending', 'accepted', 'preparing', 'ready', 'picked_up', 'on_the_way', 'delivered', 'cancelled', 'rejected') DEFAULT 'pending',
    delivery_address TEXT NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_charges DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'online') DEFAULT 'cash',
    payment_status ENUM('pending', 'paid') DEFAULT 'pending',
    special_instructions TEXT,
    estimated_delivery_time INT DEFAULT 30,
    weather_delay INT DEFAULT 0,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    accepted_at TIMESTAMP NULL,
    ready_at TIMESTAMP NULL,
    picked_up_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    FOREIGN KEY (customer_id) REFERENCES customer_users(customer_id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurant_users(restaurant_id),
    FOREIGN KEY (rider_id) REFERENCES rider_users(rider_id)
);

-- =====================================
-- 11b. ORDER STATUS AUDIT TABLE
-- =====================================
CREATE TABLE order_status_audit (
    audit_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    old_status ENUM('pending', 'accepted', 'preparing', 'ready', 'picked_up', 'on_the_way', 'delivered', 'cancelled', 'rejected'),
    new_status ENUM('pending', 'accepted', 'preparing', 'ready', 'picked_up', 'on_the_way', 'delivered', 'cancelled', 'rejected'),
    changed_by VARCHAR(50) NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES customer_orders(order_id) ON DELETE CASCADE
);

-- =====================================
-- 12. ORDER ITEMS TABLE
-- =====================================
CREATE TABLE order_items (
    order_item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    item_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES customer_orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES menu_items(item_id)
);

-- =====================================
-- 13. WEATHER RECORDS TABLE
-- =====================================
CREATE TABLE weather_records (
    weather_id INT PRIMARY KEY AUTO_INCREMENT,
    city_id INT NOT NULL,
    condition_type ENUM('clear', 'sunny', 'rainy', 'heavy_rain', 'storm', 'fog', 'snow') NOT NULL,
    impact_level ENUM('low', 'moderate', 'severe') NOT NULL,
    delay_minutes INT NOT NULL,
    temperature DECIMAL(5,2),
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
);



-- =====================================
-- INSERT DEFAULT DATA
-- =====================================

-- Default Admin Account
INSERT INTO admin_users (admin_name, email, password, phone) 
VALUES ('System Admin', 'admin@fooddelivery.com', 'admin123', '+92-300-1234567');

-- Default Cities
INSERT INTO cities (city_name) VALUES 
('Karachi'),
('Lahore'),
('Islamabad'),
('Rawalpindi'),
('Faisalabad'),
('Multan'),
('Peshawar'),
('Quetta'),
('Sialkot'),
('Gujranwala');

-- Default Weather (Clear for all cities)
INSERT INTO weather_records (city_id, condition_type, impact_level, delay_minutes, temperature, description, is_active)
SELECT city_id, 'clear', 'low', 0, 25.00, 'Normal weather conditions', 1
FROM cities;

-- =====================================
-- USEFUL INDEXES FOR PERFORMANCE
-- =====================================
CREATE INDEX idx_customer_city ON customer_users(city_id);
CREATE INDEX idx_restaurant_city ON restaurant_users(city_id);
CREATE INDEX idx_restaurant_active ON restaurant_users(is_active, is_open);
CREATE INDEX idx_rider_city ON rider_users(city_id);
CREATE INDEX idx_order_status ON customer_orders(order_status);
CREATE INDEX idx_order_customer ON customer_orders(customer_id);
CREATE INDEX idx_order_restaurant ON customer_orders(restaurant_id);
CREATE INDEX idx_order_rider ON customer_orders(rider_id);
CREATE INDEX idx_menu_restaurant ON menu_items(restaurant_id);

-- =====================================
-- VIEWS
-- =====================================
CREATE OR REPLACE VIEW v_recent_restaurant_orders AS
SELECT
    o.order_id,
    o.restaurant_id,
    c.customer_name,
    o.total_amount,
    o.order_status,
    o.order_date
FROM customer_orders o
JOIN customer_users c ON o.customer_id = c.customer_id
ORDER BY o.order_date DESC;

-- =====================================
-- TRIGGERS
-- =====================================
DELIMITER //
CREATE TRIGGER trg_order_status_timestamp
BEFORE UPDATE ON customer_orders
FOR EACH ROW
BEGIN
    IF NEW.order_status = 'accepted' AND OLD.order_status <> 'accepted' THEN
        SET NEW.accepted_at = COALESCE(NEW.accepted_at, NOW());
    ELSEIF NEW.order_status = 'ready' AND OLD.order_status <> 'ready' THEN
        SET NEW.ready_at = COALESCE(NEW.ready_at, NOW());
    ELSEIF NEW.order_status = 'delivered' AND OLD.order_status <> 'delivered' THEN
        SET NEW.delivered_at = COALESCE(NEW.delivered_at, NOW());
    END IF;
END;//
DELIMITER ;


-- =====================================
-- SAMPLE DATA: RESTAURANTS + MENU
-- =====================================
-- Sample Restaurants (one per city)
INSERT INTO restaurant_users
(restaurant_name, owner_name, email, password, phone, city_id, address, description, cuisine_type, is_open, is_active, rating)
VALUES
('Karachi Bites', 'Ali Khan', 'karachi@demo.com', 'demo123', '+92-300-1111111', 1, 'Main Shahrah-e-Faisal, Karachi', 'Fast casual with local favorites', 'Pakistani', 1, 1, 4.5),
('Lahore Grill', 'Sara Malik', 'lahore@demo.com', 'demo123', '+92-300-2222222', 2, 'MM Alam Road, Lahore', 'BBQ and karahi specialists', 'BBQ', 1, 1, 4.6),
('Islamabad Eats', 'Hamza Raza', 'isb@demo.com', 'demo123', '+92-300-3333333', 3, 'Blue Area, Islamabad', 'Contemporary mixed cuisine', 'Fusion', 1, 1, 4.4),
('Pindi Spice', 'Ayesha Tanveer', 'pindi@demo.com', 'demo123', '+92-300-4444444', 4, 'Saddar, Rawalpindi', 'Street food classics', 'Street Food', 1, 1, 4.2),
('Faisalabad Feast', 'Usman Jutt', 'faisalabad@demo.com', 'demo123', '+92-300-5555555', 5, 'D Ground, Faisalabad', 'Hearty desi meals', 'Desi', 1, 1, 4.3),
('Multan Masala', 'Bilal Qureshi', 'multan@demo.com', 'demo123', '+92-300-6666666', 6, 'Hussain Agahi, Multan', 'Spicy regional fare', 'Desi', 1, 1, 4.1),
('Peshawar Charasi', 'Rehan Afridi', 'peshawar@demo.com', 'demo123', '+92-300-7777777', 7, 'University Road, Peshawar', 'Charasi & chapli kebabs', 'Kebab', 1, 1, 4.4),
('Quetta Tikka', 'Naveed Mengal', 'quetta@demo.com', 'demo123', '+92-300-8888888', 8, 'Jinnah Road, Quetta', 'Tikka & sajji specialists', 'BBQ', 1, 1, 4.3),
('Sialkot Sizzlers', 'Imran Cheema', 'sialkot@demo.com', 'demo123', '+92-300-9999999', 9, 'Paris Road, Sialkot', 'Grills and steaks', 'Grill', 1, 1, 4.2),
('Gujranwala Grill', 'Kashif Butt', 'gujranwala@demo.com', 'demo123', '+92-300-1010101', 10, 'GT Road, Gujranwala', 'BBQ & handi house', 'BBQ', 1, 1, 4.3);

-- Categories (shared set for all sample restaurants)
INSERT INTO menu_categories (restaurant_id, category_name, display_order, is_active)
SELECT restaurant_id, category_name, ROW_NUMBER() OVER (PARTITION BY restaurant_id ORDER BY category_name), 1
FROM restaurant_users ru
JOIN (
    SELECT 'Starters' AS category_name UNION ALL
    SELECT 'Mains' UNION ALL
    SELECT 'BBQ' UNION ALL
    SELECT 'Beverages' UNION ALL
    SELECT 'Desserts'
) c
WHERE ru.email IN ('karachi@demo.com','lahore@demo.com','isb@demo.com','pindi@demo.com','faisalabad@demo.com','multan@demo.com','peshawar@demo.com','quetta@demo.com','sialkot@demo.com','gujranwala@demo.com');

-- Menu Items with sample images (placeholders)
INSERT INTO menu_items (category_id, restaurant_id, item_name, description, price, image_url, is_available, is_vegetarian, preparation_time)
SELECT mc.category_id, mc.restaurant_id,
       item_name, item_desc, price, image_url, 1, is_veg, prep_time
FROM menu_categories mc
JOIN (
    SELECT 'Starters' cat, 'Chicken Wings' item_name, 'Crispy fried wings' item_desc, 750.00 price, 'https://images.unsplash.com/photo-1604908176997-1251882c5f99?auto=format&fit=crop&w=800&q=80' image_url, 0 is_veg, 15 prep_time UNION ALL
    SELECT 'Starters', 'Loaded Fries', 'Cheesy loaded fries', 550.00, 'https://images.unsplash.com/photo-1508737027454-e6454ef45afd?auto=format&fit=crop&w=800&q=80', 1, 12 UNION ALL
    SELECT 'Mains', 'Chicken Karahi', 'Signature karahi for two', 1450.00, 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=800&q=80', 0, 25 UNION ALL
    SELECT 'Mains', 'Beef Handi', 'Slow-cooked beef handi', 1650.00, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=800&q=80', 0, 30 UNION ALL
    SELECT 'BBQ', 'Chicken Tikka', 'Charcoal-grilled tikka', 480.00, 'https://images.unsplash.com/photo-1604908177035-0ac1c9f3f34e?auto=format&fit=crop&w=800&q=80', 0, 18 UNION ALL
    SELECT 'BBQ', 'Seekh Kebabs', 'Beef seekh kebabs', 520.00, 'https://images.unsplash.com/photo-1478145046317-39f10e56b5e9?auto=format&fit=crop&w=800&q=80', 0, 15 UNION ALL
    SELECT 'Beverages', 'Mint Margarita', 'Fresh mint cooler', 320.00, 'https://images.unsplash.com/photo-1571070592060-2f8aa0c4f8a5?auto=format&fit=crop&w=800&q=80', 1, 8 UNION ALL
    SELECT 'Beverages', 'Cold Coffee', 'Iced coffee blend', 380.00, 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=800&q=80', 1, 7 UNION ALL
    SELECT 'Desserts', 'Kheer', 'Traditional rice pudding', 260.00, 'https://images.unsplash.com/photo-1505253758473-96b7015fcd40?auto=format&fit=crop&w=800&q=80', 1, 10 UNION ALL
    SELECT 'Desserts', 'Gulab Jamun', 'Warm jamuns (2 pcs)', 240.00, 'https://images.unsplash.com/photo-1521917441209-e886f0404a7b?auto=format&fit=crop&w=800&q=80', 1, 8
) items
ON mc.category_name = items.cat
WHERE mc.restaurant_id IN (SELECT restaurant_id FROM restaurant_users WHERE email LIKE '%@demo.com');
