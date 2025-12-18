-- Marketplace Database Schema
-- Kijiji-style Classifieds Platform
-- MySQL Database

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS marketplace_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE marketplace_db;

-- =============================================
-- USERS TABLE
-- Core user account information
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(64) DEFAULT NULL,
    verification_expires DATETIME DEFAULT NULL,
    reset_token VARCHAR(64) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    status ENUM('active', 'suspended', 'banned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login DATETIME DEFAULT NULL,
    
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_verification_token (verification_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- PROFILES TABLE
-- Extended user profile information
-- =============================================
CREATE TABLE IF NOT EXISTS profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    full_name VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    province VARCHAR(100) DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    average_rating DECIMAL(3,2) DEFAULT 0.00,
    total_ratings INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_city (city),
    INDEX idx_province (province),
    INDEX idx_rating (average_rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- CATEGORIES TABLE
-- Listing categories and subcategories
-- =============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(100) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_parent (parent_id),
    INDEX idx_slug (slug),
    INDEX idx_active (is_active),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- LISTINGS TABLE
-- Product/service listings
-- =============================================
CREATE TABLE IF NOT EXISTS listings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) DEFAULT NULL,
    price_type ENUM('fixed', 'negotiable', 'free', 'contact') DEFAULT 'fixed',
    city VARCHAR(100) NOT NULL,
    province VARCHAR(100) DEFAULT NULL,
    postal_code VARCHAR(10) DEFAULT NULL,
    latitude DECIMAL(10,8) DEFAULT NULL,
    longitude DECIMAL(11,8) DEFAULT NULL,
    status ENUM('active', 'sold', 'expired', 'pending', 'removed') DEFAULT 'pending',
    views INT UNSIGNED DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    expires_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_user (user_id),
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_city (city),
    INDEX idx_created (created_at),
    INDEX idx_price (price),
    FULLTEXT idx_search (title, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- LISTING_IMAGES TABLE
-- Images for listings
-- =============================================
CREATE TABLE IF NOT EXISTS listing_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) DEFAULT 0,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    INDEX idx_listing (listing_id),
    INDEX idx_primary (is_primary)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- CONVERSATIONS TABLE
-- Message threads between users about listings
-- =============================================
CREATE TABLE IF NOT EXISTS conversations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    last_message_at DATETIME DEFAULT NULL,
    buyer_unread INT UNSIGNED DEFAULT 0,
    seller_unread INT UNSIGNED DEFAULT 0,
    is_archived_buyer TINYINT(1) DEFAULT 0,
    is_archived_seller TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_conversation (listing_id, buyer_id, seller_id),
    INDEX idx_buyer (buyer_id),
    INDEX idx_seller (seller_id),
    INDEX idx_last_message (last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MESSAGES TABLE
-- Individual messages within conversations
-- =============================================
CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_conversation (conversation_id),
    INDEX idx_sender (sender_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- REVIEWS TABLE
-- User ratings and reviews
-- =============================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reviewer_id INT UNSIGNED NOT NULL,
    reviewed_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED DEFAULT NULL,
    conversation_id INT UNSIGNED DEFAULT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT DEFAULT NULL,
    is_visible TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE SET NULL,
    UNIQUE KEY unique_review (reviewer_id, reviewed_id, listing_id),
    INDEX idx_reviewed (reviewed_id),
    INDEX idx_rating (rating),
    INDEX idx_visible (is_visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- REPORTS TABLE
-- User reports for listings/users
-- =============================================
CREATE TABLE IF NOT EXISTS reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT UNSIGNED NOT NULL,
    reported_type ENUM('listing', 'user', 'message', 'review') NOT NULL,
    reported_id INT UNSIGNED NOT NULL,
    reason ENUM('spam', 'inappropriate', 'fraud', 'prohibited', 'other') NOT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('pending', 'reviewed', 'resolved', 'dismissed') DEFAULT 'pending',
    admin_notes TEXT DEFAULT NULL,
    reviewed_by INT UNSIGNED DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_type (reported_type),
    INDEX idx_reported (reported_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ADMIN_USERS TABLE
-- Administrator accounts
-- =============================================
CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT NULL,
    role ENUM('super_admin', 'admin', 'moderator') DEFAULT 'moderator',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SAVED_LISTINGS TABLE
-- User's saved/favorite listings
-- =============================================
CREATE TABLE IF NOT EXISTS saved_listings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    UNIQUE KEY unique_save (user_id, listing_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INITIAL DATA - Categories
-- =============================================
INSERT INTO categories (name, slug, icon, sort_order) VALUES
('Buy & Sell', 'buy-sell', 'shopping-bag', 1),
('Cars & Vehicles', 'vehicles', 'car', 2),
('Real Estate', 'real-estate', 'home', 3),
('Jobs', 'jobs', 'briefcase', 4),
('Services', 'services', 'tools', 5),
('Pets', 'pets', 'paw', 6),
('Community', 'community', 'users', 7);

-- Subcategories for Buy & Sell
INSERT INTO categories (parent_id, name, slug, icon, sort_order) VALUES
(1, 'Electronics', 'electronics', 'laptop', 1),
(1, 'Furniture', 'furniture', 'couch', 2),
(1, 'Clothing', 'clothing', 'shirt', 3),
(1, 'Toys & Games', 'toys-games', 'gamepad', 4),
(1, 'Sports & Outdoors', 'sports-outdoors', 'football', 5),
(1, 'Home & Garden', 'home-garden', 'tree', 6),
(1, 'Free Stuff', 'free-stuff', 'gift', 7);

-- Subcategories for Vehicles
INSERT INTO categories (parent_id, name, slug, icon, sort_order) VALUES
(2, 'Cars & Trucks', 'cars-trucks', 'car', 1),
(2, 'Motorcycles', 'motorcycles', 'motorcycle', 2),
(2, 'ATVs & Snowmobiles', 'atvs-snowmobiles', 'snowmobile', 3),
(2, 'Boats & Watercraft', 'boats-watercraft', 'ship', 4),
(2, 'RVs & Campers', 'rvs-campers', 'caravan', 5),
(2, 'Auto Parts', 'auto-parts', 'cog', 6);

-- Subcategories for Real Estate
INSERT INTO categories (parent_id, name, slug, icon, sort_order) VALUES
(3, 'Apartments For Rent', 'apartments-rent', 'building', 1),
(3, 'Houses For Rent', 'houses-rent', 'home', 2),
(3, 'Houses For Sale', 'houses-sale', 'home', 3),
(3, 'Condos For Sale', 'condos-sale', 'building', 4),
(3, 'Rooms For Rent', 'rooms-rent', 'door-open', 5),
(3, 'Commercial', 'commercial', 'store', 6);

-- Subcategories for Services
INSERT INTO categories (parent_id, name, slug, icon, sort_order) VALUES
(5, 'Home Services', 'home-services', 'wrench', 1),
(5, 'Moving & Storage', 'moving-storage', 'truck', 2),
(5, 'Cleaning', 'cleaning', 'broom', 3),
(5, 'Tutoring & Lessons', 'tutoring-lessons', 'graduation-cap', 4),
(5, 'Health & Beauty', 'health-beauty', 'heart', 5),
(5, 'Financial Services', 'financial-services', 'dollar-sign', 6);

-- =============================================
-- Create default admin user
-- Password: admin123 (change this immediately!)
-- =============================================
INSERT INTO admin_users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@marketplace.local', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/X4hJpVQi9SSqY9nhe', 'System Admin', 'super_admin');

