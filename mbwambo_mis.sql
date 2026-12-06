-- ============================================
-- MBWAMBO BOUTIQUE MIS - COMPLETE DATABASE
-- ============================================

-- Drop existing database if it exists (optional)
-- DROP DATABASE IF EXISTS mbwambo_mis;

-- Create database
CREATE DATABASE IF NOT EXISTS mbwambo_mis;
USE mbwambo_mis;

-- ============================================
-- 1. USERS TABLE
-- ============================================
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    full_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 2. PRODUCTS TABLE
-- ============================================
CREATE TABLE products (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    product_name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    unit_price DECIMAL(10,2) NOT NULL,
    quantity_in_stock INT DEFAULT 0,
    reorder_level INT DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 3. CUSTOMERS TABLE
-- ============================================
CREATE TABLE customers (
    customer_id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    join_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 4. SALES TABLE
-- ============================================
CREATE TABLE sales (
    sale_id INT PRIMARY KEY AUTO_INCREMENT,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    customer_id INT,
    total_amount DECIMAL(10,2) DEFAULT 0,
    user_id INT,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ============================================
-- 5. SALES DETAILS TABLE
-- ============================================
CREATE TABLE sales_details (
    sale_detail_id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT,
    product_id INT,
    quantity_sold INT,
    unit_price DECIMAL(10,2),
    line_total DECIMAL(10,2),
    FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- ============================================
-- 6. SAMPLE DATA
-- ============================================

-- Admin User (password: admin123)
INSERT INTO users (username, password, role, full_name) 
VALUES ('admin', MD5('admin123'), 'admin', 'Ombeni Mbwambo');

-- Staff User (password: staff123)
INSERT INTO users (username, password, role, full_name) 
VALUES ('staff', MD5('staff123'), 'staff', 'Sarah Staff');

-- Sample Products
INSERT INTO products (product_name, description, category, unit_price, quantity_in_stock, reorder_level) VALUES
('Classic T-Shirt', '100% Cotton, available in multiple colors', 'Clothing', 15.99, 50, 10),
('Blue Denim Jeans', 'Slim fit denim jeans', 'Clothing', 45.50, 30, 8),
('Leather Belt', 'Genuine cowhide leather belt', 'Accessories', 25.00, 20, 5),
('Running Shoes', 'Comfortable athletic running shoes', 'Footwear', 65.00, 15, 5),
('Polarized Sunglasses', 'UV400 protection sunglasses', 'Accessories', 35.50, 12, 4),
('Waterproof Backpack', '30L waterproof backpack with laptop compartment', 'Bags', 55.00, 10, 3),
('Wool Scarf', 'Soft wool blend scarf', 'Accessories', 22.00, 8, 3),
('Leather Wallet', 'Genuine leather bifold wallet', 'Accessories', 18.00, 25, 5),
('Sports Watch', 'Waterproof digital sports watch', 'Electronics', 85.00, 7, 2),
('Yoga Mat', 'Non-slip eco-friendly yoga mat', 'Sports', 30.00, 5, 2),
('Cotton Socks (3-pack)', 'Comfortable cotton socks, pack of 3', 'Clothing', 12.00, 40, 8),
('Cap', 'Classic baseball cap', 'Accessories', 14.50, 18, 4),
('Hoodie', 'Warm hooded sweatshirt', 'Clothing', 38.00, 12, 4),
('Sneakers', 'Casual canvas sneakers', 'Footwear', 42.00, 9, 3),
('Travel Bag', 'Durable travel duffel bag', 'Bags', 68.00, 4, 2),
('Belt Bag', 'Fashionable belt bag / fanny pack', 'Bags', 20.00, 6, 2),
('Flip Flops', 'Comfortable rubber flip flops', 'Footwear', 12.50, 22, 5),
('Keychain', 'Leather keychain with metal ring', 'Accessories', 8.00, 35, 5),
('Notebook', 'Hardcover lined notebook', 'Stationery', 10.00, 28, 5),
('Water Bottle', 'Stainless steel insulated water bottle', 'Sports', 22.00, 14, 3);

-- Sample Customers
INSERT INTO customers (first_name, last_name, phone, email, address) VALUES
('Sarah', 'Johnson', '+255 712 345 678', 'sarah.j@email.com', 'Plot 12, Kinondoni, Dar es Salaam'),
('Michael', 'Brown', '+255 765 432 109', 'michael.b@email.com', 'House 45, Njiro, Arusha'),
('Grace', 'Mwangi', '+255 754 321 987', 'grace.m@email.com', 'Mbugani Street, Mwanza'),
('David', 'Smith', '+255 688 123 456', 'david.s@email.com', 'Oysterbay, Dar es Salaam'),
('Maria', 'Lopez', '+255 789 654 321', 'maria.l@email.com', 'Kijichi, Dar es Salaam'),
('James', 'William', '+255 713 789 012', 'james.w@email.com', 'Mbezi, Dar es Salaam'),
('Patricia', 'Kimani', '+255 764 567 890', 'patricia.k@email.com', 'Kisutu, Dar es Salaam'),
('Robert', 'Ochieng', '+255 733 456 789', 'robert.o@email.com', 'Kisumu, Kenya'),
('Elizabeth', 'Tanzania', '+255 768 901 234', 'elizabeth.t@email.com', 'Gongo la Mboto, Dar es Salaam'),
('Charles', 'Mushi', '+255 756 789 012', 'charles.m@email.com', 'Soweto, Arusha');

-- Sample Sales (30 transactions with dates spread over the last 3 months)
-- We'll use a stored procedure to generate realistic sales data
-- This creates actual sales with proper inventory updates

DELIMITER //

CREATE PROCEDURE generate_sample_sales()
BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE sale_date DATE;
    DECLARE customer_id INT;
    DECLARE product_id INT;
    DECLARE qty INT;
    DECLARE price DECIMAL(10,2);
    DECLARE total DECIMAL(10,2);
    DECLARE sale_id INT;
    
    -- Loop to create 30 sales
    WHILE i < 30 DO
        -- Random date between 2026-04-01 and 2026-07-15
        SET sale_date = DATE_SUB('2026-07-15', INTERVAL FLOOR(RAND() * 105) DAY);
        -- Random customer (1-10) or NULL for walk-in
        SET customer_id = IF(RAND() > 0.3, FLOOR(RAND() * 10) + 1, NULL);
        
        -- Insert sale
        INSERT INTO sales (sale_date, customer_id, user_id, total_amount)
        VALUES (sale_date, customer_id, 1, 0);
        
        SET sale_id = LAST_INSERT_ID();
        SET total = 0;
        
        -- Add 1-4 items per sale
        SET @items = FLOOR(RAND() * 4) + 1;
        SET @j = 0;
        
        WHILE @j < @items DO
            SET product_id = FLOOR(RAND() * 20) + 1;
            SET qty = FLOOR(RAND() * 3) + 1;
            
            -- Get product price and update stock
            SELECT unit_price INTO price FROM products WHERE product_id = product_id;
            
            INSERT INTO sales_details (sale_id, product_id, quantity_sold, unit_price, line_total)
            VALUES (sale_id, product_id, qty, price, price * qty);
            
            -- Update inventory
            UPDATE products SET quantity_in_stock = quantity_in_stock - qty 
            WHERE product_id = product_id;
            
            SET total = total + (price * qty);
            SET @j = @j + 1;
        END WHILE;
        
        -- Update sale total
        UPDATE sales SET total_amount = total WHERE sale_id = sale_id;
        
        SET i = i + 1;
    END WHILE;
END //

DELIMITER ;

-- Execute the stored procedure to generate sample sales
CALL generate_sample_sales();

-- Drop the procedure after use
DROP PROCEDURE IF EXISTS generate_sample_sales;

-- ============================================
-- 7. USEFUL VIEWS
-- ============================================

-- View: Current inventory status with valuation
CREATE OR REPLACE VIEW vw_inventory_status AS
SELECT 
    product_id,
    product_name,
    category,
    unit_price,
    quantity_in_stock,
    reorder_level,
    quantity_in_stock * unit_price AS stock_value,
    CASE 
        WHEN quantity_in_stock = 0 THEN 'Out of Stock'
        WHEN quantity_in_stock <= reorder_level THEN 'Low Stock'
        ELSE 'In Stock'
    END AS status
FROM products
ORDER BY status DESC, quantity_in_stock ASC;

-- View: Monthly sales summary
CREATE OR REPLACE VIEW vw_monthly_sales AS
SELECT 
    DATE_FORMAT(sale_date, '%Y-%m') AS month,
    COUNT(*) AS transaction_count,
    COUNT(DISTINCT customer_id) AS unique_customers,
    COALESCE(SUM(total_amount), 0) AS total_revenue,
    COALESCE(AVG(total_amount), 0) AS avg_transaction
FROM sales
GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
ORDER BY month DESC;

-- View: Top 10 best selling products
CREATE OR REPLACE VIEW vw_top_products AS
SELECT 
    p.product_id,
    p.product_name,
    COUNT(sd.sale_detail_id) AS times_sold,
    SUM(sd.quantity_sold) AS total_quantity_sold,
    COALESCE(SUM(sd.line_total), 0) AS total_revenue
FROM products p
LEFT JOIN sales_details sd ON p.product_id = sd.product_id
GROUP BY p.product_id
ORDER BY total_revenue DESC
LIMIT 10;

-- View: Customer purchase history summary
CREATE OR REPLACE VIEW vw_customer_summary AS
SELECT 
    c.customer_id,
    c.first_name,
    c.last_name,
    c.phone,
    c.email,
    COUNT(s.sale_id) AS total_orders,
    COALESCE(SUM(s.total_amount), 0) AS total_spent,
    COALESCE(MAX(s.sale_date), c.join_date) AS last_purchase_date
FROM customers c
LEFT JOIN sales s ON c.customer_id = s.customer_id
GROUP BY c.customer_id;

-- ============================================
-- 8. INDEXES FOR PERFORMANCE
-- ============================================
CREATE INDEX idx_products_stock ON products(quantity_in_stock, reorder_level);
CREATE INDEX idx_sales_date ON sales(sale_date);
CREATE INDEX idx_sales_customer ON sales(customer_id);
CREATE INDEX idx_sales_user ON sales(user_id);
CREATE INDEX idx_sales_details_sale ON sales_details(sale_id);
CREATE INDEX idx_sales_details_product ON sales_details(product_id);

-- ============================================
-- 9. TRIGGER: Auto-update inventory on sale
-- ============================================
DELIMITER //

CREATE TRIGGER trg_update_inventory_after_sale
AFTER INSERT ON sales_details
FOR EACH ROW
BEGIN
    UPDATE products 
    SET quantity_in_stock = quantity_in_stock - NEW.quantity_sold 
    WHERE product_id = NEW.product_id;
END //

DELIMITER ;

-- ============================================
-- 10. FINAL: Verify data
-- ============================================
SELECT 'Database Setup Complete!' AS Status;
SELECT COUNT(*) AS Total_Users FROM users;
SELECT COUNT(*) AS Total_Products FROM products;
SELECT COUNT(*) AS Total_Customers FROM customers;
SELECT COUNT(*) AS Total_Sales FROM sales;
SELECT COUNT(*) AS Total_Sales_Details FROM sales_details;

-- ============================================
-- END OF SCRIPT
-- ============================================
