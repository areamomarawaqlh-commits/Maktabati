-- Database: `maktabati_db_test`
--
CREATE DATABASE IF NOT EXISTS `maktabati_db_test` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `maktabati_db_test`;
-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  
  
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT NULL,
 
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `phone_number` (`phone_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price_jod` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL,
  `image_reference` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  
  PRIMARY KEY (`product_id`),
  
  CONSTRAINT chk_price
    CHECK (price_jod > 0),


  CONSTRAINT chk_stock
    CHECK (stock_quantity >= 0)
	
)  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `order_date` datetime NOT NULL,
  `status` varchar(30) NOT NULL,
  `subtotal_jod` decimal(10,2) NOT NULL,
  `discount_jod` decimal(10,2) NOT NULL,
  `final_total_jod` decimal(10,2) NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
 
  PRIMARY KEY (`order_id`),
  KEY `fk_orders_customers` (`customer_id`),
  
 
  CONSTRAINT `fk_orders_customers` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON UPDATE CASCADE,
  
  
  CONSTRAINT `chk_order_status`
    CHECK (`status` IN ('pending', 'ready_for_pickup', 'completed', 'cancelled'))
  
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price_jod` decimal(10,2) NOT NULL,
  `line_total_jod` decimal(10,2) NOT NULL,
  
  PRIMARY KEY (`order_item_id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON UPDATE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE,
  
  CONSTRAINT `chk_order_item_quantity`
    CHECK (`quantity` >= 1)
  
)  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `reward_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `threshold_jod` decimal(10,2) NOT NULL,
  `discount_percent` decimal(5,2) NOT NULL,
  `discount_cap_jod` decimal(10,2) NOT NULL,
  `status` varchar(20) NOT NULL,
  `earned_at` datetime NOT NULL,
  `redeemed_order_id` int(11) DEFAULT NULL,
  
  PRIMARY KEY (`reward_id`),
  UNIQUE KEY `uq_reward_order` (`redeemed_order_id`),
  KEY `fk_rewards_customers` (`customer_id`),
  
  CONSTRAINT `fk_rewards_customers` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON UPDATE CASCADE,
  CONSTRAINT `rewards_ibfk_2` FOREIGN KEY (`redeemed_order_id`) REFERENCES `orders` (`order_id`) ON UPDATE CASCADE,
  
  
  CONSTRAINT chk_reward_status
    CHECK (status IN ('available', 'redeemed')),

  CONSTRAINT chk_reward_threshold
    CHECK (threshold_jod = 20.00),

  CONSTRAINT chk_reward_discount_percent
    CHECK (discount_percent = 10.00),


  CONSTRAINT chk_reward_discount_cap
    CHECK (discount_cap_jod = 2.00)
  
)  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


