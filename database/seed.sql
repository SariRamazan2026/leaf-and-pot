-- =====================================================================
-- Leaf & Pot - seed data
-- =====================================================================
-- This file fills the empty tables with example data,
-- so everybody in the team can test the shop with the same data.
--
-- How to use it:
-- 1. First import the database file (leaf_and_pot.sql).
--    It creates the empty tables and the test admin
--    (admin@leafpot.test / Admin1234).
-- 2. Then import this file (seed.sql) in phpMyAdmin.
--    It adds 5 categories, 15 products and 2 test users.
--
-- Important: import this file only once after leaf_and_pot.sql.
-- If you import it twice, you get errors, because category names
-- and e-mail addresses must be unique.
-- To start again: import leaf_and_pot.sql again (it deletes
-- the old tables), then import seed.sql again.
--
-- Test logins:
--   Admin: admin@leafpot.test  / Admin1234  (comes from leaf_and_pot.sql)
--   User:  lena@example.com    / Test1234!
--   User:  markus@example.com  / Test1234!
-- =====================================================================

-- Use our database, so phpMyAdmin knows where to put the data
-- (same line as in leaf_and_pot.sql).
USE leaf_and_pot;


-- ---------------------------------------------------------------------
-- 1. Categories
-- ---------------------------------------------------------------------
-- We give every category a fixed id (1 to 5).
-- Then we know exactly which id to use for the products below.
--
-- Why "&amp;" instead of "&"?
-- Our forms save text with clean() (components/functions.php),
-- and clean() turns "&" into "&amp;". We save the names here
-- in the same way, so a name from the form and a name from this file
-- look the same in the database. Then the "name already exists"
-- check works. On the page we print the names with e(),
-- and the browser shows a normal "&".

INSERT INTO categories (id, name) VALUES
(1, 'Indoor plants'),
(2, 'Succulents &amp; cacti'),
(3, 'Herbs'),
(4, 'Pots &amp; planters'),
(5, 'Care &amp; tools');


-- ---------------------------------------------------------------------
-- 2. Products
-- ---------------------------------------------------------------------
-- Every product belongs to one category (category_id = id from above).
--
-- image:       only the file name. The files are in images/products/,
--              the PHP code adds this folder in front of the name.
-- stock:       some values are low on purpose (0 to 5),
--              so we can test the "low stock" warning (5 or less).
-- is_featured: 1 = shown on the home page, 0 = not shown there.
-- is_active:   1 = visible in the shop, 0 = hidden by the admin.
--              We never delete products, we only hide them.
-- created_at:  we leave it out, the database fills in the current time.

-- Indoor plants (category 1)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(1, 'Monstera',
 'Large plant with big, split leaves. Likes bright, indirect light; water when the top few cm of soil are dry.',
 29.90, 2, 'monstera.jpg', 1, 1),
(1, 'Snake Plant',
 'Tall, upright leaves and very easy to keep. Grows in low to bright light; water only every 2-3 weeks.',
 19.90, 12, 'snake-plant.jpg', 0, 1),
(1, 'Pothos',
 'Fast-growing plant with heart-shaped leaves, great for shelves. Likes low to bright indirect light; water when the top soil is dry.',
 14.90, 15, 'pothos.jpg', 0, 1);

-- Succulents & cacti (category 2)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(2, 'Echeveria',
 'Small succulent shaped like a rose. Needs lots of bright light; water only when the soil is completely dry.',
 6.50, 20, 'echeveria.jpg', 0, 1),
(2, 'Aloe vera',
 'Succulent with thick, spiky leaves. Likes a bright, sunny spot; water every 2-3 weeks.',
 9.90, 4, 'aloe-vera.jpg', 1, 1),
(2, 'Bunny ear cactus',
 'Cute cactus with round pads that look like bunny ears. Needs full sun; water very little, mostly in summer.',
 7.90, 0, 'bunny-ear-cactus.jpg', 0, 1);

-- Herbs (category 3)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(3, 'Basil',
 'Fresh kitchen herb with soft, sweet leaves. Needs a warm, sunny spot; keep the soil slightly moist.',
 3.90, 25, 'basil.jpg', 1, 1),
(3, 'Rosemary',
 'Fragrant herb with needle-like leaves. Loves full sun; let the soil dry a little between waterings.',
 4.50, 3, 'rosemary.jpg', 0, 1),
(3, 'Mint',
 'Fresh herb for tea and drinks. Likes bright light or half shade; keep the soil moist.',
 3.40, 18, 'mint.jpg', 0, 1);

-- Pots & planters (category 4)
-- The photos show the pots with plants or flowers inside,
-- so the description says clearly what is sold.
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(4, 'Terracotta pot 14cm',
 'Classic 14 cm terracotta pot with a drainage hole. Pot only, plant not included.',
 8.90, 30, 'terracotta-pot.jpg', 1, 1),
(4, 'White ceramic planter',
 'White ceramic planter with a diamond pattern. Planter only, dried flowers not included.',
 20.00, 5, 'white-ceramic-planter.jpg', 0, 1),
(4, 'Hanging basket',
 'Black hanging bowl with a macrame hanger. Basket only, plant not included.',
 18.00, 8, 'hanging-basket.jpg', 0, 1);

-- Care & tools (category 5)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(5, 'Potting soil 10L',
 'All-purpose potting soil in a 10 L bag for indoor plants and herbs. Soil only, tools not included.',
 6.90, 40, 'potting-soil.jpg', 0, 1),
(5, 'Liquid plant food',
 'Liquid fertilizer for indoor plants and herbs.',
 7.59, 22, 'plant-food.jpg', 0, 1),
(5, 'Watering Can',
 'Black metal watering can with a gold handle and a long, thin spout. Watering can only, flowers not included.',
 14.90, 10, 'watering-can.jpg', 0, 1);


-- ---------------------------------------------------------------------
-- 3. Test users
-- ---------------------------------------------------------------------
-- 2 normal users (Lena and Markus).
-- The admin (Sophie) is NOT added here, because leaf_and_pot.sql
-- already adds her (admin@leafpot.test / Admin1234).
--
-- The password is NOT saved as plain text.
-- We made the hash once in PHP with:
--   password_hash('Test1234!', PASSWORD_DEFAULT)
-- and pasted the result here. At login, password_verify()
-- compares the typed password with this hash.
--
-- Lena and Markus get an example address,
-- so the checkout form can be filled in from the profile.
-- status and created_at are left out, the database uses
-- the default values ('active' and the current time).

INSERT INTO users (first_name, last_name, email, password, address, city, zip, role) VALUES
('Lena', 'Example', 'lena@example.com',
 '$2y$10$Fm4N/FsWdSv/4o7g7EjX5u7LYFLxsC6bHgldBdgcx/x9PINxA9qb.',
 'Garden Street 12', 'Vienna', '1010', 'user'),
('Markus', 'Example', 'markus@example.com',
 '$2y$10$Fm4N/FsWdSv/4o7g7EjX5u7LYFLxsC6bHgldBdgcx/x9PINxA9qb.',
 'Flower Lane 5', 'Graz', '8010', 'user');
