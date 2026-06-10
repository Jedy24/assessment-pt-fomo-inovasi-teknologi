CREATE DATABASE IF NOT EXISTS online_store;

USE online_store;

CREATE TABLE IF NOT EXISTS products(
    id INT AUTO_INCREMENT PRIMARY KEY,
    inventory INT NOT NULL
);

CREATE TABLE IF NOT EXISTS orders(
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    status VARCHAR(50)
);

-- Inject data produk dengan ID = 1 sebanyak 10 buah (stok)
INSERT INTO products (id, inventory)
SELECT 1, 10 WHERE NOT EXISTS (SELECT 1 FROM products WHERE id = 1);