-- ============================================================================
-- Probite Corner - Seed Data (Version 2.0 Restaurant & High-Protein Menu)
-- 7 Categories | 28 Products (4 per category, ALL Tersedia) | Demo Admin Users
--
-- DEMO ACCOUNTS (DEVELOPMENT ONLY - GANTI PIN SEBELUM PRODUKSI):
--   1. Owner Probite   | Role: Owner | PIN: 123456
--   2. Kasir & Dapur 1 | Role: Staff | PIN: 654321
--   3. Kasir & Dapur 2 | Role: Staff | PIN: 112233
--
-- CATATAN DATA: Harga dan nutrisi pada seed ini merupakan estimasi perencanaan
-- awal (bukan hasil uji laboratorium atau costing pemasok aktual).
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
USE `probite_corner`;

INSERT INTO `users` (`id`, `display_name`, `role`, `pin_hash`, `avatar_path`, `is_active`) VALUES
(1, 'Kevinansyah Salviano', 'Owner', '$2y$10$ProbiteOwnerSalt2026aOlIldbBSWHcVicB3tGHFbXOCgp0MipeO', NULL, 1),
(2, 'M Afzal Fulvian', 'Manager', '$2y$10$ProbiteStaff1Slt2026bOi9GjSvkKY1UJAbAQdBdoOH1/FfWguYS', NULL, 1),
(3, 'Dewa Putra', 'Staff', '$2y$10$ProbiteStaff2Slt2026cO2VfHWRLGH.D5q6ikQ77kabGfy3OJeYS', NULL, 1);

INSERT INTO `categories` (`id`, `name`, `slug`, `is_beverage`, `sort_order`) VALUES
(1, 'Steak', 'steak', 0, 1),
(2, 'Salad', 'salad', 0, 2),
(3, 'Burrito', 'burrito', 0, 3),
(4, 'Rice Bowl', 'rice-bowl', 0, 4),
(5, 'Juice', 'juice', 1, 5),
(6, 'Smoothies', 'smoothies', 1, 6),
(7, 'Refresher', 'refresher', 1, 7);

