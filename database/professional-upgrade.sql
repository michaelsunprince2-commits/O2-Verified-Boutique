USE o2_verified_boutique;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS profile_image VARCHAR(500) NULL AFTER password_hash;

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS sale_price DECIMAL(12, 2) NULL AFTER price,
    ADD COLUMN IF NOT EXISTS image_alt_1 VARCHAR(500) NULL AFTER image,
    ADD COLUMN IF NOT EXISTS image_alt_2 VARCHAR(500) NULL AFTER image_alt_1,
    ADD COLUMN IF NOT EXISTS stock_quantity INT NOT NULL DEFAULT 0 AFTER rating,
    ADD COLUMN IF NOT EXISTS sizes VARCHAR(180) NULL AFTER stock_quantity,
    ADD COLUMN IF NOT EXISTS colors VARCHAR(180) NULL AFTER sizes,
    ADD COLUMN IF NOT EXISTS tags VARCHAR(220) NULL AFTER colors,
    ADD COLUMN IF NOT EXISTS fabric VARCHAR(160) NULL AFTER tags,
    ADD COLUMN IF NOT EXISTS care_instructions VARCHAR(255) NULL AFTER fabric;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS discount_code VARCHAR(60) NULL AFTER delivery_fee,
    ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0 AFTER discount_code,
    ADD COLUMN IF NOT EXISTS payment_gateway VARCHAR(40) NULL AFTER payment_method,
    ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(120) NULL AFTER payment_gateway,
    ADD COLUMN IF NOT EXISTS paid_at TIMESTAMP NULL AFTER order_status;

ALTER TABLE delivery_zones
    ADD COLUMN IF NOT EXISTS min_delivery_days INT NOT NULL DEFAULT 2 AFTER fee,
    ADD COLUMN IF NOT EXISTS max_delivery_days INT NOT NULL DEFAULT 5 AFTER min_delivery_days;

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

ALTER TABLE coupons
    ADD COLUMN IF NOT EXISTS expires_at DATE NULL AFTER minimum_order;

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

ALTER TABLE messages
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMP NULL AFTER status,
    ADD COLUMN IF NOT EXISTS replied_at TIMESTAMP NULL AFTER archived_at;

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

UPDATE products
SET
    stock_quantity = CASE category
        WHEN 'Hijabs' THEN 25
        WHEN 'Gowns' THEN 4
        WHEN 'Sets' THEN 7
        ELSE 12
    END,
    sizes = CASE category
        WHEN 'Hijabs' THEN 'Standard'
        WHEN 'Gowns' THEN 'S,M,L'
        ELSE 'S,M,L,XL'
    END,
    colors = CASE category
        WHEN 'Hijabs' THEN 'Pearl,Rose,Black,Champagne'
        WHEN 'Gowns' THEN 'Emerald,Burgundy,Black'
        WHEN 'Sets' THEN 'Sage,Navy,Cream'
        ELSE 'Olive,Black,Mocha'
    END,
    tags = CONCAT(category, ',Ready to order,Premium'),
    fabric = COALESCE(fabric, 'Premium product materials'),
    care_instructions = COALESCE(care_instructions, 'Handle gently and follow garment care label.')
WHERE stock_quantity = 0 OR sizes IS NULL OR colors IS NULL;

UPDATE products
SET sale_price = CASE
    WHEN category = 'Hijabs' THEN price - 1000
    WHEN category = 'Abayas' THEN price - 3000
    ELSE sale_price
END
WHERE sale_price IS NULL;

INSERT INTO coupons (code, type, value, minimum_order) VALUES
('WELCOME10', 'percent', 10, 10000),
('EID5000', 'fixed', 5000, 30000)
ON DUPLICATE KEY UPDATE code = code;
