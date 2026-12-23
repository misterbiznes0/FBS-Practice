SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS terminal_fbs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terminal_fbs;
SET default_storage_engine=InnoDB;
CREATE TABLE roles(id INT PRIMARY KEY, title VARCHAR(40) NOT NULL);
CREATE TABLE statuses(id INT PRIMARY KEY, title VARCHAR(40) NOT NULL);
CREATE TABLE markets(id INT PRIMARY KEY, title VARCHAR(50) NOT NULL);
CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 role_id INT NOT NULL DEFAULT 2,
 login VARCHAR(40) UNIQUE NOT NULL,
 name VARCHAR(100) NOT NULL,
 phone VARCHAR(12) NOT NULL,
 email VARCHAR(120) UNIQUE NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 FOREIGN KEY(role_id) REFERENCES roles(id)
);
CREATE TABLE products(
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 sku VARCHAR(50) NOT NULL,
 title VARCHAR(100) NOT NULL,
 stock INT NOT NULL CHECK(stock>=0),
 UNIQUE(user_id,sku),
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE orders(
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 market_id INT NOT NULL,
 status_id INT NOT NULL DEFAULT 1,
 reference VARCHAR(50) NOT NULL,
 code CHAR(16) NOT NULL UNIQUE,
 due_date DATE NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(user_id,market_id,reference),
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(market_id) REFERENCES markets(id),
 FOREIGN KEY(status_id) REFERENCES statuses(id)
);
CREATE TABLE items(
 order_id INT NOT NULL,
 product_id INT NOT NULL,
 qty INT NOT NULL CHECK(qty>0),
 PRIMARY KEY(order_id,product_id),
 FOREIGN KEY(order_id) REFERENCES orders(id),
 FOREIGN KEY(product_id) REFERENCES products(id)
);
CREATE TABLE reviews(
 order_id INT PRIMARY KEY,
 stars TINYINT NOT NULL CHECK(stars BETWEEN 1 AND 5),
 body VARCHAR(600) NOT NULL,
 FOREIGN KEY(order_id) REFERENCES orders(id)
);
INSERT INTO roles VALUES(1,'Сотрудник склада'),(2,'Продавец');
INSERT INTO statuses VALUES(1,'Новый'),(2,'В сборке'),(3,'Упакован'),(4,'Отгружен'),(5,'Отменён');
INSERT INTO markets VALUES(1,'Ozon'),(2,'Wildberries'),(3,'Яндекс Маркет');
INSERT INTO users(role_id,login,name,phone,email,password_hash) VALUES(1,'Dispatcher','Сотрудник склада','+79000000000','admin@example.com','$2y$10$ZsHgqC8qt05tYZJGRpMyV.6VQ6LBVw71Yz8Jns9rXCJmxHSp6Py0C');


