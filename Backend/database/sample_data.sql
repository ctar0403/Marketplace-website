-- Sample Data for Marketplace
-- Run this after schema.sql to populate with test data

USE marketplace_db;

-- First, let's add a "Vacation Rentals" category that we see in the screenshot
INSERT INTO categories (name, slug, icon, sort_order) VALUES
('Vacation Rentals', 'vacation-rentals', 'umbrella-beach', 8)
ON DUPLICATE KEY UPDATE name=name;

-- Create sample users with verified emails (password is Test123!)
INSERT INTO users (email, password_hash, email_verified, status, created_at) VALUES
('john.doe@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/X4hJpVQi9SSqY9nhe', 1, 'active', NOW() - INTERVAL 30 DAY),
('jane.smith@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/X4hJpVQi9SSqY9nhe', 1, 'active', NOW() - INTERVAL 25 DAY),
('mike.wilson@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/X4hJpVQi9SSqY9nhe', 1, 'active', NOW() - INTERVAL 20 DAY),
('sarah.jones@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/X4hJpVQi9SSqY9nhe', 1, 'active', NOW() - INTERVAL 15 DAY),
('demo@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/X4hJpVQi9SSqY9nhe', 1, 'active', NOW() - INTERVAL 10 DAY)
ON DUPLICATE KEY UPDATE email=email;

-- Create profiles for sample users
INSERT INTO profiles (user_id, full_name, phone, city, province, average_rating, total_ratings) VALUES
(1, 'John Doe', '604-555-0101', 'Vancouver', 'BC', 4.50, 12),
(2, 'Jane Smith', '403-555-0102', 'Calgary', 'AB', 4.80, 8),
(3, 'Mike Wilson', '416-555-0103', 'Toronto', 'ON', 4.20, 15),
(4, 'Sarah Jones', '514-555-0104', 'Montreal', 'QC', 4.90, 6),
(5, 'Demo User', '604-555-0105', 'Vancouver', 'BC', 5.00, 3)
ON DUPLICATE KEY UPDATE full_name=full_name;

-- Get category IDs
SET @vehicles_id = (SELECT id FROM categories WHERE slug = 'vehicles');
SET @cars_trucks_id = (SELECT id FROM categories WHERE slug = 'cars-trucks');
SET @auto_parts_id = (SELECT id FROM categories WHERE slug = 'auto-parts');
SET @buy_sell_id = (SELECT id FROM categories WHERE slug = 'buy-sell');
SET @electronics_id = (SELECT id FROM categories WHERE slug = 'electronics');
SET @furniture_id = (SELECT id FROM categories WHERE slug = 'furniture');
SET @real_estate_id = (SELECT id FROM categories WHERE slug = 'real-estate');
SET @apartments_rent_id = (SELECT id FROM categories WHERE slug = 'apartments-rent');
SET @jobs_id = (SELECT id FROM categories WHERE slug = 'jobs');
SET @services_id = (SELECT id FROM categories WHERE slug = 'services');
SET @pets_id = (SELECT id FROM categories WHERE slug = 'pets');

-- CARS & VEHICLES LISTINGS
INSERT INTO listings (user_id, category_id, title, description, price, price_type, city, province, status, views, created_at) VALUES
(1, COALESCE(@cars_trucks_id, @vehicles_id), '2019 Honda Civic - Excellent Condition', 
'Beautiful 2019 Honda Civic in excellent condition. Only 45,000 km. Features include: 
- Automatic transmission
- Backup camera
- Apple CarPlay/Android Auto
- Heated seats
- Winter tires included
No accidents, clean title. Regular maintenance done at Honda dealership.', 
18500.00, 'negotiable', 'Vancouver', 'BC', 'active', 234, NOW() - INTERVAL 2 DAY),

(2, COALESCE(@auto_parts_id, @vehicles_id), 'Winter Tires - Michelin X-Ice, Set of 4',
'Set of 4 Michelin X-Ice winter tires in great condition. Size: 225/45R17. About 70% tread remaining. Used for 2 seasons. Perfect for sedans or compact cars. Rims not included.',
450.00, 'fixed', 'Calgary', 'AB', 'active', 89, NOW() - INTERVAL 1 DAY),

(3, COALESCE(@cars_trucks_id, @vehicles_id), '2020 Toyota RAV4 XLE AWD',
'One owner, no accidents. All-wheel drive, 32,000 km. Loaded with features including sunroof, blind spot monitoring, and lane departure alert. Great family vehicle!',
34500.00, 'negotiable', 'Toronto', 'ON', 'active', 156, NOW() - INTERVAL 3 DAY),

(1, COALESCE(@cars_trucks_id, @vehicles_id), '2018 Ford F-150 XLT SuperCrew',
'Well-maintained truck with 65,000 km. 4x4, towing package, bed liner, tonneau cover. Perfect for work or recreation. Certified pre-owned.',
38900.00, 'fixed', 'Vancouver', 'BC', 'active', 298, NOW() - INTERVAL 5 DAY),

