-- =====================================================
-- SmartWardrobe AI - Complete Database Schema
-- Production-Ready MySQL Database
-- Compatible with XAMPP / phpMyAdmin
-- =====================================================

-- Set charset and collation
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- Drop existing tables (for fresh installation)
-- =====================================================
DROP TABLE IF EXISTS `planned_outfits`;
DROP TABLE IF EXISTS `wardrobe_history`;
DROP TABLE IF EXISTS `outfit_items`;
DROP TABLE IF EXISTS `outfits`;
DROP TABLE IF EXISTS `clothing_items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- =====================================================
-- Table: users
-- Purpose: Store user account information
-- =====================================================
CREATE TABLE `users` (
    `user_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `first_name` VARCHAR(50) DEFAULT NULL,
    `last_name` VARCHAR(50) DEFAULT NULL,
    `profile_pic_url` VARCHAR(500) DEFAULT 'assets/uploads/profiles/default-avatar.svg',
    `gender` ENUM('male', 'female', 'other') DEFAULT 'other',
    `birth_date` DATE DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `style_preference` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `last_login` TIMESTAMP NULL DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `reset_token` VARCHAR(255) DEFAULT NULL,
    `reset_token_expires` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `idx_username` (`username`),
    UNIQUE KEY `idx_email` (`email`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: categories
-- Purpose: Define clothing categories
-- =====================================================
CREATE TABLE `categories` (
    `category_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_name` VARCHAR(50) NOT NULL,
    `category_slug` VARCHAR(50) NOT NULL,
    `category_icon` VARCHAR(50) DEFAULT NULL,
    `category_description` VARCHAR(255) DEFAULT NULL,
    `parent_category_id` INT(11) UNSIGNED DEFAULT NULL,
    `sort_order` INT(11) DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`category_id`),
    UNIQUE KEY `idx_category_slug` (`category_slug`),
    KEY `idx_parent_category` (`parent_category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: clothing_items
-- Purpose: Store user's clothing inventory
-- =====================================================
CREATE TABLE `clothing_items` (
    `item_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `category_id` INT(11) UNSIGNED NOT NULL,
    `item_name` VARCHAR(100) NOT NULL,
    `item_description` TEXT DEFAULT NULL,
    `color_primary` VARCHAR(30) NOT NULL,
    `color_secondary` VARCHAR(30) DEFAULT NULL,
    `material` VARCHAR(50) DEFAULT NULL,
    `brand` VARCHAR(50) DEFAULT NULL,
    `size` VARCHAR(20) DEFAULT NULL,
    `image_url` VARCHAR(500) NOT NULL,
    `purchase_date` DATE DEFAULT NULL,
    `purchase_price` DECIMAL(10, 2) DEFAULT NULL,
    `wear_count` INT(11) DEFAULT 0,
    `last_worn_date` DATE DEFAULT NULL,
    `favorite_status` TINYINT(1) DEFAULT 0,
    `season` ENUM('spring', 'summer', 'fall', 'winter', 'all') DEFAULT 'all',
    `occasion_type` ENUM('casual', 'formal', 'business', 'party', 'sport', 'all') DEFAULT 'all',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`item_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_category_id` (`category_id`),
    KEY `idx_wear_count` (`wear_count`),
    KEY `idx_last_worn` (`last_worn_date`),
    KEY `idx_favorite` (`favorite_status`),
    KEY `idx_season` (`season`),
    KEY `idx_occasion` (`occasion_type`),
    CONSTRAINT `fk_clothing_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_clothing_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: outfits
-- Purpose: Store outfit combinations
-- =====================================================
CREATE TABLE `outfits` (
    `outfit_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `outfit_name` VARCHAR(100) NOT NULL,
    `outfit_description` TEXT DEFAULT NULL,
    `occasion` ENUM('casual', 'formal', 'business', 'party', 'sport', 'date', 'travel', 'all') DEFAULT 'casual',
    `season` ENUM('spring', 'summer', 'fall', 'winter', 'all') DEFAULT 'all',
    `wear_count` INT(11) DEFAULT 0,
    `last_worn_date` DATE DEFAULT NULL,
    `favorite_status` TINYINT(1) DEFAULT 0,
    `ai_generated` TINYINT(1) DEFAULT 0,
    `ai_confidence_score` DECIMAL(5, 2) DEFAULT NULL,
    `ai_explanation` TEXT DEFAULT NULL,
    `thumbnail_url` VARCHAR(500) DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`outfit_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_occasion` (`occasion`),
    KEY `idx_season` (`season`),
    KEY `idx_wear_count` (`wear_count`),
    KEY `idx_last_worn` (`last_worn_date`),
    KEY `idx_favorite` (`favorite_status`),
    KEY `idx_ai_generated` (`ai_generated`),
    CONSTRAINT `fk_outfit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: outfit_items
-- Purpose: Many-to-many relationship between outfits and clothing items
-- =====================================================
CREATE TABLE `outfit_items` (
    `outfit_item_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `outfit_id` INT(11) UNSIGNED NOT NULL,
    `item_id` INT(11) UNSIGNED NOT NULL,
    `sort_order` INT(11) DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`outfit_item_id`),
    UNIQUE KEY `idx_outfit_item` (`outfit_id`, `item_id`),
    KEY `idx_outfit_id` (`outfit_id`),
    KEY `idx_item_id` (`item_id`),
    CONSTRAINT `fk_outfit_items_outfit` FOREIGN KEY (`outfit_id`) REFERENCES `outfits` (`outfit_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_outfit_items_item` FOREIGN KEY (`item_id`) REFERENCES `clothing_items` (`item_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: wardrobe_history
-- Purpose: Track all user activities and outfit wear history
-- =====================================================
CREATE TABLE `wardrobe_history` (
    `log_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `outfit_id` INT(11) UNSIGNED DEFAULT NULL,
    `item_id` INT(11) UNSIGNED DEFAULT NULL,
    `activity_type` ENUM('created_outfit', 'wore_outfit', 'uploaded_item', 'ai_generated_outfit', 'edited_item', 'deleted_item', 'favorited', 'planned_outfit') NOT NULL,
    `activity_details` JSON DEFAULT NULL,
    `timestamp` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`log_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_outfit_id` (`outfit_id`),
    KEY `idx_item_id` (`item_id`),
    KEY `idx_activity_type` (`activity_type`),
    KEY `idx_timestamp` (`timestamp`),
    CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_history_outfit` FOREIGN KEY (`outfit_id`) REFERENCES `outfits` (`outfit_id`) ON DELETE SET NULL,
    CONSTRAINT `fk_history_item` FOREIGN KEY (`item_id`) REFERENCES `clothing_items` (`item_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: planned_outfits
-- Purpose: Calendar planning for future outfits
-- =====================================================
CREATE TABLE `planned_outfits` (
    `plan_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `outfit_id` INT(11) UNSIGNED DEFAULT NULL,
    `planned_date` DATE NOT NULL,
    `event_name` VARCHAR(100) DEFAULT NULL,
    `location` VARCHAR(255) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `reminder_enabled` TINYINT(1) DEFAULT 0,
    `reminder_sent` TINYINT(1) DEFAULT 0,
    `is_completed` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`plan_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_outfit_id` (`outfit_id`),
    KEY `idx_planned_date` (`planned_date`),
    KEY `idx_is_completed` (`is_completed`),
    CONSTRAINT `fk_planned_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_planned_outfit` FOREIGN KEY (`outfit_id`) REFERENCES `outfits` (`outfit_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Insert Default Categories
-- =====================================================
INSERT INTO `categories` (`category_name`, `category_slug`, `category_icon`, `category_description`, `sort_order`) VALUES
('T-Shirts', 'tshirts', 'tshirt', 'Casual t-shirts and tees', 1),
('Shirts', 'shirts', 'shirt', 'Formal and casual shirts', 2),
('Pants', 'pants', 'pants', 'Trousers and pants', 3),
('Jeans', 'jeans', 'jeans', 'Denim jeans and joggers', 4),
('Shorts', 'shorts', 'shorts', 'Shorts and knee-length pants', 5),
('Hoodies', 'hoodies', 'hoodie', 'Hoodies and sweatshirts', 6),
('Jackets', 'jackets', 'jacket', 'Jackets, coats, and blazers', 7),
('Dresses', 'dresses', 'dress', 'Dresses and jumpsuits', 8),
('Skirts', 'skirts', 'skirt', 'Skirts and skorts', 9),
('Shoes', 'shoes', 'shoe', 'All types of footwear', 10),
('Sneakers', 'sneakers', 'sneaker', 'Casual and sports sneakers', 11),
('Boots', 'boots', 'boot', 'Boots and ankle boots', 12),
('Accessories', 'accessories', 'accessory', 'Watches, belts, scarves, etc.', 13),
('Bags', 'bags', 'bag', 'Backpacks, handbags, wallets', 14),
('Hats', 'hats', 'hat', 'Caps, beanies, and hats', 15),
('Sunglasses', 'sunglasses', 'sunglasses', 'Sunglasses and eyewear', 16),
('Jewelry', 'jewelry', 'jewelry', 'Necklaces, rings, bracelets', 17),
('Watches', 'watches', 'watch', 'Wristwatches and smartwatches', 18),
('Activewear', 'activewear', 'dumbbell', 'Gym and sports clothing', 19),
('Swimwear', 'swimwear', 'swim', 'Swimsuits and beachwear', 20),
('Sleepwear', 'sleepwear', 'moon', 'Pajamas and loungewear', 21),
('Underwear', 'underwear', 'undershirt', 'Undergarments', 22),
('Socks', 'socks', 'sock', 'Socks and hosiery', 23),
('Formal Wear', 'formal', 'suit', 'Suits and formal attire', 24),
('Traditional', 'traditional', 'kimono', 'Traditional and ethnic wear', 25);

-- =====================================================
-- Insert Sample User (Password: password123)
-- =====================================================
INSERT INTO `users` (`username`, `email`, `password`, `first_name`, `last_name`, `gender`, `bio`, `style_preference`) VALUES
('demo_user', 'demo@smartwardrobe.ai', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alex', 'Johnson', 'other', 'Fashion enthusiast exploring smart wardrobe solutions.', 'Minimalist Modern');

-- =====================================================
-- Insert Sample Clothing Items for Demo User
-- =====================================================
INSERT INTO `clothing_items` (`user_id`, `category_id`, `item_name`, `item_description`, `color_primary`, `material`, `brand`, `image_url`, `wear_count`, `last_worn_date`, `favorite_status`, `season`, `occasion_type`) VALUES
(1, 1, 'Classic White Tee', 'Premium cotton white t-shirt with relaxed fit', 'White', 'Cotton', 'Uniqlo', 'assets/uploads/clothes/white-tee.svg', 5, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 1, 'all', 'casual'),
(1, 1, 'Navy Blue Tee', 'Comfortable navy blue cotton t-shirt', 'Navy', 'Cotton', 'H&M', 'assets/uploads/clothes/navy-tee.svg', 3, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 0, 'all', 'casual'),
(1, 1, 'Black Graphic Tee', 'Oversized black tee with minimalist graphic', 'Black', 'Cotton Blend', 'Zara', 'assets/uploads/clothes/black-tee.svg', 2, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 1, 'all', 'casual'),
(1, 2, 'Oxford Button-Down', 'Classic blue oxford cloth button-down shirt', 'Light Blue', 'Oxford Cotton', 'Brooks Brothers', 'assets/uploads/clothes/oxford-shirt.svg', 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 1, 'all', 'business'),
(1, 2, 'White Dress Shirt', 'Crisp white formal dress shirt', 'White', 'Cotton Poplin', 'Charles Tyrwhitt', 'assets/uploads/clothes/dress-shirt.svg', 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 0, 'all', 'formal'),
(1, 2, 'Linen Summer Shirt', 'Relaxed fit linen shirt for summer', 'Beige', 'Linen', 'COS', 'assets/uploads/clothes/linen-shirt.svg', 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 0, 'summer', 'casual'),
(1, 4, 'Slim Black Jeans', 'Modern slim fit black denim jeans', 'Black', 'Denim', 'Levis', 'assets/uploads/clothes/black-jeans.svg', 8, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 1, 'all', 'casual'),
(1, 4, 'Classic Blue Jeans', 'Original fit blue denim jeans', 'Indigo', 'Denim', 'Levis', 'assets/uploads/clothes/blue-jeans.svg', 6, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 0, 'all', 'casual'),
(1, 4, 'Light Wash Jeans', 'Relaxed fit light wash denim', 'Light Blue', 'Denim', 'Gap', 'assets/uploads/clothes/light-jeans.svg', 2, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 0, 'summer', 'casual'),
(1, 3, 'Charcoal Chinos', 'Slim fit charcoal chino pants', 'Charcoal', 'Cotton Twill', 'Dockers', 'assets/uploads/clothes/charcoal-chinos.svg', 4, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 0, 'all', 'business'),
(1, 3, 'Navy Chinos', 'Classic navy chino pants', 'Navy', 'Cotton Twill', 'Uniqlo', 'assets/uploads/clothes/navy-chinos.svg', 3, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 0, 'all', 'casual'),
(1, 6, 'Gray Hoodie', 'Comfortable gray pullover hoodie', 'Gray', 'Cotton Fleece', 'Champion', 'assets/uploads/clothes/gray-hoodie.svg', 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 'fall', 'casual'),
(1, 6, 'Black Zip Hoodie', 'Full zip black hoodie', 'Black', 'Cotton Blend', 'Nike', 'assets/uploads/clothes/black-hoodie.svg', 3, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 0, 'fall', 'casual'),
(1, 7, 'Navy Blazer', 'Tailored navy blazer for smart occasions', 'Navy', 'Wool Blend', 'Zara', 'assets/uploads/clothes/navy-blazer.svg', 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 1, 'all', 'business'),
(1, 7, 'Leather Jacket', 'Classic black leather biker jacket', 'Black', 'Leather', 'AllSaints', 'assets/uploads/clothes/leather-jacket.svg', 4, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 'all', 'casual'),
(1, 10, 'White Sneakers', 'Clean white leather sneakers', 'White', 'Leather', 'Adidas', 'assets/uploads/clothes/white-sneakers.svg', 10, CURDATE(), 1, 'all', 'casual'),
(1, 10, 'Black Chelsea Boots', 'Sleek black leather chelsea boots', 'Black', 'Leather', 'Clarks', 'assets/uploads/clothes/chelsea-boots.svg', 3, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 0, 'all', 'formal'),
(1, 11, 'Running Sneakers', 'Performance running shoes', 'Multi-color', 'Mesh/Synthetic', 'Nike', 'assets/uploads/clothes/running-shoes.svg', 6, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 0, 'all', 'sport'),
(1, 13, 'Leather Belt', 'Classic brown leather belt', 'Brown', 'Leather', 'Gucci', 'assets/uploads/clothes/leather-belt.svg', 8, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 0, 'all', 'all'),
(1, 13, 'Silver Watch', 'Minimalist silver wristwatch', 'Silver', 'Stainless Steel', 'Daniel Wellington', 'assets/uploads/clothes/silver-watch.svg', 12, CURDATE(), 1, 'all', 'all'),
(1, 19, 'Gym Shorts', 'Quick-dry athletic shorts', 'Black', 'Polyester', 'Nike', 'assets/uploads/clothes/gym-shorts.svg', 4, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 0, 'all', 'sport'),
(1, 19, 'Performance Tee', 'Moisture-wicking athletic t-shirt', 'Navy', 'Polyester Blend', 'Under Armour', 'assets/uploads/clothes/performance-tee.svg', 3, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 0, 'all', 'sport');

-- =====================================================
-- Insert Sample Outfits
-- =====================================================
INSERT INTO `outfits` (`user_id`, `outfit_name`, `outfit_description`, `occasion`, `season`, `wear_count`, `last_worn_date`, `favorite_status`, `ai_generated`, `ai_confidence_score`, `ai_explanation`) VALUES
(1, 'Casual Weekend', 'Relaxed weekend outfit perfect for errands or brunch', 'casual', 'all', 3, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 1, 0, NULL, NULL),
(1, 'Smart Business Casual', 'Polished look for office or meetings', 'business', 'all', 2, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 0, NULL, NULL),
(1, 'Night Out', 'Stylish outfit for dinner or evening events', 'party', 'all', 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 0, 0, NULL, NULL),
(1, 'AI Recommended - Monday', 'AI generated outfit optimized for freshness', 'casual', 'all', 0, NULL, 0, 1, 92.50, 'This combination features items that haven\'t been worn together before, with colors that complement each other perfectly.');

-- Link outfit items
INSERT INTO `outfit_items` (`outfit_id`, `item_id`, `sort_order`) VALUES
-- Casual Weekend Outfit
(1, 1, 1),
(1, 7, 2),
(1, 16, 3),
(1, 20, 4),
-- Smart Business Casual
(2, 4, 1),
(2, 10, 2),
(2, 14, 3),
(2, 17, 4),
(2, 19, 5),
-- Night Out
(3, 3, 1),
(3, 7, 2),
(3, 15, 3),
(3, 16, 4),
-- AI Recommended
(4, 2, 1),
(4, 9, 2),
(4, 18, 3);

-- =====================================================
-- Insert Sample History
-- =====================================================
INSERT INTO `wardrobe_history` (`user_id`, `outfit_id`, `item_id`, `activity_type`, `activity_details`) VALUES
(1, 1, NULL, 'created_outfit', '{"outfit_name": "Casual Weekend"}'),
(1, 1, NULL, 'wore_outfit', '{"date": "2024-01-15", "occasion": "weekend brunch"}'),
(1, NULL, 1, 'uploaded_item', '{"item_name": "Classic White Tee"}'),
(1, NULL, 7, 'uploaded_item', '{"item_name": "Slim Black Jeans"}'),
(1, 2, NULL, 'created_outfit', '{"outfit_name": "Smart Business Casual"}'),
(1, 4, NULL, 'ai_generated_outfit', '{"confidence_score": 92.5, "reason": "Fresh combination"}');

-- =====================================================
-- Insert Sample Planned Outfits
-- =====================================================
INSERT INTO `planned_outfits` (`user_id`, `outfit_id`, `planned_date`, `event_name`, `location`, `notes`, `reminder_enabled`) VALUES
(1, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Team Meeting', 'Office', 'Quarterly review presentation', 1),
(1, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Weekend Brunch', 'Downtown Cafe', 'Meeting friends for birthday celebration', 0);

-- =====================================================
-- Create Useful Views
-- =====================================================

-- View: Recently worn items (within 7 days)
CREATE OR REPLACE VIEW `v_recently_worn_items` AS
SELECT 
    ci.*,
    c.category_name,
    DATEDIFF(CURDATE(), ci.last_worn_date) as days_since_worn
FROM clothing_items ci
JOIN categories c ON ci.category_id = c.category_id
WHERE ci.last_worn_date IS NOT NULL 
AND DATEDIFF(CURDATE(), ci.last_worn_date) <= 7
ORDER BY ci.last_worn_date DESC;

-- View: Underused items (not worn in 30+ days)
CREATE OR REPLACE VIEW `v_underused_items` AS
SELECT 
    ci.*,
    c.category_name,
    DATEDIFF(CURDATE(), ci.last_worn_date) as days_since_worn
FROM clothing_items ci
JOIN categories c ON ci.category_id = c.category_id
WHERE ci.is_active = 1
AND (ci.last_worn_date IS NULL OR DATEDIFF(CURDATE(), ci.last_worn_date) >= 30)
ORDER BY ci.wear_count ASC, ci.created_at DESC;

-- View: Wardrobe statistics
CREATE OR REPLACE VIEW `v_wardrobe_stats` AS
SELECT 
    u.user_id,
    COUNT(DISTINCT ci.item_id) as total_items,
    COUNT(DISTINCT o.outfit_id) as total_outfits,
    SUM(ci.wear_count) as total_wears,
    AVG(ci.wear_count) as avg_wears_per_item,
    COUNT(DISTINCT CASE WHEN ci.favorite_status = 1 THEN ci.item_id END) as favorite_items,
    MAX(ci.last_worn_date) as last_activity_date
FROM users u
LEFT JOIN clothing_items ci ON u.user_id = ci.user_id AND ci.is_active = 1
LEFT JOIN outfits o ON u.user_id = o.user_id AND o.is_active = 1
GROUP BY u.user_id;

-- =====================================================
-- Create Stored Procedures
-- =====================================================

DELIMITER //

-- Procedure: Mark outfit as worn
CREATE PROCEDURE `sp_mark_outfit_worn`(
    IN p_user_id INT,
    IN p_outfit_id INT,
    IN p_occasion VARCHAR(50)
)
BEGIN
    DECLARE v_today DATE DEFAULT CURDATE();
    
    -- Update outfit wear count and last worn date
    UPDATE outfits 
    SET wear_count = wear_count + 1,
        last_worn_date = v_today
    WHERE outfit_id = p_outfit_id AND user_id = p_user_id;
    
    -- Update all items in the outfit
    UPDATE clothing_items ci
    JOIN outfit_items oi ON ci.item_id = oi.item_id
    SET ci.wear_count = ci.wear_count + 1,
        ci.last_worn_date = v_today
    WHERE oi.outfit_id = p_outfit_id;
    
    -- Log the activity
    INSERT INTO wardrobe_history (user_id, outfit_id, activity_type, activity_details)
    VALUES (p_user_id, p_outfit_id, 'wore_outfit', JSON_OBJECT('occasion', p_occasion, 'date', v_today));
    
    SELECT 'success' as result;
END //

-- Procedure: Get AI outfit recommendations
CREATE PROCEDURE `sp_get_ai_recommendations`(
    IN p_user_id INT,
    IN p_occasion VARCHAR(50),
    IN p_season VARCHAR(20),
    IN p_limit INT
)
BEGIN
    -- Get items prioritized by: not worn recently, low wear count, favorites
    SELECT 
        ci.*,
        c.category_name,
        CASE 
            WHEN ci.last_worn_date IS NULL THEN 100
            WHEN DATEDIFF(CURDATE(), ci.last_worn_date) >= 30 THEN 80
            WHEN DATEDIFF(CURDATE(), ci.last_worn_date) >= 14 THEN 60
            WHEN DATEDIFF(CURDATE(), ci.last_worn_date) >= 7 THEN 40
            ELSE 20
        END as freshness_score,
        CASE WHEN ci.favorite_status = 1 THEN 15 ELSE 0 END as favorite_bonus
    FROM clothing_items ci
    JOIN categories c ON ci.category_id = c.category_id
    WHERE ci.user_id = p_user_id
    AND ci.is_active = 1
    AND (ci.occasion_type = p_occasion OR ci.occasion_type = 'all' OR p_occasion IS NULL)
    AND (ci.season = p_season OR ci.season = 'all' OR p_season IS NULL)
    ORDER BY 
        (CASE WHEN ci.last_worn_date IS NULL THEN 1 ELSE 0 END) DESC,
        DATEDIFF(CURDATE(), ci.last_worn_date) DESC,
        ci.wear_count ASC,
        ci.favorite_status DESC
    LIMIT p_limit;
END //

-- Procedure: Get outfit repetition check
CREATE PROCEDURE `sp_check_outfit_repetition`(
    IN p_user_id INT,
    IN p_outfit_id INT
)
BEGIN
    SELECT 
        o.*,
        DATEDIFF(CURDATE(), o.last_worn_date) as days_since_worn,
        CASE 
            WHEN o.last_worn_date = CURDATE() THEN 'worn_today'
            WHEN DATEDIFF(CURDATE(), o.last_worn_date) <= 3 THEN 'recently_worn'
            WHEN DATEDIFF(CURDATE(), o.last_worn_date) <= 7 THEN 'this_week'
            ELSE 'safe_to_wear'
        END as repetition_status
    FROM outfits o
    WHERE o.outfit_id = p_outfit_id AND o.user_id = p_user_id;
END //

DELIMITER ;

-- =====================================================
-- Create Triggers
-- =====================================================

DELIMITER //

-- Trigger: Log item upload
CREATE TRIGGER `tr_after_item_insert`
AFTER INSERT ON `clothing_items`
FOR EACH ROW
BEGIN
    INSERT INTO wardrobe_history (user_id, item_id, activity_type, activity_details)
    VALUES (NEW.user_id, NEW.item_id, 'uploaded_item', JSON_OBJECT('item_name', NEW.item_name, 'category_id', NEW.category_id));
END //

-- Trigger: Log outfit creation
CREATE TRIGGER `tr_after_outfit_insert`
AFTER INSERT ON `outfits`
FOR EACH ROW
BEGIN
    DECLARE activity_type VARCHAR(30);
    SET activity_type = IF(NEW.ai_generated = 1, 'ai_generated_outfit', 'created_outfit');
    INSERT INTO wardrobe_history (user_id, outfit_id, activity_type, activity_details)
    VALUES (NEW.user_id, NEW.outfit_id, activity_type, JSON_OBJECT('outfit_name', NEW.outfit_name));
END //

DELIMITER ;

-- =====================================================
-- Reset foreign key checks
-- =====================================================
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- Database Setup Complete
-- =====================================================
