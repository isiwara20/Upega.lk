-- ==========================================
-- Upega.lk Super Center E-Commerce Database Setup
-- Run this in phpMyAdmin (SQL tab) or: mysql -u root -p < database/setup.sql
-- ==========================================

CREATE DATABASE IF NOT EXISTS upega_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE upega_db;

-- ==========================================
-- CORE TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(64) NULL,
    points INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin') DEFAULT 'admin',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_otps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20) NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_otp_phone (phone),
    INDEX idx_login_otp_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- PRODUCT TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subcategories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    subcategory_id INT NULL DEFAULT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT NULL,
    details TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    original_price DECIMAL(10,2) NULL,
    cost_price DECIMAL(10,2) NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255) NULL,
    images TEXT NULL,
    author VARCHAR(100) DEFAULT 'Upega.lk',
    status ENUM('active', 'inactive') DEFAULT 'active',
    featured TINYINT(1) DEFAULT 0,
    sort_order INT DEFAULT 0,
    has_variations TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_variation_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    option_name VARCHAR(100) NOT NULL,
    option_values TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_variation_options_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_variations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    sku VARCHAR(100) NULL,
    options_json TEXT NOT NULL,
    options_label VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_variations_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    rating INT NOT NULL DEFAULT 5,
    comment TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mega_deals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL UNIQUE,
    deal_price DECIMAL(10,2) NOT NULL,
    original_price DECIMAL(10,2) NOT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS restock_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    variation_key VARCHAR(255) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NULL,
    user_id INT NULL,
    notified_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_restock_notify (product_id, variation_key, email),
    INDEX idx_product_pending (product_id, notified_at),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- SHOPPING TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    variation_id INT NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart_item (user_id, product_id, variation_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_item (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    discount_value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_uses INT DEFAULT 0,
    used_count INT DEFAULT 0,
    expires_at DATE NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- ORDER TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(20) NOT NULL,
    shipping_country VARCHAR(5) DEFAULT 'LK',
    district VARCHAR(50) NOT NULL,
    city VARCHAR(100) NOT NULL,
    postal_code VARCHAR(10) NULL,
    address_1 VARCHAR(255) NOT NULL,
    address_2 VARCHAR(255) NULL,
    notes TEXT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    coupon_code VARCHAR(50) NULL,
    delivery_method VARCHAR(20) DEFAULT 'standard',
    payment_method VARCHAR(30) DEFAULT 'cod',
    payment_gateway VARCHAR(30) NULL,
    payment_surcharge DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    order_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    tracking_id VARCHAR(120) NULL,
    courier_company VARCHAR(120) NULL,
    points_earned INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    variation_id INT NULL,
    variation_label VARCHAR(255) NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- USER RELATED TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS user_saved_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    label VARCHAR(50) DEFAULT 'Home',
    full_name VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NULL,
    district VARCHAR(100) NULL,
    postal_code VARCHAR(10) NULL,
    is_default TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    points INT NOT NULL,
    type ENUM('earned', 'redeemed') DEFAULT 'earned',
    description VARCHAR(255) NULL,
    order_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- CONTENT TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NULL,
    image VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NULL,
    rating INT NOT NULL DEFAULT 5,
    message TEXT NOT NULL,
    order_number VARCHAR(50) NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    status ENUM('active', 'unsubscribed') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_no VARCHAR(24) NOT NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    topic VARCHAR(80) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_ref (reference_no),
    INDEX idx_contact_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    value TEXT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_name VARCHAR(150) NULL,
    recipient VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('sent','failed') NOT NULL DEFAULT 'sent',
    error_message VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created (created_at),
    INDEX idx_campaign (campaign_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- CHAT TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS chat_conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    guest_name VARCHAR(100) NULL,
    guest_email VARCHAR(150) NULL,
    status ENUM('bot', 'awaiting_email', 'human_requested', 'human_active', 'closed') DEFAULT 'bot',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender ENUM('user', 'bot', 'admin') DEFAULT 'user',
    message TEXT NOT NULL,
    message_type ENUM('text', 'products', 'quick_replies', 'categories') DEFAULT 'text',
    metadata JSON NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_conversation (conversation_id),
    INDEX idx_sender (sender)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- DEFAULT DATA
-- ==========================================

-- Default admin (email: info@upega.lk, password: Admin@123)
INSERT INTO admins (name, email, password, role) VALUES
('Upega.lk Admin', 'info@upega.lk', '$2y$10$8WxYfKzR1t5J5rQXtHkVxOZ1xGfF5HXJN0q5v5PJZV9b0kFz5XQWK', 'super_admin')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Store & system settings
INSERT INTO site_settings (setting_key, value) VALUES
('store_name', 'Upega.lk'),
('store_tagline', 'Shop. Save. Smile.'),
('store_email', 'info@upega.lk'),
('public_site_url', 'https://upega.lk'),
('store_phone', '+94777776492'),
('whatsapp_number', '+94777776492'),
('store_address', 'Colombo, Sri Lanka'),
('owner_name', 'Upega Management'),
('owner_company', 'Upega Super Center (Pvt) Ltd'),
('owner_title', 'Director'),
('admin_button_color', '#FE5627'),
('admin_sidebar_color', 'linear-gradient(180deg, #08183C 0%, #16264D 60%, #7013A0 100%)'),
('low_stock_threshold', '5'),
('delivery_fee', '350'),
('free_delivery_min', '5000'),
('mega_deals_enabled', '1'),
('checkout_place_order_enabled', '1'),
('checkout_whatsapp_order_enabled', '1'),
('sms_enabled', '0'),
('sms_api_provider', 'notify_lk'),
('sms_order_placed_enabled', '1'),
('sms_order_status_enabled', '1'),
('sms_admin_new_order_enabled', '1'),
('sms_admin_low_stock_enabled', '1'),
('google_analytics_enabled', '0'),
('google_analytics_id', '')
ON DUPLICATE KEY UPDATE value = VALUES(value);

-- Categories (Upega Super Center)
INSERT INTO categories (id, name, slug, image, status, sort_order) VALUES
(1, 'Kitchen Items', 'kitchen-items', 'assets/uploads/categories/upega_cat_kitchen.png', 'active', 1),
(2, 'Plasticware', 'plasticware', 'assets/uploads/categories/upega_cat_plastic.png', 'active', 2),
(3, 'Electrical Items', 'electrical-items', 'assets/uploads/categories/upega_cat_electric.png', 'active', 3),
(4, 'Toys & Games', 'toys-games', 'assets/uploads/categories/upega_cat_toys.png', 'active', 4),
(5, 'Glassware', 'glassware', 'assets/uploads/categories/upega_cat_glass.png', 'active', 5),
(6, 'Ceramics', 'ceramics', 'assets/uploads/categories/upega_cat_ceramic.png', 'active', 6)
ON DUPLICATE KEY UPDATE name = VALUES(name), image = VALUES(image);

-- Subcategories
INSERT INTO subcategories (category_id, name, slug, status) VALUES
(1, 'Cookware & Pots', 'cookware-pots', 'active'),
(1, 'Knives & Cutting Boards', 'knives-cutting-boards', 'active'),
(2, 'Food Storage Containers', 'food-storage-containers', 'active'),
(2, 'Home Organizers & Baskets', 'home-organizers-baskets', 'active'),
(3, 'Kitchen Appliances', 'kitchen-appliances', 'active'),
(3, 'Home & Heating Appliances', 'home-heating-appliances', 'active'),
(4, 'Educational & Building Toys', 'educational-building-toys', 'active'),
(4, 'Vehicles & Playsets', 'vehicles-playsets', 'active'),
(5, 'Drinking Glasses & Tumblers', 'drinking-glasses-tumblers', 'active'),
(5, 'Pitchers & Carafes', 'pitchers-carafes', 'active'),
(6, 'Dinnerware Sets', 'dinnerware-sets', 'active'),
(6, 'Mugs & Bowls', 'mugs-bowls', 'active')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Featured Super Center Products
INSERT INTO products (category_id, subcategory_id, name, slug, description, price, original_price, stock, image, author, status, featured, sort_order) VALUES
(1, 1, '7-Piece Stainless Steel & Non-Stick Cookware Set', '7-piece-stainless-steel-non-stick-cookware-set', 'Heavy-duty stainless steel stockpot, saucepan with tempered glass lids, non-stick frying pan, and heat-resistant kitchen utensils built for everyday Sri Lankan cooking.', 14950.00, 17500.00, 45, 'assets/uploads/products/upega_kitchen_cookware.png', 'Upega.lk', 'active', 1, 1),
(1, 2, '6-Piece Stainless Steel Knife Block & Bamboo Board Set', '6-piece-stainless-steel-knife-block-bamboo-board-set', 'Precision stainless steel chef knives, kitchen shears, and natural bamboo storage block paired with a thick grooved bamboo chopping board.', 6850.00, 8200.00, 60, 'assets/uploads/products/upega_kitchen_knives.png', 'Upega.lk', 'active', 1, 2),
(2, 3, '6-Piece Airtight BPA-Free Plastic Container & Basket Set', '6-piece-airtight-plastic-food-container-basket-set', 'Leak-proof snap-lock food storage containers in stackable sizes paired with a ventilated multi-purpose home utility basket.', 3450.00, 4200.00, 90, 'assets/uploads/products/upega_plastic_containers.png', 'Upega.lk', 'active', 1, 3),
(2, 4, '4-Tier Rolling Plastic Storage Drawer & Laundry Basket Set', '4-tier-rolling-plastic-storage-drawer-laundry-basket', 'Space-saving 4-tier rolling organizer rack with smooth drawers and a matching ventilated laundry basket in modern white and coral finish.', 7900.00, 9500.00, 35, 'assets/uploads/products/upega_plastic_organizer.png', 'Upega.lk', 'active', 1, 4),
(3, 5, 'Stainless Steel Electric Kettle & Glass Blender Combo', 'stainless-steel-electric-kettle-glass-blender-combo', 'High-speed kitchen blender with heavy-duty glass jar and rapid-boil 1.8L brushed stainless steel electric kettle with auto shut-off.', 16500.00, 19800.00, 28, 'assets/uploads/products/upega_electric_kettle_blender.png', 'Upega.lk', 'active', 1, 5),
(3, 6, '1.8L Rapid-Boil Brushed Steel Electric Kettle', '1-8l-rapid-boil-brushed-steel-electric-kettle', 'Cordless 360-degree swivel electric kettle featuring 1500W fast-boil concealed heating element, boil-dry protection, and cool-touch handle.', 5400.00, 6500.00, 55, 'assets/uploads/products/upega_electric_kettle.png', 'Upega.lk', 'active', 0, 6),
(4, 7, '120-Piece Kids Educational Building Blocks & Car Playset', '120-piece-kids-educational-building-blocks-playset', 'Safe, non-toxic colorful interlocking building blocks with windows, arches, and a rolling toy vehicle to inspire creativity and motor skills.', 4250.00, 5200.00, 70, 'assets/uploads/products/upega_toys_blocks.png', 'Upega.lk', 'active', 1, 7),
(4, 8, 'Junior Builder Dump Truck & Mini Racer Toy Set', 'junior-builder-dump-truck-mini-racer-toy-set', 'Durable child-safe rolling toy truck and mini racing car set with smooth rounded edges for indoor and outdoor playtime.', 2650.00, 3200.00, 80, 'assets/uploads/products/upega_toys_car.png', 'Upega.lk', 'active', 0, 8),
(5, 9, '7-Piece Crystal Borosilicate Glass Pitcher & Tumbler Set', '7-piece-crystal-glass-pitcher-tumbler-set', 'Lead-free crystal-clear glass water carafe with 6 matching heavy-base drinking tumblers, ideal for dining tables and entertaining guests.', 5800.00, 6900.00, 40, 'assets/uploads/products/upega_glass_tumblers.png', 'Upega.lk', 'active', 1, 9),
(5, 10, '1.5L Diamond-Cut Borosilicate Glass Carafe Jug', '1-5l-diamond-cut-borosilicate-glass-carafe-jug', 'Heat-resistant borosilicate glass serving pitcher with ergonomic handle and precision pour spout for hot or cold beverages.', 2950.00, 3600.00, 65, 'assets/uploads/products/upega_glass_pitcher.png', 'Upega.lk', 'active', 0, 10),
(6, 11, '16-Piece Porcelain Ceramic Dinnerware Set (Navy & Gold Rim)', '16-piece-porcelain-ceramic-dinnerware-set', 'Chip-resistant glazed porcelain set including 4 dinner plates, 4 salad plates, 4 soup bowls, and 4 coffee mugs in modern navy and amber rim.', 13900.00, 16500.00, 30, 'assets/uploads/products/upega_ceramic_dinnerware.png', 'Upega.lk', 'active', 1, 11),
(6, 12, '8-Piece Ceramic Breakfast Bowls & Coffee Mug Set', '8-piece-ceramic-breakfast-bowls-coffee-mug-set', 'Microwave- and dishwasher-safe glazed ceramic bowls and coffee mugs crafted with an elegant navy blue band and warm amber trim.', 4950.00, 5900.00, 50, 'assets/uploads/products/upega_ceramic_mugs.png', 'Upega.lk', 'active', 0, 12)
ON DUPLICATE KEY UPDATE name = VALUES(name), image = VALUES(image), price = VALUES(price), original_price = VALUES(original_price);

-- Banners
INSERT INTO banners (title, image, link, sort_order, status) VALUES
('Upega.lk Super Center — Kitchen, Plastic, Electric, Toys, Glass & Ceramics', 'assets/uploads/banners/upega_banner_1.png', 'shop.php', 1, 'active')
ON DUPLICATE KEY UPDATE title = VALUES(title), image = VALUES(image);
