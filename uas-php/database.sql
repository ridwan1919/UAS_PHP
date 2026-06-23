CREATE DATABASE IF NOT EXISTS belajar_php
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE belajar_php;

DROP TABLE IF EXISTS products;

CREATE TABLE products (
    id      INT             AUTO_INCREMENT PRIMARY KEY,
    code    VARCHAR(20)     UNIQUE NOT NULL,
    name    VARCHAR(100)    NOT NULL,
    price   DECIMAL(10,2)   NOT NULL,
    stock   INT             DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (code, name, price, stock) VALUES
    ('BRG001', 'Laptop ASUS ROG',        15000000.00, 10),
    ('BRG002', 'Mouse Logitech G502',       850000.00, 25),
    ('BRG003', 'Keyboard Keychron K2',     1200000.00, 15),
    ('BRG004', 'Monitor Samsung 27"',      5500000.00,  8),
    ('BRG005', 'Headphone Sony XM5',       3800000.00, 12);
