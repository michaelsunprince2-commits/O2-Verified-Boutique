USE o2_verified_boutique;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS profile_image VARCHAR(500) NULL AFTER password_hash;

ALTER TABLE orders
    ADD COLUMN user_id INT NULL AFTER id,
    ADD COLUMN delivery_zone_id INT NULL AFTER address,
    ADD COLUMN delivery_location VARCHAR(140) NULL AFTER delivery_zone_id,
    ADD COLUMN delivery_fee DECIMAL(12, 2) NOT NULL DEFAULT 0 AFTER delivery_location,
    ADD COLUMN payment_option VARCHAR(40) NOT NULL DEFAULT 'Pay on delivery' AFTER total_amount,
    ADD COLUMN payment_method VARCHAR(40) NOT NULL DEFAULT 'Pay on delivery' AFTER payment_option;

ALTER TABLE orders
    ADD CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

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

ALTER TABLE delivery_zones
    ADD COLUMN IF NOT EXISTS min_delivery_days INT NOT NULL DEFAULT 2 AFTER fee,
    ADD COLUMN IF NOT EXISTS max_delivery_days INT NOT NULL DEFAULT 5 AFTER min_delivery_days;

INSERT INTO delivery_zones (location_name, distance_note, fee, min_delivery_days, max_delivery_days) VALUES
('Abuja Central', 'Within city center', 2000, 1, 2),
('Gwarinpa', 'Medium distance', 3000, 2, 4),
('Kubwa', 'Longer distance', 4000, 3, 5);
