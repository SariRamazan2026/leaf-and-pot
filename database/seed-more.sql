-- =====================================================================
-- Leaf & Pot - more products (seed-more.sql)
-- =====================================================================
-- This file adds 15 more products (3 per category),
-- so the shop has 30 products in total.
--
-- How to use it:
-- 1. leaf_and_pot.sql and seed.sql must already be imported
--    (seed.sql creates the 5 categories with the ids 1 to 5).
-- 2. Import this file ONCE in phpMyAdmin.
--
-- Important: import this file only once.
-- Product names don't have to be unique in the database,
-- so a second import does NOT give an error - it adds every
-- product a second time. If that happens: delete the copies
-- in phpMyAdmin, or start again with leaf_and_pot.sql + seed.sql
-- + seed-more.sql.
--
-- The image files are in images/products/ (same names as below).
-- =====================================================================

-- Use our database, so phpMyAdmin knows where to put the data
-- (same line as in leaf_and_pot.sql and seed.sql).
USE leaf_and_pot;

-- Same rules as in seed.sql:
-- category_id: 1 Indoor plants, 2 Succulents & cacti, 3 Herbs,
--              4 Pots & planters, 5 Care & tools (ids from seed.sql)
-- id:          we leave it out, the database gives the next free number
--              (so it also works if someone already added products).
-- description: plants get light and water needs,
--              pots and tools say clearly what is sold.
-- image:       only the file name, the files are in images/products/.
-- stock:       some values are low on purpose (0 to 5).
-- is_featured: 1 = shown on the home page, 0 = not shown there.
-- is_active:   1 = visible in the shop.
-- created_at:  we leave it out, the database fills in the current time.

-- Indoor plants (category 1)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(1, 'Strelitzia',
 'Bird of paradise with big leaves and orange-blue flowers. Needs bright light with some sun; water when the top few cm of soil are dry.',
 24.90, 9, 'strelitzia.jpg', 0, 1),
(1, 'Peace lily',
 'Plant with dark green leaves and white flowers. Likes low to medium indirect light; keep the soil slightly moist.',
 17.90, 3, 'peace-lily.jpg', 1, 1),
(1, 'Rubber plant',
 'Tall plant with big, shiny leaves. Likes bright, indirect light; water when the top few cm of soil are dry.',
 22.90, 6, 'rubber-plant.jpg', 0, 1);

-- Succulents & cacti (category 2)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(2, 'Jade plant',
 'Succulent with thick, round leaves like little coins. Needs lots of bright light; water only when the soil is completely dry.',
 8.90, 14, 'jade-plant.jpg', 0, 1),
(2, 'Haworthia',
 'Small succulent with white stripes on its pointed leaves. Likes bright, indirect light; water every 2-3 weeks.',
 5.90, 0, 'haworthia.jpg', 0, 1),
(2, 'Golden barrel cactus',
 'Round cactus with golden spines. Needs full sun; water very little, mostly in summer.',
 11.90, 5, 'golden-barrel-cactus.jpg', 0, 1);

-- Herbs (category 3)
INSERT INTO products (category_id, name, description, price, stock, image, is_featured, is_active) VALUES
(3, 'Thyme',
 'Small herb with tiny, fragrant leaves for cooking. Loves full sun; let the soil dry a little between waterings.',
 3.90, 20, 'thyme.jpg', 0, 1),
(3, 'Parsley',
 'Fresh kitchen herb with green, curly leaves. Likes a bright spot; keep the soil slightly moist.',
 3.40, 2, 'parsley.jpg', 0, 1),
(3, 'Lavender',
 'Herb with purple flowers and a calming smell. Needs full sun; let the soil dry between waterings.',
 5.90, 11, 'lavender.jpg', 1, 1);

-- Pots & planters (category 4)
-- TODO after the photos: if a photo shows a plant inside,
-- the description must say "... only, plant not included."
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
