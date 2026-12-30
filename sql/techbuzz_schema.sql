-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 08:37 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `techbuzz`
--

-- --------------------------------------------------------

--
-- Table structure for table `account_registration_logs`
--

CREATE TABLE `account_registration_logs` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `ip_address` varchar(64) NOT NULL,
  `device_fingerprint` varchar(128) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `account_registration_logs`
--

INSERT INTO `account_registration_logs` (`id`, `customer_id`, `ip_address`, `device_fingerprint`, `email`, `created_at`) VALUES
(1, 1, '::1', '4cb86e0c1a2c4ce5dc7', 'havencharlespapasin@gmail.com', '2026-12-30 10:36:29');

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(150) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `email`, `created_at`) VALUES
(2, 'admin', '$2y$10$mkkvtPM7JarCgCcACe.T0e8bH6RfEJ.IWOfEPHoMx8bcOO5gwrfCa', 'admin@techbuzz.ph', '2026-12-30 10:08:16');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`) VALUES
(1, 'Smartphones', 'smartphones', 'Flagship and mid-range 5G smartphones with official Philippine warranty.', '2026-12-29 22:25:34'),
(2, 'Laptops', 'laptops', 'Ultrabooks, creator workstations, and gaming laptops for work and play.', '2026-12-29 22:25:34'),
(3, 'Accessories', 'accessories', 'GaN chargers, mechanical keyboards, wireless audio, and MagSafe gear.', '2026-12-29 22:25:34');

-- --------------------------------------------------------

--
-- Table structure for table `customer_addresses`
--

CREATE TABLE `customer_addresses` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `label` varchar(60) NOT NULL DEFAULT 'Home',
  `recipient_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address_line` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_addresses`
--

INSERT INTO `customer_addresses` (`id`, `customer_id`, `label`, `recipient_name`, `phone`, `address_line`, `city`, `province`, `postal_code`, `latitude`, `longitude`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 1, 'Home', 'Haven Charles Papasin', '09227786123', 'Blk 1 Lot 1, Paseo Toby Ronald', 'Mandaue City', 'Cebu', '6014', 10.3704674, 123.9343717, 1, '2026-12-30 12:27:37', '2026-12-30 12:27:37');

-- --------------------------------------------------------

--
-- Table structure for table `customer_users`
--

CREATE TABLE `customer_users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `moderation_status` enum('active','warned','banned') NOT NULL DEFAULT 'active',
  `moderation_reason` text DEFAULT NULL,
  `moderation_date` datetime DEFAULT NULL,
  `warning_acknowledged` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_users`
--