-- ELECTRONICS LISTINGS
(2, COALESCE(@electronics_id, @buy_sell_id), 'MacBook Pro 14" M2 Pro - Like New',
'2023 MacBook Pro 14-inch with M2 Pro chip. 16GB RAM, 512GB SSD. Space Gray. Includes original box, charger, and AppleCare+ until 2026. Barely used, perfect condition.',
2100.00, 'fixed', 'Calgary', 'AB', 'active', 445, NOW() - INTERVAL 1 DAY),

(3, COALESCE(@electronics_id, @buy_sell_id), 'Sony A7 IV Mirrorless Camera Body',
'Professional mirrorless camera in excellent condition. Shutter count under 5000. Includes 2 batteries, charger, and camera bag. Perfect for photography or video.',
2450.00, 'negotiable', 'Toronto', 'ON', 'active', 167, NOW() - INTERVAL 4 DAY),

(4, COALESCE(@electronics_id, @buy_sell_id), 'iPhone 15 Pro Max 256GB - Titanium',
'Brand new, sealed in box. Natural Titanium color. Unwanted gift. Full Apple warranty.',
1400.00, 'fixed', 'Montreal', 'QC', 'active', 312, NOW() - INTERVAL 2 DAY),

(5, COALESCE(@electronics_id, @buy_sell_id), 'Gaming PC RTX 4070 - Custom Built',
'High-end gaming PC: Intel i7-13700K, RTX 4070 12GB, 32GB DDR5 RAM, 1TB NVMe SSD. RGB lighting, excellent cooling. Can run any game at 1440p ultra settings.',
1850.00, 'negotiable', 'Vancouver', 'BC', 'active', 523, NOW() - INTERVAL 6 DAY),

-- FURNITURE LISTINGS
(1, COALESCE(@furniture_id, @buy_sell_id), 'Modern Leather Sectional Sofa',
'Beautiful genuine leather sectional sofa in dark gray. L-shaped, seats 5-6 people. Very comfortable, minor wear. Moving sale - must go this weekend!',
1200.00, 'negotiable', 'Vancouver', 'BC', 'active', 178, NOW() - INTERVAL 3 DAY),

(4, COALESCE(@furniture_id, @buy_sell_id), 'Solid Oak Dining Table + 6 Chairs',
'Handcrafted solid oak dining set. Table is 6ft x 3ft, extends to 8ft. Six matching chairs with upholstered seats. Excellent condition, barely used.',
950.00, 'fixed', 'Montreal', 'QC', 'active', 89, NOW() - INTERVAL 7 DAY),

(2, COALESCE(@furniture_id, @buy_sell_id), 'King Size Bed Frame with Storage',
'Platform bed frame with 4 large storage drawers. White finish, modern design. Includes headboard. Mattress not included.',
450.00, 'fixed', 'Calgary', 'AB', 'active', 234, NOW() - INTERVAL 4 DAY),

-- REAL ESTATE LISTINGS
(3, COALESCE(@apartments_rent_id, @real_estate_id), '2BR Downtown Condo - Stunning Views',
'Beautiful 2 bedroom, 2 bathroom condo in the heart of downtown. Floor-to-ceiling windows with city views. Modern kitchen, in-suite laundry, 1 parking spot. Available immediately.',
2800.00, 'fixed', 'Toronto', 'ON', 'active', 567, NOW() - INTERVAL 1 DAY),

(1, COALESCE(@apartments_rent_id, @real_estate_id), 'Cozy 1BR Near Skytrain',
'Bright 1 bedroom apartment, 5-minute walk to SkyTrain. Recently renovated with new appliances. Heat and hot water included. Pet-friendly building.',
1650.00, 'fixed', 'Vancouver', 'BC', 'active', 423, NOW() - INTERVAL 2 DAY),

-- PETS LISTINGS
(4, @pets_id, 'Golden Retriever Puppies - CKC Registered',
'Beautiful Golden Retriever puppies ready for their forever homes. CKC registered, first shots, vet checked, dewormed. Both parents on site. 3 males, 2 females available.',
2500.00, 'fixed', 'Montreal', 'QC', 'active', 789, NOW() - INTERVAL 1 DAY),

(5, @pets_id, 'Cat Tree - 6ft Tall with Scratching Posts',
'Large cat tree/condo. 6 feet tall with multiple platforms, 2 condos, sisal scratching posts. Beige color. Lightly used, cat didn''t like it. Great deal!',
85.00, 'fixed', 'Vancouver', 'BC', 'active', 56, NOW() - INTERVAL 8 DAY),

-- SERVICES LISTINGS
(3, @services_id, 'Professional House Cleaning Services',
'Experienced house cleaner offering weekly, bi-weekly, or one-time deep cleaning. Eco-friendly products available. Reliable, thorough, and affordable. References available upon request.',
35.00, 'contact', 'Toronto', 'ON', 'active', 234, NOW() - INTERVAL 5 DAY),

