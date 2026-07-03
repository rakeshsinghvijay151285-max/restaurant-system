-- ============================================================================
-- RESTAURANT BOOKING SYSTEM — Full MySQL Database Schema
-- ============================================================================
-- Description : Creates the entire database and all tables for the restaurant
--               booking system with online/offline booking, food orders,
--               delivery partners, and multi-gateway payments (Stripe, Paytm,
--               Google Pay).
--
-- Engine      : InnoDB (all tables) — for foreign key and transaction support
-- Charset     : utf8mb4 / utf8mb4_unicode_ci — full Unicode + emoji support
-- MySQL       : 8.0+
--
-- Usage       : mysql -u root -p < restaurant_booking.sql
-- ============================================================================


-- ---------------------------------------------------------------------------
-- 1. CREATE DATABASE
-- ---------------------------------------------------------------------------
-- Creates the database if it doesn't already exist, sets default charset.

CREATE DATABASE IF NOT EXISTS `restaurant_booking`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `restaurant_booking`;


-- ---------------------------------------------------------------------------
-- 2. USERS TABLE
-- ---------------------------------------------------------------------------
-- Stores all system users: customers, restaurant admins, delivery partners,
-- and the super admin. Extends the default Laravel users table with phone,
-- avatar (S3 path), and a role enum.

CREATE TABLE IF NOT EXISTS `users` (
    `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`              VARCHAR(255)    NOT NULL                          COMMENT 'Full name of the user',
    `email`             VARCHAR(255)    NOT NULL                          COMMENT 'Unique email for login',
    `phone`             VARCHAR(20)     NULL DEFAULT NULL                 COMMENT 'Optional phone number',
    `email_verified_at` TIMESTAMP       NULL DEFAULT NULL                 COMMENT 'When email was verified',
    `password`          VARCHAR(255)    NOT NULL                          COMMENT 'Bcrypt hashed password',
    `avatar`            VARCHAR(255)    NULL DEFAULT NULL                 COMMENT 'S3 key/path for profile image',
    `role`              ENUM('customer','restaurant_admin','delivery_partner','super_admin')
                                        NOT NULL DEFAULT 'customer'      COMMENT 'User role in the system',
    `remember_token`    VARCHAR(100)    NULL DEFAULT NULL                 COMMENT 'Laravel remember-me token',
    `created_at`        TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`        TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`),
    INDEX `users_role_index` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 3. PASSWORD RESET TOKENS TABLE
-- ---------------------------------------------------------------------------
-- Standard Laravel table for storing password reset tokens.

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `email`      VARCHAR(255) NOT NULL                                   COMMENT 'User email for reset',
    `token`      VARCHAR(255) NOT NULL                                   COMMENT 'Hashed reset token',
    `created_at` TIMESTAMP    NULL DEFAULT NULL                          COMMENT 'When token was generated',

    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 4. SESSIONS TABLE
-- ---------------------------------------------------------------------------
-- Laravel session table when using the database driver.

