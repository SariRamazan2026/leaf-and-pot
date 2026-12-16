-- =========================================================
-- Leaf & Pot – add the wishlist table to an EXISTING database
-- Use this if you don't want to import leaf_and_pot.sql again
-- (that would delete your test orders).
-- phpMyAdmin: choose the database leaf_and_pot → "Import" → this file
-- =========================================================

USE leaf_and_pot;

CREATE TABLE IF NOT EXISTS wishlist_items (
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
