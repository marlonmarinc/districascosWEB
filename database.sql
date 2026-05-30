CREATE DATABASE IF NOT EXISTS districascos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE districascos;

-- Usuarios admin
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100),
  role ENUM('admin','editor') DEFAULT 'editor',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categorías
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  icon VARCHAR(10),
  description TEXT,
  sort_order INT DEFAULT 0
);

-- Productos
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  brand VARCHAR(100) NOT NULL,
  name VARCHAR(200) NOT NULL,
  description TEXT,
  price INT NOT NULL DEFAULT 0,
  old_price INT DEFAULT NULL,
  image VARCHAR(500),
  badge VARCHAR(50),
  stock INT NOT NULL DEFAULT 0,
  featured TINYINT(1) DEFAULT 0,
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Pedidos
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(150) NOT NULL,
  customer_phone VARCHAR(30) NOT NULL,
  customer_email VARCHAR(150),
  customer_address TEXT NOT NULL,
  customer_city VARCHAR(100) NOT NULL,
  payment_method VARCHAR(50) NOT NULL,
  total INT NOT NULL DEFAULT 0,
  status ENUM('pendiente','procesado','enviado','entregado','cancelado') DEFAULT 'pendiente',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Detalles del pedido
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(200) NOT NULL,
  product_brand VARCHAR(100),
  quantity INT NOT NULL DEFAULT 1,
  price INT NOT NULL DEFAULT 0,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Datos iniciales
INSERT INTO users (username, password, full_name, role) VALUES
  ('admin', '$2y$10$7.dUHXZrkJRn3JDVzeAMhuarWa6W4zp36I2anA3hm/RJLNW64rX.y', 'Administrador', 'admin');

INSERT INTO categories (name, slug, icon, sort_order) VALUES
  ('Cascos', 'cascos', '🪖', 1),
  ('Chaquetas', 'chaquetas', '🧥', 2),
  ('Guantes', 'guantes', '🧤', 3),
  ('Pantalones', 'pantalones', '👖', 4);

INSERT INTO products (category_id, brand, name, price, old_price, image, badge, stock, featured) VALUES
  (1, 'X-TRONG', 'Casco X-TRONG Deportivo', 450000, 580000, 'img/xtrong1.jpeg', 'Oferta', 10, 1),
  (2, 'Shaft', 'Chaqueta Shaft Raptor', 620000, NULL, 'img/xtrong1.jpeg', '', 5, 1),
  (3, 'MT', 'Guantes MT Blade', 210000, NULL, 'img/xtrong1.jpeg', 'Nuevo', 15, 0),
  (1, 'HRO', 'Casco HRO Carbon', 1280000, NULL, 'img/xtrong1.jpeg', '', 3, 1),
  (4, 'Fox', 'Pantalón Fox Racing', 380000, 450000, 'img/xtrong1.jpeg', 'Oferta', 7, 0),
  (3, 'Alpinestars', 'Guantes Alpinestars SP-8', 320000, NULL, 'img/xtrong1.jpeg', '', 0, 0);
