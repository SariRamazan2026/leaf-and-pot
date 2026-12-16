-- =========================================================
-- Leaf & Pot – database
-- Made from the ERD
-- Import in phpMyAdmin: "Import" tab → choose this file → Import
-- (it creates the database leaf_and_pot by itself)
-- =========================================================

CREATE DATABASE IF NOT EXISTS leaf_and_pot
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE leaf_and_pot;

-- Drop old tables first, so the file can be imported again.
-- Order matters: tables with foreign keys are dropped first.
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS wishlist_items;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;


-- ---------------------------------------------------------
-- users
-- ---------------------------------------------------------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  first_name  VARCHAR(50)  NOT NULL,
  last_name   VARCHAR(50)  NOT NULL,
  email       VARCHAR(100) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL COMMENT 'hashed with password_hash()',
  address     VARCHAR(255) NULL,
  city        VARCHAR(100) NULL,
  zip         VARCHAR(10)  NULL,
  role        ENUM('user', 'admin')     NOT NULL DEFAULT 'user',
  status      ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ---------------------------------------------------------
-- categories
-- ---------------------------------------------------------
CREATE TABLE categories (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;


-- ---------------------------------------------------------
-- products
-- ---------------------------------------------------------
CREATE TABLE products (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  category_id  INT NOT NULL,
  name         VARCHAR(100)  NOT NULL,
  description  TEXT NULL COMMENT 'includes light and water needs',
  price        DECIMAL(10,2) NOT NULL,
  stock        INT NOT NULL DEFAULT 0,
  image        VARCHAR(255) NULL,
  is_featured  TINYINT(1) NOT NULL DEFAULT 0,
  is_active    TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'soft delete: 0 = hidden from the shop',
  -- plant care scale 1–5 (only plants have it, pots and tools stay NULL)
  care_level   TINYINT NULL COMMENT '1 = for experts … 5 = very easy',
  water_level  TINYINT NULL COMMENT '1 = very little … 5 = a lot',
  sun_level    TINYINT NULL COMMENT '1 = shade … 5 = full sun',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT chk_products_price CHECK (price >= 0),
  CONSTRAINT chk_products_stock CHECK (stock >= 0),
  CONSTRAINT chk_products_care  CHECK (care_level  BETWEEN 1 AND 5),
  CONSTRAINT chk_products_water CHECK (water_level BETWEEN 1 AND 5),
  CONSTRAINT chk_products_sun   CHECK (sun_level   BETWEEN 1 AND 5),

  -- a category that still has products can't be deleted
  CONSTRAINT fk_products_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE RESTRICT
) ENGINE=InnoDB;


-- ---------------------------------------------------------
-- cart_items
-- ---------------------------------------------------------
CREATE TABLE cart_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  product_id  INT NOT NULL,
  quantity    INT NOT NULL DEFAULT 1,

  CONSTRAINT chk_cart_quantity CHECK (quantity > 0),

  -- one line per product per user: adding again raises the quantity
  CONSTRAINT uq_cart_user_product UNIQUE (user_id, product_id),

  -- user deleted → their cart goes too
  CONSTRAINT fk_cart_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,

  -- product deleted → it disappears from every cart
  CONSTRAINT fk_cart_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;


-- ---------------------------------------------------------
-- wishlist_items  (heart on a plant = one row, per user)
-- ---------------------------------------------------------
CREATE TABLE wishlist_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  product_id  INT NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  -- a plant can be on a user's wishlist only once
  CONSTRAINT uq_wishlist_user_product UNIQUE (user_id, product_id),

  -- user deleted → their wishlist goes too
  CONSTRAINT fk_wishlist_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,

  -- product deleted → it disappears from every wishlist
  CONSTRAINT fk_wishlist_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- orders
-- ---------------------------------------------------------
CREATE TABLE orders (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  user_id           INT NOT NULL,
  order_date        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status            ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  total             DECIMAL(10,2) NOT NULL,
  shipping_name     VARCHAR(101) NOT NULL,
  shipping_address  VARCHAR(255) NOT NULL,
  shipping_city     VARCHAR(100) NOT NULL,
  shipping_zip      VARCHAR(10)  NOT NULL,

  -- a user who has orders can't be deleted (block them instead)
  CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT
) ENGINE=InnoDB;


-- ---------------------------------------------------------
-- order_items
-- ---------------------------------------------------------
CREATE TABLE order_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  order_id    INT NOT NULL,
  product_id  INT NOT NULL,
  quantity    INT NOT NULL,
  unit_price  DECIMAL(10,2) NOT NULL COMMENT 'price at the time of the order',

  CONSTRAINT chk_order_items_quantity CHECK (quantity > 0),

  -- order deleted → its lines go too
  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE,

  -- a product that was ordered can't be deleted (hide it with is_active = 0)
  CONSTRAINT fk_order_items_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE RESTRICT
) ENGINE=InnoDB;


-- ---------------------------------------------------------
-- Test admin, so login can be tested before the seed data exists
-- Email:    admin@leafpot.test
-- Password: Admin1234
-- ---------------------------------------------------------
INSERT INTO users (first_name, last_name, email, password, role)
VALUES ('Sophie', 'Admin', 'admin@leafpot.test',
        '$2y$10$sp3VsO75EcGVxJ/MJjc/H.6mJk5Vi2Mi63S5xhqVh1CxuQDuqat7.', 'admin');
