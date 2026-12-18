-- ============================================================
--  POS SYSTEM - DATABASE SCHEMA & SEED DATA
-- ============================================================
--  Compatible with the CodeIgniter 4 Models & Controllers in
--  d:\bc\laragon\www\POS_SYSTEM\app
--
--  Seeded Cashier Login Credentials (all users):
--    Password : password123
--    Usernames: jmulenga, mbanda, pphiri, gzulu, dtembo, cashier
-- ============================================================

CREATE DATABASE IF NOT EXISTS `pos_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `pos_system`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `cart`;
DROP TABLE IF EXISTS `receipt`;
DROP TABLE IF EXISTS `paymenttransactions`;
DROP TABLE IF EXISTS `payment`;
DROP TABLE IF EXISTS `sale_item`;
DROP TABLE IF EXISTS `sale`;
DROP TABLE IF EXISTS `customer`;
DROP TABLE IF EXISTS `product`;
DROP TABLE IF EXISTS `category`;
DROP TABLE IF EXISTS `user`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. TABLE DEFINITIONS (10 tables)
-- ------------------------------------------------------------

CREATE TABLE `user` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `firstname` VARCHAR(100) NOT NULL,
  `lastname` VARCHAR(100) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) NULL,
  `role` VARCHAR(50) NOT NULL DEFAULT 'cashier',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uniq_user_username` (`username`),
  UNIQUE KEY `uniq_user_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `category` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by_user_id` INT UNSIGNED NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uniq_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `product` (
  `product_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_name` VARCHAR(150) NOT NULL,
  `barcode` VARCHAR(100) NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `category_id` INT UNSIGNED NOT NULL,
  `created_by_user_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  INDEX `idx_product_category` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customer` (
  `customer_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `firstname` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) NULL,
  `email` VARCHAR(150) NULL,
  PRIMARY KEY (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `sale` (
  `sale_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_number` VARCHAR(50) NULL,
  `customer_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `sale_date` DATE NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  `handled_by_user` VARCHAR(100) NULL,
  PRIMARY KEY (`sale_id`),
  INDEX `idx_sale_date` (`sale_date`),
  INDEX `idx_sale_status` (`status`),
  INDEX `idx_sale_handled_by` (`handled_by_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `sale_item` (
  `sale_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `Date` DATE NULL,
  `created_by_user` VARCHAR(100) NULL,
  `created_by_user_id` INT UNSIGNED NULL,
  PRIMARY KEY (`sale_item_id`),
  INDEX `idx_sale_item_sale` (`sale_id`),
  INDEX `idx_sale_item_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `payment` (
  `payment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` VARCHAR(50) NOT NULL,
  `payment_status` VARCHAR(30) NOT NULL DEFAULT 'SUCCESS',
  `processed_by_user_id` INT UNSIGNED NULL,
  `payment_date` DATE NOT NULL,
  PRIMARY KEY (`payment_id`),
  INDEX `idx_payment_sale` (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `paymenttransactions` (
  `transaction_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` INT UNSIGNED NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `transaction_status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  `gateway_reference` VARCHAR(150) NOT NULL,
  `amount_attempted` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `unique_gateway_ref` (`gateway_reference`),
  INDEX `idx_pt_sale` (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `receipt` (
  `receipt_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` INT UNSIGNED NOT NULL,
  `receipt_number` VARCHAR(100) NOT NULL,
  `generated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `handeled_by_user` VARCHAR(100) NULL,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`receipt_id`),
  INDEX `idx_receipt_sale` (`sale_id`),
  INDEX `idx_receipt_number` (`receipt_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `cart` (
  `cart_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `category_id` INT UNSIGNED NULL,
  `category_name` VARCHAR(100) NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `qty` INT NOT NULL DEFAULT 1,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `customer_id` INT UNSIGNED NULL,
  `customer_name` VARCHAR(150) NULL,
  `created_by_user_name` VARCHAR(100) NULL,
  `created_by_user_id` INT UNSIGNED NULL,
  PRIMARY KEY (`cart_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- 2. SEED USERS / CASHIERS (6)
--    Password for all seeded users: password123
-- ------------------------------------------------------------

INSERT INTO `user` (`firstname`, `lastname`, `username`, `password`, `email`, `phone`, `role`) VALUES
('John',    'Mulenga', 'jmulenga', '$2y$10$lqOqW9RSw6fnGOshT5HZJukHJ4M8VZcVu8PXDJixv4sERF3qohk4a', 'john.mulenga@pos.com', '+260971100001', 'cashier'),
('Mary',    'Banda',   'mbanda',   '$2y$10$lqOqW9RSw6fnGOshT5HZJukHJ4M8VZcVu8PXDJixv4sERF3qohk4a', 'mary.banda@pos.com',   '+260971100002', 'cashier'),
('Peter',   'Phiri',   'pphiri',   '$2y$10$lqOqW9RSw6fnGOshT5HZJukHJ4M8VZcVu8PXDJixv4sERF3qohk4a', 'peter.phiri@pos.com',  '+260971100003', 'cashier'),
('Grace',   'Zulu',    'gzulu',    '$2y$10$lqOqW9RSw6fnGOshT5HZJukHJ4M8VZcVu8PXDJixv4sERF3qohk4a', 'grace.zulu@pos.com',   '+260971100004', 'cashier'),
('David',   'Tembo',   'dtembo',   '$2y$10$lqOqW9RSw6fnGOshT5HZJukHJ4M8VZcVu8PXDJixv4sERF3qohk4a', 'david.tembo@pos.com',  '+260971100005', 'cashier'),
('Demo',    'Cashier', 'cashier',  '$2y$10$lqOqW9RSw6fnGOshT5HZJukHJ4M8VZcVu8PXDJixv4sERF3qohk4a', 'cashier@pos.com',      '+260971100006', 'cashier');

-- ------------------------------------------------------------
-- 3. SEED CATEGORIES (8)
-- ------------------------------------------------------------

INSERT INTO `category` (`category_name`, `created_at`, `created_by_user_id`) VALUES
('Beverages',     NOW(), 1),
('Snacks',        NOW(), 1),
('Bakery',        NOW(), 1),
('Household',     NOW(), 1),
('Personal Care', NOW(), 1),
('Dairy',         NOW(), 1),
('Frozen Foods',  NOW(), 1),
('Grains',        NOW(), 1);

-- ------------------------------------------------------------
-- 4. SEED PRODUCTS (60)
--    Includes low-stock (< 10) and out-of-stock (0) items
-- ------------------------------------------------------------

INSERT INTO `product` (`product_name`, `barcode`, `price`, `stock_quantity`, `category_id`, `created_by_user_id`) VALUES
-- Beverages (category 1: IDs 1..10)
('Coca Cola 500ml',           '260000000101',  18.00,  50, 1, 1),
('Fanta Orange 500ml',        '260000000102',  18.00,  45, 1, 1),
('Sprite 500ml',              '260000000103',  18.00,   8, 1, 1),
('Mineral Water 1L',          '260000000104',  10.00, 100, 1, 1),
('Orange Juice 1L',           '260000000105',  45.00,  30, 1, 1),
('Apple Juice 1L',            '260000000106',  45.00,   5, 1, 1),
('Black Tea 100g',            '260000000107',  25.00,  60, 1, 1),
('Instant Coffee 200g',       '260000000108',  65.00,  40, 1, 1),
('Energy Drink 250ml',        '260000000109',  25.00,   0, 1, 1),
('Ginger Ale 500ml',          '260000000110',  20.00,  12, 1, 1),
-- Snacks (category 2: IDs 11..18)
('Potato Chips 150g',         '260000000201',  22.00,  55, 2, 1),
('Popcorn 100g',              '260000000202',  15.00,   7, 2, 1),
('Mixed Nuts 200g',           '260000000203',  55.00,  25, 2, 1),
('Butter Biscuits 250g',      '260000000204',  28.00,  65, 2, 1),
('Milk Chocolate 100g',       '260000000205',  20.00,  90, 2, 1),
('Candy Mix 250g',            '260000000206',  12.00,   3, 2, 1),
('Pretzels 150g',             '260000000207',  18.00,  35, 2, 1),
('Cheese Crackers 200g',      '260000000208',  25.00,  70, 2, 1),
-- Bakery (category 3: IDs 19..26)
('White Bread Loaf',          '260000000301',  15.00,  80, 3, 1),
('Whole Wheat Bread',         '260000000302',  18.00,   6, 3, 1),
('Blueberry Muffin',          '260000000303',  12.00,  48, 3, 1),
('Butter Croissant',          '260000000304',  15.00,  32, 3, 1),
('Plain Bagel',               '260000000305',  10.00,  15, 3, 1),
('Chocolate Cake Slice',      '260000000306',  25.00,  58, 3, 1),
('Glazed Doughnut',           '260000000307',   8.00,  95, 3, 1),
('Apple Pie',                 '260000000308',  45.00,   0, 3, 1),
-- Household (category 4: IDs 27..34)
('Laundry Soap 500g',         '260000000401',  30.00,  66, 4, 1),
('Dish Detergent 750ml',      '260000000402',  28.00,  38, 4, 1),
('Bleach 1L',                 '260000000403',  20.00,   5, 4, 1),
('Cleaning Sponge x3',        '260000000404',  15.00,  73, 4, 1),
('Trash Bags 30pc',           '260000000405',  35.00,  27, 4, 1),
('Paper Towels x4',           '260000000406',  40.00,  88, 4, 1),
('Toilet Paper x12',          '260000000407',  60.00,  52, 4, 1),
('Dish Soap 500ml',           '260000000408',  22.00,  19, 4, 1),
-- Personal Care (category 5: IDs 35..42)
('Shampoo 350ml',             '260000000501',  55.00,  33, 5, 1),
('Conditioner 350ml',         '260000000502',  55.00,   8, 5, 1),
('Toothpaste 150g',           '260000000503',  18.00,  77, 5, 1),
('Toothbrush x2',             '260000000504',  20.00,  21, 5, 1),
('Deodorant 150ml',           '260000000505',  35.00,  54, 5, 1),
('Body Lotion 500ml',         '260000000506',  48.00,  69, 5, 1),
('Bath Soap 3pc',             '260000000507',  25.00,  36, 5, 1),
('Hand Sanitizer 250ml',      '260000000508',  28.00,  82, 5, 1),
-- Dairy (category 6: IDs 43..48)
('Fresh Milk 1L',             '260000000601',  25.00,  91, 6, 1),
('Cheddar Cheese 250g',       '260000000602',  65.00,  26, 6, 1),
('Plain Yogurt 500g',         '260000000603',  35.00,  59, 6, 1),
('Butter 500g',               '260000000604',  55.00,   4, 6, 1),
('Cooking Cream 250ml',       '260000000605',  30.00,  71, 6, 1),
('Condensed Milk 397g',       '260000000606',  22.00,  84, 6, 1),
-- Frozen Foods (category 7: IDs 49..54)
('Frozen Pizza',              '260000000701',  75.00,  56, 7, 1),
('Mixed Veggies 500g',        '260000000702',  30.00,  11, 7, 1),
('Frozen Fries 1kg',          '260000000703',  35.00,   7, 7, 1),
('Vanilla Ice Cream 1L',      '260000000704',  55.00,  93, 7, 1),
('Frozen Fish Fillets 500g',  '260000000705',  85.00,  49, 7, 1),
('Frozen Chicken 1kg',        '260000000706',  95.00,  18, 7, 1),
-- Grains (category 8: IDs 55..60)
('White Rice 5kg',            '260000000801', 120.00,  23, 8, 1),
('Wheat Flour 2kg',           '260000000802',  45.00,  86, 8, 1),
('White Sugar 2kg',           '260000000803',  55.00,  34, 8, 1),
('Spaghetti 500g',            '260000000804',  20.00,  57, 8, 1),
('Rolled Oats 1kg',           '260000000805',  50.00,   9, 8, 1),
('Cornmeal 2kg',              '260000000806',  40.00,  98, 8, 1);

-- ------------------------------------------------------------
-- 5. SEED CUSTOMERS (20)
-- ------------------------------------------------------------

INSERT INTO `customer` (`firstname`, `phone`, `email`) VALUES
('Alice',     '+260971000001', 'alice.banda@gmail.com'),
('Brian',     '+260971000002', 'brian.chanda@gmail.com'),
('Charity',   '+260971000003', 'charity.daka@gmail.com'),
('Daniel',    '+260971000004', 'daniel.phiri@gmail.com'),
('Esther',    '+260971000005', 'esther.zulu@gmail.com'),
('Frank',     '+260971000006', 'frank.mwansa@gmail.com'),
('Grace',     '+260971000007', 'grace.tembo@gmail.com'),
('Henry',     '+260971000008', 'henry.mulenga@gmail.com'),
('Irene',     '+260971000009', 'irene.musonda@gmail.com'),
('James',     '+260971000010', 'james.mwale@gmail.com'),
('Joyce',     '+260971000011', 'joyce.nkhoma@gmail.com'),
('Kelvin',    '+260971000012', 'kelvin.sakala@gmail.com'),
('Linda',     '+260971000013', 'linda.mumba@gmail.com'),
('Moses',     '+260971000014', 'moses.lungu@gmail.com'),
('Nancy',     '+260971000015', 'nancy.banda@gmail.com'),
('Oscar',     '+260971000016', 'oscar.chileshe@gmail.com'),
('Patricia',  '+260971000017', 'patricia.mwamba@gmail.com'),
('Rachel',    '+260971000019', 'rachel.phiri@gmail.com'),
('Samuel',    '+260971000020', 'samuel.zulu@gmail.com'),
('Victor',    '+260971000022', 'victor.kunda@gmail.com');

-- ------------------------------------------------------------
-- 6. SEED SALES (18)
--    14 PAID (4 dated today), 2 OPEN, 2 CANCELLED
-- ------------------------------------------------------------

INSERT INTO `sale` (`sale_number`, `customer_id`, `user_id`, `sale_date`, `total_amount`, `status`, `handled_by_user`) VALUES
('1',   1, 1, CURDATE(),                           51.00,  'PAID',      'jmulenga'),
('2',   2, 2, CURDATE(),                          114.00,  'PAID',      'mbanda'),
('3',   3, 3, CURDATE(),                          175.00,  'PAID',      'pphiri'),
('4',   4, 6, CURDATE(),                           95.00,  'PAID',      'cashier'),
('5',   5, 1, CURDATE(),                          115.00,  'OPEN',      'jmulenga'),
('6',   6, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 90.00,  'OPEN',      'gzulu'),
('7',   7, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY),135.00,  'PAID',      'mbanda'),
('8',   8, 5, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 91.00,  'PAID',      'dtembo'),
('9',   9, 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY),65.00,  'CANCELLED', 'pphiri'),
('10', 10, 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY),125.00, 'PAID',      'jmulenga'),
('11', 11, 6, DATE_SUB(CURDATE(), INTERVAL 21 DAY), 91.00, 'PAID',      'cashier'),
('12', 12, 4, DATE_SUB(CURDATE(), INTERVAL 32 DAY),111.00, 'PAID',      'gzulu'),
('13', 13, 2, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 79.00, 'PAID',      'mbanda'),
('14', 14, 5, DATE_SUB(CURDATE(), INTERVAL 48 DAY), 40.00, 'CANCELLED', 'dtembo'),
('15', 15, 3, DATE_SUB(CURDATE(), INTERVAL 55 DAY),125.00, 'PAID',      'pphiri'),
('16', 16, 1, DATE_SUB(CURDATE(), INTERVAL 65 DAY), 63.00, 'PAID',      'jmulenga'),
('17', 17, 6, DATE_SUB(CURDATE(), INTERVAL 75 DAY), 94.00, 'PAID',      'cashier'),
('18', 18, 4, DATE_SUB(CURDATE(), INTERVAL 85 DAY), 96.00, 'PAID',      'gzulu');

-- ------------------------------------------------------------
-- 7. SEED SALE ITEMS (35 rows across all 18 sales)
-- ------------------------------------------------------------

INSERT INTO `sale_item` (`sale_id`, `product_id`, `quantity`, `unit_price`, `subtotal`, `Date`, `created_by_user`, `created_by_user_id`) VALUES
-- Sale 1 (51.00)
( 1,  1, 2,  18.00,  36.00, CURDATE(),                            'jmulenga', 1),
( 1, 19, 1,  15.00,  15.00, CURDATE(),                            'jmulenga', 1),
-- Sale 2 (114.00)
( 2,  5, 1,  45.00,  45.00, CURDATE(),                            'mbanda',   2),
( 2, 11, 2,  22.00,  44.00, CURDATE(),                            'mbanda',   2),
( 2, 43, 1,  25.00,  25.00, CURDATE(),                            'mbanda',   2),
-- Sale 3 (175.00)
( 3, 55, 1, 120.00, 120.00, CURDATE(),                            'pphiri',   3),
( 3, 57, 1,  55.00,  55.00, CURDATE(),                            'pphiri',   3),
-- Sale 4 (95.00)
( 4, 49, 1,  75.00,  75.00, CURDATE(),                            'cashier',  6),
( 4,  4, 2,  10.00,  20.00, CURDATE(),                            'cashier',  6),
-- Sale 5 (115.00)
( 5,  8, 1,  65.00,  65.00, CURDATE(),                            'jmulenga', 1),
( 5, 24, 2,  25.00,  50.00, CURDATE(),                            'jmulenga', 1),
-- Sale 6 (90.00)
( 6, 33, 1,  60.00,  60.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  'gzulu',    4),
( 6, 27, 1,  30.00,  30.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  'gzulu',    4),
-- Sale 7 (135.00)
( 7, 54, 1,  95.00,  95.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  'mbanda',   2),
( 7, 58, 2,  20.00,  40.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  'mbanda',   2),
-- Sale 8 (91.00)
( 8, 35, 1,  55.00,  55.00, DATE_SUB(CURDATE(), INTERVAL 7 DAY),  'dtembo',   5),
( 8, 37, 2,  18.00,  36.00, DATE_SUB(CURDATE(), INTERVAL 7 DAY),  'dtembo',   5),
-- Sale 9 (65.00)
( 9, 44, 1,  65.00,  65.00, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'pphiri',   3),
-- Sale 10 (125.00)
(10, 53, 1,  85.00,  85.00, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'jmulenga', 1),
(10, 60, 1,  40.00,  40.00, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'jmulenga', 1),
-- Sale 11 (91.00)
(11, 13, 1,  55.00,  55.00, DATE_SUB(CURDATE(), INTERVAL 21 DAY), 'cashier',  6),
(11,  2, 2,  18.00,  36.00, DATE_SUB(CURDATE(), INTERVAL 21 DAY), 'cashier',  6),
-- Sale 12 (111.00)
(12, 40, 1,  48.00,  48.00, DATE_SUB(CURDATE(), INTERVAL 32 DAY), 'gzulu',    4),
(12, 39, 1,  35.00,  35.00, DATE_SUB(CURDATE(), INTERVAL 32 DAY), 'gzulu',    4),
(12, 42, 1,  28.00,  28.00, DATE_SUB(CURDATE(), INTERVAL 32 DAY), 'gzulu',    4),
-- Sale 13 (79.00)
(13, 52, 1,  55.00,  55.00, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'mbanda',   2),
(13, 21, 2,  12.00,  24.00, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'mbanda',   2),
-- Sale 14 (40.00)
(14, 32, 1,  40.00,  40.00, DATE_SUB(CURDATE(), INTERVAL 48 DAY), 'dtembo',   5),
-- Sale 15 (125.00)
(15, 56, 2,  45.00,  90.00, DATE_SUB(CURDATE(), INTERVAL 55 DAY), 'pphiri',   3),
(15, 45, 1,  35.00,  35.00, DATE_SUB(CURDATE(), INTERVAL 55 DAY), 'pphiri',   3),
-- Sale 16 (63.00)
(16, 28, 1,  28.00,  28.00, DATE_SUB(CURDATE(), INTERVAL 65 DAY), 'jmulenga', 1),
(16, 31, 1,  35.00,  35.00, DATE_SUB(CURDATE(), INTERVAL 65 DAY), 'jmulenga', 1),
-- Sale 17 (94.00)
(17,  7, 2,  25.00,  50.00, DATE_SUB(CURDATE(), INTERVAL 75 DAY), 'cashier',  6),
(17, 48, 2,  22.00,  44.00, DATE_SUB(CURDATE(), INTERVAL 75 DAY), 'cashier',  6),
-- Sale 18 (96.00)
(18, 14, 2,  28.00,  56.00, DATE_SUB(CURDATE(), INTERVAL 85 DAY), 'gzulu',    4),
(18, 15, 2,  20.00,  40.00, DATE_SUB(CURDATE(), INTERVAL 85 DAY), 'gzulu',    4);

-- ------------------------------------------------------------
-- 8. SEED PAYMENTS (14 - one for each PAID sale)
-- ------------------------------------------------------------

INSERT INTO `payment` (`sale_id`, `amount`, `payment_method`, `payment_status`, `processed_by_user_id`, `payment_date`) VALUES
( 1,  51.00, 'cash',          'SUCCESS', 1, CURDATE()),
( 2, 114.00, 'card',          'SUCCESS', 2, CURDATE()),
( 3, 175.00, 'mobileMoney',   'SUCCESS', 3, CURDATE()),
( 4,  95.00, 'bank_transfer', 'SUCCESS', 6, CURDATE()),
( 7, 135.00, 'cash',          'SUCCESS', 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
( 8,  91.00, 'mobileMoney',   'SUCCESS', 5, DATE_SUB(CURDATE(), INTERVAL 7 DAY)),
(10, 125.00, 'card',          'SUCCESS', 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY)),
(11,  91.00, 'cash',          'SUCCESS', 6, DATE_SUB(CURDATE(), INTERVAL 21 DAY)),
(12, 111.00, 'mobileMoney',   'SUCCESS', 4, DATE_SUB(CURDATE(), INTERVAL 32 DAY)),
(13,  79.00, 'cash',          'SUCCESS', 2, DATE_SUB(CURDATE(), INTERVAL 40 DAY)),
(15, 125.00, 'bank_transfer', 'SUCCESS', 3, DATE_SUB(CURDATE(), INTERVAL 55 DAY)),
(16,  63.00, 'card',          'SUCCESS', 1, DATE_SUB(CURDATE(), INTERVAL 65 DAY)),
(17,  94.00, 'cash',          'SUCCESS', 6, DATE_SUB(CURDATE(), INTERVAL 75 DAY)),
(18,  96.00, 'mobileMoney',   'SUCCESS', 4, DATE_SUB(CURDATE(), INTERVAL 85 DAY));

-- ------------------------------------------------------------
-- 9. SEED PAYMENT TRANSACTIONS (14 - matching PAID sales)
-- ------------------------------------------------------------

INSERT INTO `paymenttransactions` (`sale_id`, `payment_method`, `transaction_status`, `gateway_reference`, `amount_attempted`, `created_at`) VALUES
( 1, 'cash',          'SUCCESS', 'GW-SEED-0001',  51.00, NOW()),
( 2, 'card',          'SUCCESS', 'GW-SEED-0002', 114.00, NOW()),
( 3, 'mobileMoney',   'SUCCESS', 'GW-SEED-0003', 175.00, NOW()),
( 4, 'bank_transfer', 'SUCCESS', 'GW-SEED-0004',  95.00, NOW()),
( 7, 'cash',          'SUCCESS', 'GW-SEED-0007', 135.00, DATE_SUB(NOW(), INTERVAL 3 DAY)),
( 8, 'mobileMoney',   'SUCCESS', 'GW-SEED-0008',  91.00, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(10, 'card',          'SUCCESS', 'GW-SEED-0010', 125.00, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(11, 'cash',          'SUCCESS', 'GW-SEED-0011',  91.00, DATE_SUB(NOW(), INTERVAL 21 DAY)),
(12, 'mobileMoney',   'SUCCESS', 'GW-SEED-0012', 111.00, DATE_SUB(NOW(), INTERVAL 32 DAY)),
(13, 'cash',          'SUCCESS', 'GW-SEED-0013',  79.00, DATE_SUB(NOW(), INTERVAL 40 DAY)),
(15, 'bank_transfer', 'SUCCESS', 'GW-SEED-0015', 125.00, DATE_SUB(NOW(), INTERVAL 55 DAY)),
(16, 'card',          'SUCCESS', 'GW-SEED-0016',  63.00, DATE_SUB(NOW(), INTERVAL 65 DAY)),
(17, 'cash',          'SUCCESS', 'GW-SEED-0017',  94.00, DATE_SUB(NOW(), INTERVAL 75 DAY)),
(18, 'mobileMoney',   'SUCCESS', 'GW-SEED-0018',  96.00, DATE_SUB(NOW(), INTERVAL 85 DAY));

-- ------------------------------------------------------------
-- 10. SEED RECEIPTS (14 - matching PAID sales)
-- ------------------------------------------------------------

INSERT INTO `receipt` (`sale_id`, `receipt_number`, `generated_at`, `handeled_by_user`, `total_amount`) VALUES
( 1, CONCAT('SL-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-1'),                             NOW(),                              'jmulenga',  51.00),
( 2, CONCAT('SL-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-2'),                             NOW(),                              'mbanda',   114.00),
( 3, CONCAT('SL-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-3'),                             NOW(),                              'pphiri',   175.00),
( 4, CONCAT('SL-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-4'),                             NOW(),                              'cashier',   95.00),
( 7, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY),  '%Y%m%d'), '-7'),  DATE_SUB(NOW(), INTERVAL 3 DAY),    'mbanda',   135.00),
( 8, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 7 DAY),  '%Y%m%d'), '-8'),  DATE_SUB(NOW(), INTERVAL 7 DAY),    'dtembo',    91.00),
(10, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 14 DAY), '%Y%m%d'), '-10'), DATE_SUB(NOW(), INTERVAL 14 DAY),   'jmulenga', 125.00),
(11, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 21 DAY), '%Y%m%d'), '-11'), DATE_SUB(NOW(), INTERVAL 21 DAY),   'cashier',   91.00),
(12, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 32 DAY), '%Y%m%d'), '-12'), DATE_SUB(NOW(), INTERVAL 32 DAY),   'gzulu',    111.00),
(13, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 40 DAY), '%Y%m%d'), '-13'), DATE_SUB(NOW(), INTERVAL 40 DAY),   'mbanda',    79.00),
(15, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 55 DAY), '%Y%m%d'), '-15'), DATE_SUB(NOW(), INTERVAL 55 DAY),   'pphiri',   125.00),
(16, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 65 DAY), '%Y%m%d'), '-16'), DATE_SUB(NOW(), INTERVAL 65 DAY),   'jmulenga',  63.00),
(17, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 75 DAY), '%Y%m%d'), '-17'), DATE_SUB(NOW(), INTERVAL 75 DAY),   'cashier',   94.00),
(18, CONCAT('SL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 85 DAY), '%Y%m%d'), '-18'), DATE_SUB(NOW(), INTERVAL 85 DAY),   'gzulu',     96.00);
