-- Improved database structure

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `collections`;
DROP TABLE IF EXISTS `factories`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `delivery_timeframes`;
SET FOREIGN_KEY_CHECKS=1;

-- Normalized customer table
CREATE TABLE `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `phone` VARCHAR(50) NULL,
    `vat_type` ENUM('individual', 'business') DEFAULT 'individual',
    `vat_number` VARCHAR(100) NULL,
    `company_name` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    INDEX `idx_customers_email` (`email`),
    INDEX `idx_customers_created` (`created_at`)
);

-- Factories table
CREATE TABLE `factories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `country` VARCHAR(100) NULL,
    `website` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    INDEX `idx_factories_name` (`name`)
);

-- Collections table
CREATE TABLE `collections` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `factory_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    UNIQUE KEY `unique_factory_collection` (`factory_id`, `name`),
    FOREIGN KEY (`factory_id`) REFERENCES `factories`(`id`) ON DELETE CASCADE,
    INDEX `idx_collections_factory` (`factory_id`)
);

-- Delivery timeframes table
CREATE TABLE `delivery_timeframes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `type` ENUM('estimated', 'confirmed', 'fast_pay') NOT NULL,
    `time_min` DATE NOT NULL,
    `time_max` DATE NOT NULL,
    `created_at` DATETIME NOT NULL
);

-- Improved orders table
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `factory_id` INT NOT NULL,
    `collection_id` INT NOT NULL,
    `delivery_timeframe_id` INT NULL,
    `hash` VARCHAR(32) NOT NULL UNIQUE,
    `number` VARCHAR(10) NULL,
    `article` VARCHAR(255) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `total` DECIMAL(10,2) NOT NULL,
    `status` ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    `currency` VARCHAR(3) DEFAULT 'EUR',
    `measure` VARCHAR(3) DEFAULT 'm',
    `delivery_type` ENUM('client_address', 'warehouse') DEFAULT 'client_address',
    `delivery_cost` DECIMAL(10,2) NULL,
    `payment_type` VARCHAR(50) NOT NULL,
    `locale` VARCHAR(5) NOT NULL,
    `description` TEXT NULL,
    `ordered_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    
    -- Foreign keys
    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`),
    FOREIGN KEY (`factory_id`) REFERENCES `factories`(`id`),
    FOREIGN KEY (`collection_id`) REFERENCES `collections`(`id`),
    FOREIGN KEY (`delivery_timeframe_id`) REFERENCES `delivery_timeframes`(`id`),
    
    -- Indexes for performance
    INDEX `idx_orders_article` (`article`),
    INDEX `idx_orders_status` (`status`),
    INDEX `idx_orders_ordered` (`ordered_at`),
    INDEX `idx_orders_customer` (`customer_id`),
    INDEX `idx_orders_factory_collection` (`factory_id`, `collection_id`),
    INDEX `idx_orders_hash` (`hash`),
    INDEX `idx_orders_number` (`number`),
    INDEX `idx_orders_created` (`created_at`)
);

-- Sample data
INSERT INTO `customers` (`id`, `name`, `email`, `phone`, `created_at`, `updated_at`) VALUES
(1, 'John Smith', 'john.smith@example.com', '+1234567890', NOW(), NOW()),
(2, 'Maria Garcia', 'maria.garcia@example.com', '+0987654321', NOW(), NOW());

INSERT INTO `factories` (`id`, `name`, `country`, `website`, `created_at`, `updated_at`) VALUES
(1, 'cobsa', 'Spain', 'https://cobsa.com', NOW(), NOW()),
(2, 'emilgroup', 'Italy', 'https://emilgroup.com', NOW(), NOW());

INSERT INTO `collections` (`id`, `factory_id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'manual', 'Manual collection', NOW(), NOW()),
(2, 1, 'modern', 'Modern collection', NOW(), NOW());

INSERT INTO `delivery_timeframes` (`id`, `type`, `time_min`, `time_max`, `created_at`) VALUES
(1, 'estimated', '2024-02-01', '2024-02-15', NOW());

INSERT INTO `orders` (`id`, `customer_id`, `factory_id`, `collection_id`, `hash`, `article`, `price`, `quantity`, `total`, `status`, `ordered_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'abc123', 'manu7530bcbm-manualbaltic7-5x30', 38.99, 10, 389.90, 'delivered', NOW(), NOW(), NOW()),
(2, 2, 1, 1, 'def456', 'manu7531bcbm-manualbaltic7-5x31', 42.50, 5, 212.50, 'shipped', NOW(), NOW(), NOW());