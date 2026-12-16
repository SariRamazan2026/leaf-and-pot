-- =====================================================================
-- Leaf & Pot - seed data (ALL example data in one file)
-- =====================================================================
-- This file fills the empty tables with example data,
-- so everybody (team and teacher) can test the shop with the same data.
--
-- How to use it – only 2 files:
-- 1. First import the database file (leaf_and_pot.sql).
--    It creates the empty tables and the test admin
--    (admin@leafpot.test / Admin1234).
-- 2. Then import this file (seed.sql) in phpMyAdmin.
--    It adds 5 categories, 30 products (6 per category) and 2 test users.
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
-- care_level, water_level, sun_level: the plant care scale on the product page (1 to 5)
--   care_level:  1 = for experts … 5 = very easy
--   water_level: 1 = very little … 5 = a lot
--   sun_level:   1 = shade … 5 = full sun
--   Only plants have it. Pots and tools leave the 3 columns out → NULL → no scale shown.

-- Indoor plants (category 1)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active, care_level, water_level, sun_level) VALUES
(1, 'Monstera',
 'Large plant with big, split leaves. Likes bright, indirect light; water when the top few cm of soil are dry.',
 29.90, 2, 'monstera.jpg', 1, 1, 4, 3, 3),
(1, 'Snake Plant',
 'Tall, upright leaves and very easy to keep. Grows in low to bright light; water only every 2-3 weeks.',
 19.90, 12, 'snake-plant.jpg', 0, 1, 5, 1, 2),
(1, 'Pothos',
 'Fast-growing plant with heart-shaped leaves, great for shelves. Likes low to bright indirect light; water when the top soil is dry.',
 14.90, 15, 'pothos.jpg', 0, 1, 5, 3, 2);

-- Succulents & cacti (category 2)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active, care_level, water_level, sun_level) VALUES
(2, 'Echeveria',
 'Small succulent shaped like a rose. Needs lots of bright light; water only when the soil is completely dry.',
 6.50, 20, 'echeveria.jpg', 0, 1, 4, 1, 5),
(2, 'Aloe vera',
 'Succulent with thick, spiky leaves. Likes a bright, sunny spot; water every 2-3 weeks.',
 9.90, 4, 'aloe-vera.jpg', 1, 1, 5, 1, 5),
(2, 'Bunny ear cactus',
 'Cute cactus with round pads that look like bunny ears. Needs full sun; water very little, mostly in summer.',
 7.90, 0, 'bunny-ear-cactus.jpg', 0, 1, 4, 1, 5);

-- Herbs (category 3)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active, care_level, water_level, sun_level) VALUES
(3, 'Basil',
 'Fresh kitchen herb with soft, sweet leaves. Needs a warm, sunny spot; keep the soil slightly moist.',
 3.90, 25, 'basil.jpg', 1, 1, 2, 4, 5),
(3, 'Rosemary',
 'Fragrant herb with needle-like leaves. Loves full sun; let the soil dry a little between waterings.',
 4.50, 3, 'rosemary.jpg', 0, 1, 3, 2, 5),
(3, 'Mint',
 'Fresh herb for tea and drinks. Likes bright light or half shade; keep the soil moist.',
 3.40, 18, 'mint.jpg', 0, 1, 4, 5, 3);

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
-- 3. More products (15 more, 3 per category → 30 in total)
-- ---------------------------------------------------------------------
-- Same rules as above. They come after the first 15,
-- so the first products keep their ids 1 to 15.

-- Indoor plants (category 1)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active, care_level, water_level, sun_level) VALUES
(1, 'Strelitzia',
 'Bird of paradise with big leaves and orange-blue flowers. Needs bright light with some sun; water when the top few cm of soil are dry.',
 24.90, 9, 'strelitzia.jpg', 0, 1, 3, 3, 4),
(1, 'Peace lily',
 'Plant with dark green leaves and white flowers. Likes low to medium indirect light; keep the soil slightly moist.',
 17.90, 3, 'peace-lily.jpg', 1, 1, 4, 4, 2),
(1, 'Rubber plant',
 'Tall plant with big, shiny leaves. Likes bright, indirect light; water when the top few cm of soil are dry.',
 22.90, 6, 'rubber-plant.jpg', 0, 1, 4, 3, 3);

-- Succulents & cacti (category 2)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active, care_level, water_level, sun_level) VALUES
(2, 'Jade plant',
 'Succulent with thick, round leaves like little coins. Needs lots of bright light; water only when the soil is completely dry.',
 8.90, 14, 'jade-plant.jpg', 0, 1, 5, 1, 4),
(2, 'Haworthia',
 'Small succulent with white stripes on its pointed leaves. Likes bright, indirect light; water every 2-3 weeks.',
 5.90, 0, 'haworthia.jpg', 0, 1, 5, 1, 3),
(2, 'Golden barrel cactus',
 'Round cactus with golden spines. Needs full sun; water very little, mostly in summer.',
 11.90, 5, 'golden-barrel-cactus.jpg', 0, 1, 5, 1, 5);

-- Herbs (category 3)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active, care_level, water_level, sun_level) VALUES
(3, 'Thyme',
 'Small herb with tiny, fragrant leaves for cooking. Loves full sun; let the soil dry a little between waterings.',
 3.90, 20, 'thyme.jpg', 0, 1, 4, 2, 5),
(3, 'Parsley',
 'Fresh kitchen herb with green, curly leaves. Likes a bright spot; keep the soil slightly moist.',
 3.40, 2, 'parsley.jpg', 0, 1, 3, 4, 4),
(3, 'Lavender',
 'Herb with purple flowers and a calming smell. Needs full sun; let the soil dry between waterings.',
 5.90, 11, 'lavender.jpg', 1, 1, 3, 2, 5);

-- Pots & planters (category 4)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(4, 'Terracotta jug',
 'Handmade terracotta jug with a handle. Nice as a vase for dried flowers or as decoration.',
 12.90, 25, 'terracotta-jug.jpg', 0, 1),
(4, 'Woven plant basket',
 'Natural woven basket for a pot up to 18 cm. Put a pot with a saucer inside, the basket is not waterproof. Basket only, plant not included.',
 16.90, 4, 'plant-basket.jpg', 0, 1),
(4, 'Wooden plant stand',
 'Wooden stand that lifts one pot off the floor. Stand only, pot and plant not included.',
 29.90, 7, 'plant-stand.jpg', 0, 1);

-- Care & tools (category 5)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(5, 'Plant mister',
 'Green glass spray bottle with a metal pump for a fine water mist on the leaves.',
 9.90, 18, 'plant-mister.jpg', 0, 1),
(5, 'Pruning shears',
 'Small, sharp shears for cutting stems and dry leaves.',
 12.90, 1, 'pruning-shears.jpg', 0, 1),
(5, 'Gardening gloves',
 'Soft gardening gloves that keep your hands clean and safe when you repot plants. One size.',
 7.90, 30, 'garden-gloves.jpg', 0, 1);


-- ---------------------------------------------------------------------
-- 4. Test users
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