(2, @services_id, 'Handyman Services - No Job Too Small',
'Licensed handyman available for all your home repairs and improvements. Painting, drywall, plumbing, electrical (minor), furniture assembly, and more. Free estimates!',
0.00, 'contact', 'Calgary', 'AB', 'active', 178, NOW() - INTERVAL 6 DAY),

-- JOBS LISTINGS
(1, @jobs_id, 'Full Stack Developer - Remote Friendly',
'Growing tech startup seeking experienced full stack developer. Skills required: React, Node.js, PostgreSQL. Competitive salary $90k-120k, benefits, stock options. Remote or Vancouver office.',
0.00, 'contact', 'Vancouver', 'BC', 'active', 445, NOW() - INTERVAL 2 DAY),

(4, @jobs_id, 'Restaurant Server - Part Time',
'Busy Italian restaurant looking for experienced servers for evening shifts. Fri-Sun required. Tips average $25-35/hr. Fun team environment!',
0.00, 'contact', 'Montreal', 'QC', 'active', 123, NOW() - INTERVAL 4 DAY);

-- Add some listing images (placeholders - in production these would be real uploaded images)
INSERT INTO listing_images (listing_id, image_path, is_primary, sort_order) VALUES
(1, 'sample/honda-civic-2019.jpg', 1, 1),
(2, 'sample/winter-tires.jpg', 1, 1),
(3, 'sample/toyota-rav4.jpg', 1, 1),
(4, 'sample/ford-f150.jpg', 1, 1),
(5, 'sample/macbook-pro.jpg', 1, 1),
(6, 'sample/sony-camera.jpg', 1, 1),
(7, 'sample/iphone-15.jpg', 1, 1),
(8, 'sample/gaming-pc.jpg', 1, 1),
(9, 'sample/leather-sofa.jpg', 1, 1),
(10, 'sample/dining-table.jpg', 1, 1),
(11, 'sample/bed-frame.jpg', 1, 1),
(12, 'sample/downtown-condo.jpg', 1, 1),
(13, 'sample/apartment.jpg', 1, 1),
(14, 'sample/golden-retriever.jpg', 1, 1),
(15, 'sample/cat-tree.jpg', 1, 1),
(16, 'sample/cleaning.jpg', 1, 1),
(17, 'sample/handyman.jpg', 1, 1),
(18, 'sample/developer-job.jpg', 1, 1),
(19, 'sample/restaurant.jpg', 1, 1);

-- Add some reviews
INSERT INTO reviews (reviewer_id, reviewed_id, listing_id, rating, comment, created_at) VALUES
(2, 1, 1, 5, 'Great seller, very responsive and honest about the car condition. Smooth transaction!', NOW() - INTERVAL 1 DAY),
(3, 1, 4, 4, 'Good communication. Truck was exactly as described. Would buy from again.', NOW() - INTERVAL 3 DAY),
(1, 2, 2, 5, 'Excellent tires at a great price. Seller was flexible with pickup time.', NOW() - INTERVAL 2 DAY),
(4, 3, 3, 5, 'Professional and friendly. Car was in perfect condition. Highly recommend!', NOW() - INTERVAL 4 DAY),
(5, 4, 14, 5, 'Beautiful puppies! Sarah was so helpful with all our questions. Our new pup is perfect!', NOW() - INTERVAL 1 DAY);

-- Create a demo conversation
INSERT INTO conversations (listing_id, buyer_id, seller_id, last_message_at, buyer_unread, seller_unread, created_at) VALUES
(1, 2, 1, NOW() - INTERVAL 1 HOUR, 1, 0, NOW() - INTERVAL 1 DAY),
(5, 1, 2, NOW() - INTERVAL 2 HOUR, 0, 1, NOW() - INTERVAL 12 HOUR);

-- Add messages to conversations
INSERT INTO messages (conversation_id, sender_id, message, is_read, created_at) VALUES
(1, 2, 'Hi, I''m interested in the Honda Civic. Is it still available?', 1, NOW() - INTERVAL 1 DAY),
(1, 1, 'Yes, it''s still available! Would you like to schedule a test drive?', 1, NOW() - INTERVAL 23 HOUR),
(1, 2, 'That would be great! Are you available this weekend?', 1, NOW() - INTERVAL 22 HOUR),
(1, 1, 'Saturday afternoon works for me. I can meet you at the Metrotown area. Does 2pm work?', 0, NOW() - INTERVAL 1 HOUR),
(2, 1, 'Hello! Is the MacBook Pro still available? I''m very interested.', 1, NOW() - INTERVAL 12 HOUR),
(2, 2, 'Hi! Yes it is. It''s in perfect condition, barely used. Would you like to see it?', 0, NOW() - INTERVAL 2 HOUR);

SELECT 'Sample data inserted successfully!' as status;