INSERT INTO `customer_users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `is_active`, `created_at`, `updated_at`, `moderation_status`, `moderation_reason`, `moderation_date`, `warning_acknowledged`) VALUES
(1, 'Haven Charles Papasin', 'havencharlespapasin@gmail.com', '09227786123', '$2y$10$/CuhP0PKfUISCoFuASRCBupPETq1XuZ4T0nLvzU8vNi3iKu3xcNS6', 1, '2026-12-30 10:36:29', '2026-12-30 10:36:29', 'active', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `delivery_address` text NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `payment_method` enum('Cash on Delivery','E-Wallet','Bank Transfer') NOT NULL,
  `order_notes` text DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_distance_km` decimal(6,2) DEFAULT NULL,
  `shipping_carrier` varchar(50) NOT NULL DEFAULT 'J&T Express',
  `shipping_warehouse` varchar(255) DEFAULT NULL,
  `shipping_free` tinyint(1) NOT NULL DEFAULT 0,
  `voucher_code` varchar(50) DEFAULT NULL,
  `voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `discount_type` varchar(20) DEFAULT NULL,
  `discount_value` decimal(10,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_voucher_code` varchar(50) DEFAULT NULL,
  `shipping_voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `payment_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `status` enum('Pending','Confirmed','Preparing','Shipped','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `stock_restored` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `customer_id`, `customer_name`, `customer_email`, `customer_phone`, `delivery_address`, `latitude`, `longitude`, `payment_method`, `order_notes`, `subtotal`, `shipping_fee`, `shipping_distance_km`, `shipping_carrier`, `shipping_warehouse`, `shipping_free`, `voucher_code`, `voucher_id`, `discount_type`, `discount_value`, `discount_amount`, `shipping_voucher_code`, `shipping_voucher_id`, `payment_fee`, `total`, `status`, `stock_restored`, `created_at`, `updated_at`) VALUES
(1, 'TB-20261230-7127', 1, 'Haven Charles Papasin', 'havencharlespapasin@gmail.com', '09227786123', 'Blk 1 Lot 1, Paseo Toby Ronald, Mandaue City, Cebu, 6014', NULL, NULL, 'Cash on Delivery', 'testing', 30000.00, 0.00, NULL, 'J&T Express', NULL, 0, NULL, NULL, NULL, NULL, 0.00, NULL, NULL, 0.00, 30000.00, 'Pending', 0, '2026-12-30 12:48:45', '2026-12-30 12:48:45'),
(2, 'TB-20261230-4768', 1, 'Haven Charles Papasin', 'havencharlespapasin@gmail.com', '09227786123', 'Blk 1 Lot 1, Paseo Toby Ronald, Mandaue City, Cebu, 6014', NULL, NULL, 'Cash on Delivery', NULL, 145990.00, 0.00, NULL, 'J&T Express', 'Almiya Haven Hub, Pasabungan, Mandaue City, Cebu', 1, NULL, NULL, NULL, NULL, 0.00, NULL, NULL, 0.00, 145990.00, 'Pending', 0, '2026-12-30 15:27:11', '2026-12-30 15:27:11');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(200) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `line_total`) VALUES
(1, 1, 2, 'Razor Blade 15', 30000.00, 1, 30000.00),
(2, 2, 3, 'Iphone 18 Pro Max Burgundy', 145990.00, 1, 145990.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `sale_start` datetime DEFAULT NULL,
  `sale_end` datetime DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `category_id` int(11) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `slug`, `description`, `price`, `sale_price`, `sale_start`, `sale_end`, `stock_quantity`, `category_id`, `image_url`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Macbook Pro M1', 'macbook-pro-m1', 'Macbook Pro M1 - BRAND NEW', 36950.00, NULL, NULL, NULL, 5, 2, 'assets/uploads/products/prod_20261230053010_490c60ce21.jpg', 1, '2026-12-30 12:30:49', '2026-12-30 12:30:49'),
(2, 'Razor Blade 15', 'razor-blade-15', 'Razor Blade 15 - Good as Brand New', 30000.00, NULL, NULL, NULL, 4, 2, 'assets/uploads/products/prod_20261230053146_f5346316b8.jpg', 1, '2026-12-30 12:32:06', '2026-12-30 12:48:45'),
(3, 'Iphone 18 Pro Max Burgundy', 'iphone-18-pro-max-burgundy', 'Iphone 18 Pro Max - BRAND NEW SEALED! \n\nCOLOR - BURGUNDY\nSTORAGE - 1 TB', 145990.00, NULL, NULL, NULL, 4, 2, 'assets/uploads/products/prod_20261230062750_318199400b.jpg', 1, '2026-12-30 13:28:59', '2026-12-30 15:27:11'),
(4, 'Iphone 18 Pro Max Case', 'iphone-18-pro-max-case', 'Iphone 18 Pro Max Case - Burgundy Color - Matte', 299.00, 199.00, '2026-12-30 13:34:00', '2027-01-04 13:34:00', 10000, 3, 'assets/uploads/products/prod_20261230062944_7641371535.jpg', 1, '2026-12-30 13:30:04', '2026-12-30 13:34:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_registration_logs`
--
ALTER TABLE `account_registration_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reg_ip_created` (`ip_address`,`created_at`),
  ADD KEY `idx_reg_fp_created` (`device_fingerprint`,`created_at`),
  ADD KEY `fk_reg_logs_customer` (`customer_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_addr_customer` (`customer_id`);

--
-- Indexes for table `customer_users`
--
ALTER TABLE `customer_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `fk_orders_customer` (`customer_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `account_registration_logs`
--
ALTER TABLE `account_registration_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer_users`
--
ALTER TABLE `customer_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_registration_logs`
--
ALTER TABLE `account_registration_logs`
  ADD CONSTRAINT `fk_reg_logs_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer_users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  ADD CONSTRAINT `fk_addr_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer_users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
