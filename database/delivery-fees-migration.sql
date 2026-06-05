USE o2_verified_boutique;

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

ALTER TABLE orders
    ADD COLUMN delivery_zone_id INT NULL AFTER address,
    ADD COLUMN delivery_location VARCHAR(140) NULL AFTER delivery_zone_id,
    ADD COLUMN delivery_fee DECIMAL(12, 2) NOT NULL DEFAULT 0 AFTER delivery_location;

INSERT INTO delivery_zones (location_name, distance_note, fee, min_delivery_days, max_delivery_days) VALUES
('Abuja Central', 'Within city center', 2000, 1, 2),
('Gwarinpa', 'Medium distance', 3000, 2, 4),
('Kubwa', 'Longer distance', 4000, 3, 5);