CREATE TABLE IF NOT EXISTS `sessions` (
    `id`            VARCHAR(255)    NOT NULL,
    `user_id`       BIGINT UNSIGNED NULL DEFAULT NULL,
    `ip_address`    VARCHAR(45)     NULL DEFAULT NULL,
    `user_agent`    TEXT            NULL,
    `payload`       LONGTEXT        NOT NULL,
    `last_activity` INT             NOT NULL,

    PRIMARY KEY (`id`),
    INDEX `sessions_user_id_index` (`user_id`),
    INDEX `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 5. CACHE TABLE
-- ---------------------------------------------------------------------------
-- Laravel cache table when using the database driver.

CREATE TABLE IF NOT EXISTS `cache` (
    `key`        VARCHAR(255) NOT NULL,
    `value`      MEDIUMTEXT   NOT NULL,
    `expiration` INT          NOT NULL,

    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
    `key`        VARCHAR(255) NOT NULL,
    `owner`      VARCHAR(255) NOT NULL,
    `expiration` INT          NOT NULL,

    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 6. JOBS TABLE (Queue)
-- ---------------------------------------------------------------------------
-- Laravel database queue tables for background jobs (emails, summaries, etc.).

CREATE TABLE IF NOT EXISTS `jobs` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue`        VARCHAR(255)    NOT NULL                              COMMENT 'Queue name (default, emails, etc.)',
    `payload`      LONGTEXT        NOT NULL                              COMMENT 'Serialized job payload',
    `attempts`     TINYINT UNSIGNED NOT NULL                             COMMENT 'Number of attempts so far',
    `reserved_at`  INT UNSIGNED    NULL DEFAULT NULL                     COMMENT 'When a worker reserved this job',
    `available_at` INT UNSIGNED    NOT NULL                              COMMENT 'When job becomes available',
    `created_at`   INT UNSIGNED    NOT NULL                              COMMENT 'When job was queued',

    PRIMARY KEY (`id`),
    INDEX `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
    `id`             VARCHAR(255)    NOT NULL,
    `name`           VARCHAR(255)    NOT NULL,
    `total_jobs`     INT             NOT NULL,
    `pending_jobs`   INT             NOT NULL,
    `failed_jobs`    INT             NOT NULL,
    `failed_job_ids` LONGTEXT        NOT NULL,
    `options`        MEDIUMTEXT      NULL,
    `cancelled_at`   INT             NULL DEFAULT NULL,
    `created_at`     INT             NOT NULL,
    `finished_at`    INT             NULL DEFAULT NULL,

    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid`       VARCHAR(255)    NOT NULL,
    `connection` TEXT            NOT NULL,
    `queue`      TEXT            NOT NULL,
    `payload`    LONGTEXT        NOT NULL,
    `exception`  LONGTEXT        NOT NULL,
    `failed_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 7. PERSONAL ACCESS TOKENS TABLE (Sanctum)
-- ---------------------------------------------------------------------------
-- Laravel Sanctum stores API tokens here for Bearer authentication.

CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tokenable_type` VARCHAR(255)    NOT NULL                            COMMENT 'Polymorphic model type (App\\Models\\User)',
    `tokenable_id`   BIGINT UNSIGNED NOT NULL                            COMMENT 'ID of the tokenable model (user id)',
    `name`           VARCHAR(255)    NOT NULL                            COMMENT 'Token name (e.g. auth-token)',
    `token`          VARCHAR(64)     NOT NULL                            COMMENT 'SHA-256 hash of the token',
    `abilities`      TEXT            NULL                                COMMENT 'JSON array of token abilities',
    `last_used_at`   TIMESTAMP       NULL DEFAULT NULL,
    `expires_at`     TIMESTAMP       NULL DEFAULT NULL,
    `created_at`     TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`     TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
    INDEX `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`, `tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 8. RESTAURANTS TABLE
-- ---------------------------------------------------------------------------
-- Master table for restaurants. Stores name, slug (URL-friendly), full address,
-- contact details, operating hours, and S3 image paths for logo and cover photo.
-- is_active controls visibility to customers.

CREATE TABLE IF NOT EXISTS `restaurants` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(255)    NOT NULL                              COMMENT 'Restaurant display name',
    `slug`          VARCHAR(255)    NOT NULL                              COMMENT 'URL-friendly unique identifier',
    `description`   TEXT            NULL DEFAULT NULL                     COMMENT 'About the restaurant',
    `address`       VARCHAR(255)    NOT NULL                              COMMENT 'Street address',
    `city`          VARCHAR(255)    NOT NULL                              COMMENT 'City name for filtering',
    `state`         VARCHAR(255)    NULL DEFAULT NULL                     COMMENT 'State or province',
    `country`       VARCHAR(2)      NOT NULL DEFAULT 'IN'                 COMMENT 'ISO 3166-1 alpha-2 country code',
    `postal_code`   VARCHAR(20)     NULL DEFAULT NULL                     COMMENT 'ZIP / PIN code',
    `phone`         VARCHAR(20)     NOT NULL                              COMMENT 'Contact phone',
    `email`         VARCHAR(255)    NOT NULL                              COMMENT 'Contact email',
    `logo`          VARCHAR(255)    NULL DEFAULT NULL                     COMMENT 'S3 key/path for restaurant logo',
    `cover_image`   VARCHAR(255)    NULL DEFAULT NULL                     COMMENT 'S3 key/path for cover photo',
    `opening_time`  TIME            NOT NULL                              COMMENT 'Daily opening time (HH:MM)',
    `closing_time`  TIME            NOT NULL                              COMMENT 'Daily closing time (HH:MM)',
    `is_active`     TINYINT(1)      NOT NULL DEFAULT 1                    COMMENT '1 = visible to customers',
    `created_at`    TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`    TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `restaurants_slug_unique` (`slug`),
    INDEX `restaurants_is_active_index` (`is_active`),
    INDEX `restaurants_city_index` (`city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 9. RESTAURANT TABLES (physical dine-in tables)
-- ---------------------------------------------------------------------------
-- Each restaurant has physical tables for dine-in. Capacity is the maximum
-- number of guests; min_capacity is the minimum to book that table.
-- position_x / position_y are optional for a floor-plan UI.

CREATE TABLE IF NOT EXISTS `restaurant_tables` (
    `id`            BIGINT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `restaurant_id` BIGINT UNSIGNED    NOT NULL                          COMMENT 'FK → restaurants.id',
    `name`          VARCHAR(255)       NOT NULL                          COMMENT 'Display name e.g. "Table 1", "VIP A"',
    `capacity`      TINYINT UNSIGNED   NOT NULL                          COMMENT 'Max guests at this table',
    `min_capacity`  TINYINT UNSIGNED   NOT NULL DEFAULT 1                COMMENT 'Min guests to book',
    `is_available`  TINYINT(1)         NOT NULL DEFAULT 1                COMMENT '1 = table can be booked',
    `position_x`    SMALLINT UNSIGNED  NULL DEFAULT NULL                 COMMENT 'X coord on floor plan (optional)',
    `position_y`    SMALLINT UNSIGNED  NULL DEFAULT NULL                 COMMENT 'Y coord on floor plan (optional)',
    `created_at`    TIMESTAMP          NULL DEFAULT NULL,
    `updated_at`    TIMESTAMP          NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    INDEX `restaurant_tables_restaurant_id_index` (`restaurant_id`),
    CONSTRAINT `restaurant_tables_restaurant_id_foreign`
        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 10. MENU CATEGORIES
-- ---------------------------------------------------------------------------
-- Groups menu items: "Starters", "Main Course", "Desserts", "Drinks", etc.
-- sort_order controls display order in the UI.

CREATE TABLE IF NOT EXISTS `menu_categories` (
    `id`            BIGINT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `restaurant_id` BIGINT UNSIGNED    NOT NULL                          COMMENT 'FK → restaurants.id',
    `name`          VARCHAR(255)       NOT NULL                          COMMENT 'Category display name',
    `sort_order`    SMALLINT UNSIGNED  NOT NULL DEFAULT 0                COMMENT 'Display order (lower = first)',
    `is_active`     TINYINT(1)         NOT NULL DEFAULT 1                COMMENT '1 = shown to customers',
    `created_at`    TIMESTAMP          NULL DEFAULT NULL,
    `updated_at`    TIMESTAMP          NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    INDEX `menu_categories_restaurant_id_index` (`restaurant_id`),
    CONSTRAINT `menu_categories_restaurant_id_foreign`
        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 11. MENU ITEMS
-- ---------------------------------------------------------------------------
-- Individual food/drink items under a category. Price in decimal(10,2).
-- image stores S3 key/path. is_veg flag for vegetarian filtering.

CREATE TABLE IF NOT EXISTS `menu_items` (
    `id`                BIGINT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `menu_category_id`  BIGINT UNSIGNED    NOT NULL                      COMMENT 'FK → menu_categories.id',
    `name`              VARCHAR(255)       NOT NULL                      COMMENT 'Item display name',
    `description`       TEXT               NULL DEFAULT NULL             COMMENT 'Item description',
    `price`             DECIMAL(10,2)      NOT NULL                      COMMENT 'Price per unit',
    `image`             VARCHAR(255)       NULL DEFAULT NULL             COMMENT 'S3 key/path for item image',
    `is_available`      TINYINT(1)         NOT NULL DEFAULT 1            COMMENT '1 = can be ordered',
    `is_veg`            TINYINT(1)         NOT NULL DEFAULT 1            COMMENT '1 = vegetarian',
    `sort_order`        SMALLINT UNSIGNED  NOT NULL DEFAULT 0            COMMENT 'Display order within category',
    `created_at`        TIMESTAMP          NULL DEFAULT NULL,
    `updated_at`        TIMESTAMP          NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    INDEX `menu_items_menu_category_id_index` (`menu_category_id`),
    CONSTRAINT `menu_items_menu_category_id_foreign`
        FOREIGN KEY (`menu_category_id`) REFERENCES `menu_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 12. RESTAURANT STAFF (many-to-many: users ↔ restaurants with role)
-- ---------------------------------------------------------------------------
-- Links users to restaurants they work at. Role determines access level:
-- manager, waiter, chef. A user+restaurant combination is unique.

CREATE TABLE IF NOT EXISTS `restaurant_staff` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       BIGINT UNSIGNED NOT NULL                             COMMENT 'FK → users.id',
    `restaurant_id` BIGINT UNSIGNED NOT NULL                             COMMENT 'FK → restaurants.id',
    `role`          ENUM('manager','waiter','chef') NOT NULL             COMMENT 'Staff role at this restaurant',
    `created_at`    TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`    TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `restaurant_staff_user_restaurant_unique` (`user_id`, `restaurant_id`),
    INDEX `restaurant_staff_restaurant_id_index` (`restaurant_id`),
    CONSTRAINT `restaurant_staff_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `restaurant_staff_restaurant_id_foreign`
        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 13. BOOKINGS (table reservations — online and offline)
-- ---------------------------------------------------------------------------
-- A customer books one or more tables at a restaurant for a date/time range.
-- booking_type: 'online' (from website/app) or 'offline' (walk-in / phone).
-- source: where the booking was made (web, app, walk_in).

CREATE TABLE IF NOT EXISTS `bookings` (
    `id`               BIGINT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `restaurant_id`    BIGINT UNSIGNED    NOT NULL                       COMMENT 'FK → restaurants.id',
    `user_id`          BIGINT UNSIGNED    NOT NULL                       COMMENT 'FK → users.id (customer)',
    `booking_type`     ENUM('online','offline') NOT NULL                 COMMENT 'Online or walk-in booking',
    `booking_date`     DATE               NOT NULL                       COMMENT 'Date of the reservation',
    `start_time`       TIME               NOT NULL                       COMMENT 'Reservation start time',
    `end_time`         TIME               NOT NULL                       COMMENT 'Reservation end time',
    `guest_count`      TINYINT UNSIGNED   NOT NULL                       COMMENT 'Number of guests',
    `status`           ENUM('pending','confirmed','cancelled','completed')
                                          NOT NULL DEFAULT 'pending'     COMMENT 'Booking lifecycle status',
    `special_requests` TEXT               NULL DEFAULT NULL              COMMENT 'Any special notes from customer',
    `source`           VARCHAR(50)        NOT NULL DEFAULT 'web'         COMMENT 'web, app, or walk_in',
    `created_at`       TIMESTAMP          NULL DEFAULT NULL,
    `updated_at`       TIMESTAMP          NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    INDEX `bookings_restaurant_date_status_index` (`restaurant_id`, `booking_date`, `status`),
    INDEX `bookings_user_id_index` (`user_id`),
    CONSTRAINT `bookings_restaurant_id_foreign`
        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `bookings_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 14. BOOKING_TABLE (pivot: bookings ↔ restaurant_tables)
-- ---------------------------------------------------------------------------
-- A booking can reserve multiple tables; a table can appear in multiple
-- non-overlapping bookings. This is the many-to-many pivot table.

CREATE TABLE IF NOT EXISTS `booking_table` (
    `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_id`            BIGINT UNSIGNED NOT NULL                     COMMENT 'FK → bookings.id',
    `restaurant_table_id`   BIGINT UNSIGNED NOT NULL                     COMMENT 'FK → restaurant_tables.id',
    `created_at`            TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`            TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `booking_table_unique` (`booking_id`, `restaurant_table_id`),
    INDEX `booking_table_restaurant_table_id_index` (`restaurant_table_id`),
    CONSTRAINT `booking_table_booking_id_foreign`
        FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
    CONSTRAINT `booking_table_restaurant_table_id_foreign`
        FOREIGN KEY (`restaurant_table_id`) REFERENCES `restaurant_tables` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 15. DELIVERY PARTNERS
-- ---------------------------------------------------------------------------
-- Users with role 'delivery_partner' have a row here with vehicle details
-- and real-time location (lat/lng). is_available controls assignment.

CREATE TABLE IF NOT EXISTS `delivery_partners` (
    `id`             BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`        BIGINT UNSIGNED  NOT NULL                           COMMENT 'FK → users.id (one-to-one)',
    `vehicle_type`   VARCHAR(50)      NULL DEFAULT NULL                  COMMENT 'e.g. Bike, Car, Bicycle',
    `vehicle_number` VARCHAR(50)      NULL DEFAULT NULL                  COMMENT 'License plate / reg. number',
    `is_available`   TINYINT(1)       NOT NULL DEFAULT 1                 COMMENT '1 = ready for orders',
    `current_lat`    DECIMAL(10,8)    NULL DEFAULT NULL                  COMMENT 'Current latitude',
    `current_lng`    DECIMAL(11,8)    NULL DEFAULT NULL                  COMMENT 'Current longitude',
    `created_at`     TIMESTAMP        NULL DEFAULT NULL,
    `updated_at`     TIMESTAMP        NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `delivery_partners_user_id_unique` (`user_id`),
    INDEX `delivery_partners_is_available_index` (`is_available`),
    CONSTRAINT `delivery_partners_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 16. ORDERS (food orders — dine-in, takeaway, delivery)
-- ---------------------------------------------------------------------------
-- An order belongs to a user and a restaurant. For delivery orders a
-- delivery_partner is assigned. Monetary columns use DECIMAL(10,2).
-- status tracks the full lifecycle from pending → delivered or cancelled.

CREATE TABLE IF NOT EXISTS `orders` (
    `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`             BIGINT UNSIGNED NOT NULL                       COMMENT 'FK → users.id (customer)',
    `restaurant_id`       BIGINT UNSIGNED NOT NULL                       COMMENT 'FK → restaurants.id',
    `delivery_partner_id` BIGINT UNSIGNED NULL DEFAULT NULL              COMMENT 'FK → delivery_partners.id (nullable)',
    `order_type`          ENUM('dine_in','takeaway','delivery') NOT NULL COMMENT 'How the order is fulfilled',
    `status`              ENUM('pending','confirmed','preparing','out_for_delivery','delivered','cancelled')
                                         NOT NULL DEFAULT 'pending'     COMMENT 'Order lifecycle status',
    `delivery_address`    TEXT            NULL DEFAULT NULL              COMMENT 'Full delivery address (delivery only)',
    `subtotal`            DECIMAL(10,2)   NOT NULL                       COMMENT 'Sum of order item prices',
    `tax_amount`          DECIMAL(10,2)   NOT NULL DEFAULT 0.00          COMMENT 'Tax applied',
    `delivery_fee`        DECIMAL(10,2)   NOT NULL DEFAULT 0.00          COMMENT 'Delivery charge (delivery only)',
    `discount_amount`     DECIMAL(10,2)   NOT NULL DEFAULT 0.00          COMMENT 'Discount / coupon deduction',
    `total_amount`        DECIMAL(10,2)   NOT NULL                       COMMENT 'Final amount = subtotal + tax + delivery - discount',
    `created_at`          TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`          TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    INDEX `orders_user_id_created_at_index` (`user_id`, `created_at`),
    INDEX `orders_restaurant_id_status_index` (`restaurant_id`, `status`),
    INDEX `orders_delivery_partner_id_index` (`delivery_partner_id`),
    CONSTRAINT `orders_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `orders_restaurant_id_foreign`
        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `orders_delivery_partner_id_foreign`
        FOREIGN KEY (`delivery_partner_id`) REFERENCES `delivery_partners` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 17. ORDER ITEMS (line items within an order)
-- ---------------------------------------------------------------------------
-- Each row is one menu item × quantity in an order. unit_price is the price
-- at the time of order (snapshot); total_price = unit_price × quantity.

CREATE TABLE IF NOT EXISTS `order_items` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id`      BIGINT UNSIGNED NOT NULL                             COMMENT 'FK → orders.id',
    `menu_item_id`  BIGINT UNSIGNED NOT NULL                             COMMENT 'FK → menu_items.id',
    `quantity`      INT UNSIGNED    NOT NULL                             COMMENT 'Number of this item ordered',
    `unit_price`    DECIMAL(10,2)   NOT NULL                             COMMENT 'Price per unit at time of order',
    `total_price`   DECIMAL(10,2)   NOT NULL                             COMMENT 'unit_price × quantity',
    `notes`         TEXT            NULL DEFAULT NULL                    COMMENT 'Special notes for this item',
    `created_at`    TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`    TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    INDEX `order_items_order_id_index` (`order_id`),
    INDEX `order_items_menu_item_id_index` (`menu_item_id`),
    CONSTRAINT `order_items_order_id_foreign`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `order_items_menu_item_id_foreign`
        FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 18. PAYMENTS (multi-gateway: Stripe, Paytm, Google Pay)
-- ---------------------------------------------------------------------------
-- A payment can be linked to an order and/or a booking (e.g. advance for
-- table reservation). gateway_response stores the full JSON response from
-- the payment provider for reconciliation and dispute resolution.

CREATE TABLE IF NOT EXISTS `payments` (
    `id`                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id`               BIGINT UNSIGNED NULL DEFAULT NULL           COMMENT 'FK → orders.id (nullable)',
    `booking_id`             BIGINT UNSIGNED NULL DEFAULT NULL           COMMENT 'FK → bookings.id (nullable)',
    `user_id`                BIGINT UNSIGNED NOT NULL                    COMMENT 'FK → users.id (who paid)',
    `amount`                 DECIMAL(10,2)   NOT NULL                    COMMENT 'Payment amount',
    `currency`               VARCHAR(3)      NOT NULL DEFAULT 'INR'      COMMENT 'ISO 4217 currency code',
    `status`                 ENUM('pending','completed','failed','refunded')
                                             NOT NULL DEFAULT 'pending'  COMMENT 'Payment lifecycle status',
    `gateway`                ENUM('stripe','paytm','google_pay') NOT NULL COMMENT 'Which payment gateway was used',
    `gateway_transaction_id` VARCHAR(255)    NULL DEFAULT NULL           COMMENT 'Transaction ID from the gateway',
    `gateway_response`       JSON            NULL DEFAULT NULL           COMMENT 'Full gateway response (for audit)',
    `paid_at`                TIMESTAMP       NULL DEFAULT NULL           COMMENT 'When payment was confirmed',
    `created_at`             TIMESTAMP       NULL DEFAULT NULL,
    `updated_at`             TIMESTAMP       NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    INDEX `payments_order_id_status_index` (`order_id`, `status`),
    INDEX `payments_booking_id_index` (`booking_id`),
    INDEX `payments_user_id_gateway_index` (`user_id`, `gateway`),
    CONSTRAINT `payments_order_id_foreign`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
    CONSTRAINT `payments_booking_id_foreign`
        FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
    CONSTRAINT `payments_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- 19. LARAVEL MIGRATIONS TABLE
-- ---------------------------------------------------------------------------
-- Laravel uses this internally to track which migrations have run.

CREATE TABLE IF NOT EXISTS `migrations` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch`     INT          NOT NULL,

    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SEED DATA (optional — remove or modify for production)
-- ============================================================================

-- Create a default super admin (password: "password" — bcrypt hash)
INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`, `created_at`, `updated_at`)
VALUES (
    'Super Admin',
    'admin@restaurant-booking.com',
    '9999999999',
    '$2y$12$LqMNjM7E1L5kx3oIrQ.5POzQDjhHbCdEbGg5FOJE9Np.3xyRlLRCi',  -- bcrypt("password")
    'super_admin',
    NOW(),
    NOW()
);

-- Sample restaurant
INSERT INTO `restaurants` (`name`, `slug`, `description`, `address`, `city`, `state`, `country`, `postal_code`, `phone`, `email`, `opening_time`, `closing_time`, `is_active`, `created_at`, `updated_at`)
VALUES (
    'The Golden Plate',
    'the-golden-plate',
    'Fine dining restaurant serving North Indian and Continental cuisine with a modern twist.',
    '42 MG Road, Sector 14',
    'New Delhi',
    'Delhi',
    'IN',
    '110001',
    '9876543210',
    'contact@goldenplate.in',
    '11:00:00',
    '23:00:00',
    1,
    NOW(),
    NOW()
);

-- Sample tables for the restaurant (id = 1)
INSERT INTO `restaurant_tables` (`restaurant_id`, `name`, `capacity`, `min_capacity`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 'Table 1',  2, 1, 1, NOW(), NOW()),
(1, 'Table 2',  2, 1, 1, NOW(), NOW()),
(1, 'Table 3',  4, 2, 1, NOW(), NOW()),
(1, 'Table 4',  4, 2, 1, NOW(), NOW()),
(1, 'Table 5',  6, 3, 1, NOW(), NOW()),
(1, 'Table 6',  6, 3, 1, NOW(), NOW()),
(1, 'VIP Room', 10, 4, 1, NOW(), NOW()),
(1, 'Terrace',  8, 2, 1, NOW(), NOW());

-- Sample menu categories
INSERT INTO `menu_categories` (`restaurant_id`, `name`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Starters',    1, 1, NOW(), NOW()),
(1, 'Main Course', 2, 1, NOW(), NOW()),
(1, 'Breads',      3, 1, NOW(), NOW()),
(1, 'Desserts',    4, 1, NOW(), NOW()),
(1, 'Drinks',      5, 1, NOW(), NOW());

-- Sample menu items (category_id references above inserts: 1=Starters, 2=Main, 3=Breads, 4=Desserts, 5=Drinks)
INSERT INTO `menu_items` (`menu_category_id`, `name`, `description`, `price`, `is_available`, `is_veg`, `sort_order`, `created_at`, `updated_at`) VALUES
-- Starters
(1, 'Paneer Tikka',       'Marinated cottage cheese grilled in tandoor',            249.00, 1, 1, 1, NOW(), NOW()),
(1, 'Chicken Seekh Kebab','Minced chicken with spices on skewers',                  299.00, 1, 0, 2, NOW(), NOW()),
(1, 'Hara Bhara Kabab',   'Spinach and green pea patties, lightly fried',           199.00, 1, 1, 3, NOW(), NOW()),
(1, 'Fish Amritsari',     'Crispy batter-fried fish with tangy chutney',            349.00, 1, 0, 4, NOW(), NOW()),
-- Main Course
(2, 'Butter Chicken',     'Creamy tomato-based chicken curry, a classic',            399.00, 1, 0, 1, NOW(), NOW()),
(2, 'Dal Makhani',        'Slow-cooked black lentils in buttery gravy',              249.00, 1, 1, 2, NOW(), NOW()),
(2, 'Lamb Rogan Josh',    'Tender lamb in rich Kashmiri spice gravy',                449.00, 1, 0, 3, NOW(), NOW()),
(2, 'Palak Paneer',       'Cottage cheese cubes in smooth spinach gravy',            279.00, 1, 1, 4, NOW(), NOW()),
(2, 'Prawn Masala',       'Juicy prawns in onion-tomato masala',                     499.00, 1, 0, 5, NOW(), NOW()),
-- Breads
(3, 'Butter Naan',        'Soft tandoor bread brushed with butter',                   59.00, 1, 1, 1, NOW(), NOW()),
(3, 'Garlic Naan',        'Naan topped with garlic and coriander',                    69.00, 1, 1, 2, NOW(), NOW()),
(3, 'Lachha Paratha',     'Flaky layered whole wheat bread',                          69.00, 1, 1, 3, NOW(), NOW()),
-- Desserts
(4, 'Gulab Jamun',        'Deep-fried milk balls soaked in rose syrup',              149.00, 1, 1, 1, NOW(), NOW()),
(4, 'Rasmalai',           'Soft cottage cheese patties in flavored milk',            179.00, 1, 1, 2, NOW(), NOW()),
(4, 'Chocolate Lava Cake','Warm chocolate cake with molten center, served with ice cream', 249.00, 1, 1, 3, NOW(), NOW()),
-- Drinks
(5, 'Masala Chai',        'Traditional Indian spiced tea',                            79.00, 1, 1, 1, NOW(), NOW()),
(5, 'Fresh Lime Soda',    'Lemon soda, sweet or salted',                              99.00, 1, 1, 2, NOW(), NOW()),
(5, 'Mango Lassi',        'Thick yogurt shake with alphonso mango',                  129.00, 1, 1, 3, NOW(), NOW()),
(5, 'Cold Coffee',        'Iced coffee blended with cream',                          149.00, 1, 1, 4, NOW(), NOW());

-- Link super admin as manager of the sample restaurant
INSERT INTO `restaurant_staff` (`user_id`, `restaurant_id`, `role`, `created_at`, `updated_at`)
VALUES (1, 1, 'manager', NOW(), NOW());


-- ============================================================================
-- DONE — Database 'restaurant_booking' is ready.
-- Run: mysql -u root -p < restaurant_booking.sql
-- ============================================================================
