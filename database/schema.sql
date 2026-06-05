CREATE DATABASE IF NOT EXISTS o2_verified_boutique;
USE o2_verified_boutique;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    profile_image VARCHAR(500) NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    category VARCHAR(80) NOT NULL,
    price DECIMAL(12, 2) NOT NULL,
    sale_price DECIMAL(12, 2) NULL,
    image VARCHAR(500) NOT NULL,
    image_alt_1 VARCHAR(500) NULL,
    image_alt_2 VARCHAR(500) NULL,
    description TEXT NOT NULL,
    rating DECIMAL(2, 1) DEFAULT 4.5,
    stock_quantity INT NOT NULL DEFAULT 0,
    sizes VARCHAR(180) NULL,
    colors VARCHAR(180) NULL,
    tags VARCHAR(220) NULL,
    fabric VARCHAR(160) NULL,
    care_instructions VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    customer_name VARCHAR(140) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    address TEXT NOT NULL,
    delivery_zone_id INT NULL,
    delivery_location VARCHAR(140) NULL,
    delivery_fee DECIMAL(12, 2) NOT NULL DEFAULT 0,
    discount_code VARCHAR(60) NULL,
    discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(12, 2) NOT NULL,
    payment_option VARCHAR(40) NOT NULL DEFAULT 'Pay on delivery',
    payment_method VARCHAR(40) NOT NULL DEFAULT 'Pay on delivery',
    payment_gateway VARCHAR(40) NULL,
    payment_reference VARCHAR(120) NULL,
    payment_status VARCHAR(40) NOT NULL DEFAULT 'Pending',
    order_status VARCHAR(40) NOT NULL DEFAULT 'New',
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS delivery_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(140) NOT NULL,
    distance_note VARCHAR(160) NULL,
    fee DECIMAL(12, 2) NOT NULL,
    min_delivery_days INT NOT NULL DEFAULT 2,
    max_delivery_days INT NOT NULL DEFAULT 5,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(60) NOT NULL UNIQUE,
    type ENUM('percent', 'fixed') NOT NULL,
    value DECIMAL(12, 2) NOT NULL,
    minimum_order DECIMAL(12, 2) NOT NULL DEFAULT 0,
    expires_at DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NULL,
    customer_name VARCHAR(120) NOT NULL,
    rating INT NOT NULL,
    comment TEXT NOT NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS customer_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    label VARCHAR(80) NOT NULL DEFAULT 'Home',
    phone VARCHAR(40) NULL,
    address TEXT NOT NULL,
    delivery_zone_id INT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_zone_id) REFERENCES delivery_zones(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS wishlist_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_item (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(12, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Unread',
    archived_at TIMESTAMP NULL,
    replied_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS message_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT NOT NULL,
    admin_id INT NULL,
    reply TEXT NOT NULL,
    sent_to VARCHAR(160) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS customer_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    cardholder_name VARCHAR(140) NOT NULL,
    card_brand VARCHAR(40) NOT NULL,
    card_last4 CHAR(4) NOT NULL,
    expiry_month CHAR(2) NOT NULL,
    expiry_year CHAR(4) NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notification_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NULL,
    channel VARCHAR(40) NOT NULL,
    recipient VARCHAR(160) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO users (name, email, password_hash, role)
VALUES ('O2 Admin', 'admin@o2verified.test', '$2y$10$6dRsd0vVjaw1xJ4xPeQuEu/7Xc0K9EEpBmTjgB4rythcjnpq7/806', 'admin')
ON DUPLICATE KEY UPDATE email = email;

INSERT INTO products (name, category, price, image, description, rating) VALUES
('Executive Linen Shirt Set', 'Men''s Fashion', 48500, 'https://images.unsplash.com/photo-1516826957135-700dedea698c?auto=format&fit=crop&w=900&q=80', 'A crisp linen shirt and trouser set for refined casual meetings, travel days, and premium weekend styling.', 4.8),
('Italian Leather Loafers', 'Men''s Fashion', 72000, 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?auto=format&fit=crop&w=900&q=80', 'Hand-finished leather loafers built for formal outfits, luxury casual looks, and long workdays.', 4.7),
('Signature Oud Perfume', 'Luxury Accessories', 36500, 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=900&q=80', 'A deep oud fragrance with warm spice, amber, and a long-lasting executive finish.', 4.9),
('Luxury Beard Care Hamper', 'Grooming', 34500, 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=900&q=80', 'A premium beard care hamper with oil, balm, comb, wash, and fragrance-ready grooming extras.', 4.6),
('Automatic Steel Wristwatch', 'Luxury Accessories', 118000, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80', 'A polished automatic wristwatch with stainless steel bracelet and a bold dress-watch profile.', 4.9),
('Men Grooming Care Kit', 'Grooming', 28500, 'https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?auto=format&fit=crop&w=900&q=80', 'Complete grooming set with beard care, body wash, face cleanser, and travel-ready essentials.', 4.8)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO delivery_zones (location_name, distance_note, fee, min_delivery_days, max_delivery_days) VALUES
('Abuja Central', 'Within city center', 2000, 1, 2),
('Gwarinpa', 'Medium distance', 3000, 2, 4),
('Kubwa', 'Longer distance', 4000, 3, 5);

INSERT INTO coupons (code, type, value, minimum_order) VALUES
('WELCOME10', 'percent', 10, 10000),
('EID5000', 'fixed', 5000, 30000)
ON DUPLICATE KEY UPDATE code = code;