INSERT INTO `products` (`id`, `category_id`, `code`, `name`, `description`, `price`, `image_path`, `availability`, `protein_g`, `calories_kcal`, `added_sugar_g`) VALUES
(1, 1, 'STK001', 'Herb Grilled Chicken Steak', '150 g chicken breast matang, kentang 120 g, sayuran 80 g, herb sauce', 39000, 'uploads/products/STK001.webp', 'Tersedia', 43.00, 520, NULL),
(2, 1, 'STK002', 'Black Pepper Beef Steak', '130 g lean beef matang, kentang 120 g, sayuran 80 g, black pepper sauce', 49000, 'uploads/products/STK002.webp', 'Tersedia', 34.00, 590, NULL),
(3, 1, 'STK003', 'Garlic Butter Chicken Steak', '150 g chicken breast matang, kentang 120 g, sayuran 80 g, garlic butter sauce', 41000, 'uploads/products/STK003.webp', 'Tersedia', 42.00, 565, NULL),
(4, 1, 'STK004', 'Teriyaki Beef Steak', '130 g lean beef matang, nasi 120 g, sayuran 80 g, teriyaki glaze', 49000, 'uploads/products/STK004.webp', 'Tersedia', 33.00, 610, NULL),
(5, 2, 'SAL001', 'Chicken Avocado Salad', '120 g chicken matang, avocado 50 g, mixed greens 100 g, dressing', 35000, 'uploads/products/SAL001.webp', 'Tersedia', 38.00, 390, NULL),
(6, 2, 'SAL002', 'Tuna Egg Salad', 'tuna 100 g, 1 telur, mixed greens 100 g, dressing', 34000, 'uploads/products/SAL002.webp', 'Tersedia', 32.00, 350, NULL),
(7, 2, 'SAL003', 'Beef Garden Salad', '100 g lean beef matang, mixed greens 120 g, tomat, dressing', 39000, 'uploads/products/SAL003.webp', 'Tersedia', 29.00, 410, NULL),
(8, 2, 'SAL004', 'Grilled Chicken Caesar Salad', '120 g chicken matang, romaine 100 g, parmesan, croutons, Caesar dressing', 36000, 'uploads/products/SAL004.webp', 'Tersedia', 39.00, 440, NULL),
(9, 3, 'BUR001', 'Grilled Chicken Burrito', 'tortilla 10 inci, 100 g chicken matang, nasi 70 g, sayuran, salsa', 32000, 'uploads/products/BUR001.webp', 'Tersedia', 32.00, 520, NULL),
(10, 3, 'BUR002', 'Mexican Beef Burrito', 'tortilla 10 inci, 100 g beef matang, black beans 50 g, sayuran, salsa', 37000, 'uploads/products/BUR002.webp', 'Tersedia', 28.00, 570, NULL),
(11, 3, 'BUR003', 'Chicken Egg Burrito', 'tortilla 10 inci, 90 g chicken matang, 1 telur, keju 15 g, sayuran', 34000, 'uploads/products/BUR003.webp', 'Tersedia', 32.00, 560, NULL),
(12, 3, 'BUR004', 'Beef & Black Bean Burrito', 'tortilla 10 inci, 90 g beef matang, black beans 60 g, sayuran', 37000, 'uploads/products/BUR004.webp', 'Tersedia', 27.00, 575, NULL),
(13, 4, 'RIC001', 'Chicken Teriyaki Bowl', 'nasi 150 g, 120 g chicken matang, sayuran 70 g, teriyaki sauce', 32000, 'uploads/products/RIC001.webp', 'Tersedia', 36.00, 560, NULL),
(14, 4, 'RIC002', 'Beef Black Pepper Bowl', 'nasi 150 g, 100 g beef matang, sayuran 70 g, black pepper sauce', 39000, 'uploads/products/RIC002.webp', 'Tersedia', 29.00, 590, NULL),
(15, 4, 'RIC003', 'Korean Gochujang Chicken Bowl', 'nasi 150 g, 120 g chicken matang, sayuran 70 g, gochujang sauce', 34000, 'uploads/products/RIC003.webp', 'Tersedia', 36.00, 590, NULL),
(16, 4, 'RIC004', 'Chicken Sambal Matah Bowl', 'nasi 150 g, 120 g chicken matang, sambal matah, sayuran', 33000, 'uploads/products/RIC004.webp', 'Tersedia', 36.00, 550, NULL),
(17, 5, 'JUI001', 'Fresh Orange Juice', '250 ml, jeruk segar, air/es bila diperlukan, tanpa pemanis tambahan', 18000, 'uploads/products/JUI001.webp', 'Tersedia', 2.00, 115, 0.00),
(18, 5, 'JUI002', 'Watermelon Juice', '250 ml, semangka segar, air/es bila diperlukan, tanpa pemanis tambahan', 15000, 'uploads/products/JUI002.webp', 'Tersedia', 1.00, 80, 0.00),
(19, 5, 'JUI003', 'Pineapple Juice', '250 ml, nanas segar, air/es bila diperlukan, tanpa pemanis tambahan', 17000, 'uploads/products/JUI003.webp', 'Tersedia', 1.00, 105, 0.00),
(20, 5, 'JUI004', 'Pink Guava Juice', '250 ml, jambu merah segar, air/es bila diperlukan, tanpa pemanis tambahan', 17000, 'uploads/products/JUI004.webp', 'Tersedia', 2.00, 110, 0.00),
(21, 6, 'SMO001', 'Banana Peanut Butter Protein', '300 ml, pisang, peanut butter, susu plain tanpa gula tambahan, whey protein tanpa gula tambahan', 25000, 'uploads/products/SMO001.webp', 'Tersedia', 25.00, 310, 0.00),
(22, 6, 'SMO002', 'Strawberry Greek Yogurt', '300 ml, stroberi, Greek yogurt plain, susu plain tanpa gula tambahan', 23000, 'uploads/products/SMO002.webp', 'Tersedia', 15.00, 210, 0.00),
(23, 6, 'SMO003', 'Mango Greek Yogurt', '300 ml, mangga, Greek yogurt plain, susu plain tanpa gula tambahan', 23000, 'uploads/products/SMO003.webp', 'Tersedia', 14.00, 225, 0.00),
(24, 6, 'SMO004', 'Chocolate Banana Protein', '300 ml, pisang, cocoa tanpa gula, susu plain, whey protein tanpa gula tambahan', 26000, 'uploads/products/SMO004.webp', 'Tersedia', 25.00, 320, 0.00),
(25, 7, 'REF001', 'Lemon Mint Refresher', '300 ml, lemon, mint, sparkling water, tanpa pemanis tambahan', 16000, 'uploads/products/REF001.webp', 'Tersedia', 0.00, 25, 0.00),
(26, 7, 'REF002', 'Lychee Lime Refresher', '300 ml, buah lychee, lime, sparkling water, tanpa pemanis tambahan', 18000, 'uploads/products/REF002.webp', 'Tersedia', 0.00, 65, 0.00),
(27, 7, 'REF003', 'Strawberry Citrus Refresher', '300 ml, stroberi, citrus, sparkling water, tanpa pemanis tambahan', 18000, 'uploads/products/REF003.webp', 'Tersedia', 0.00, 45, 0.00),
(28, 7, 'REF004', 'Cucumber Mint Refresher', '300 ml, mentimun, mint, lime, sparkling water, tanpa pemanis tambahan', 16000, 'uploads/products/REF004.webp', 'Tersedia', 0.00, 20, 0.00);

INSERT INTO `labels` (`id`, `name`) VALUES
(1, 'Signature'),
(2, 'Chef Pick'),
(3, 'Spicy'),
(4, 'Fresh Pressed');

INSERT INTO `product_labels` (`product_id`, `label_id`) VALUES
(1, 1), (2, 2), (5, 1), (9, 2), (13, 1), (15, 3), (16, 3), (17, 4), (18, 4), (19, 4), (20, 4), (21, 1), (24, 2);
