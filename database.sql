CREATE DATABASE IF NOT EXISTS nuit_lune CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nuit_lune;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  slug VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 20,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(30) NOT NULL,
  address TEXT NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  coupon_code VARCHAR(40) NULL,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  payment_method ENUM('cod','bank_transfer','card') NOT NULL DEFAULT 'cod',
  payment_status ENUM('pending','awaiting_verification','paid') NOT NULL DEFAULT 'pending',
  payment_reference VARCHAR(120) NULL,
  status ENUM('new','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO categories (name, slug) VALUES
('Jewelry', 'jewelry'), ('Gifts', 'gifts');

INSERT INTO products (category_id, name, description, price, image, stock) VALUES
(1,'Elegant Silver Ring','A timeless silver ring for every occasion.',89.00,'imgs/ring1-489431609-1024x1024.jpg',20),
(1,'Silver Necklace','A delicate necklace with a classic finish.',110.00,'imgs/nec-LUapVlCxqn8-unsplash.jpg',20),
(1,'Classic Bracelet','An elegant bracelet for everyday wear.',110.00,'imgs/ring3-KXwGJlXO1Vg-unsplash.jpg',20),
(1,'Classic Watch','A refined watch with a timeless look.',110.00,'imgs/watch-daoust-MW2PqPz7vCw-unsplash.jpg',20),
(1,'Gold Ring','A polished gold ring that makes a statement.',110.00,'imgs/ring2-yEJwDxAoHc0-unsplash.jpg',20),
(1,'Classic Bracelet','A classic bracelet with an elegant finish.',110.00,'imgs/ring4-Q8ZfNg6zQ9o-unsplash.jpg',20),
(1,'Gold Bracelet','A graceful gold bracelet.',95.00,'imgs/b1-_45j01M-wRI-unsplash.jpg',20),
(1,'Luxury Watch','A luxurious accessory for special occasions.',210.00,'imgs/ring2-hS4BFPJG1l4-unsplash (1).jpg',20),
(2,'Timeless Duo','A carefully curated jewelry gift set in a signature velvet box.',99.00,'imgs/atoq-FLRszx0SRuM-unsplash (1).jpg',20),
(2,'Love Letter Set','A delicate keepsake piece paired with a handwritten-style gift card.',139.00,'imgs/1.jpg',20),
(2,'Pearl & Gold Gift Box','Luminous pearl drop earrings presented in our ivory ribbon box.',165.00,'DIOR/dior10.jpeg',20),
(2,'Crystal Pendant Coffret','A sparkling crystal pendant necklace ready for unforgettable moments.',189.00,'DIOR/dior1.jpeg',20),
(2,'Maison Signature Trio','Classic pearl button earrings curated for timeless elegance.',175.00,'CHANEL/chanal1 (1).jpeg',20),
(2,'Golden Evening Set','A refined luxury gift edition crafted for celebrations and anniversaries.',220.00,'CARTIER/cartier1.jpeg',20);


CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_products_cat_active ON products (category_id, is_active);
CREATE INDEX idx_orders_user_id ON orders (user_id);
CREATE INDEX idx_orders_status ON orders (status);

CREATE TABLE IF NOT EXISTS coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  discount_percent TINYINT UNSIGNED NOT NULL,
  min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO coupons (code, discount_percent, min_order_amount, is_active) VALUES
('NUIT10', 10, 0.00, 1),
('GIFT15', 15, 150.00, 1),
('VIP20', 20, 300.00, 1);

CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_key VARCHAR(120) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reviewer_name VARCHAR(150) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reviews_product_key (product_key),
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
