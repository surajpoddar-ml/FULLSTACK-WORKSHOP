-- =============================================================================
-- Week 3 Tutorial: Advanced Database (Exercises 3 - 8)
-- Run inside your personal database in phpMyAdmin (NOT information_schema).
-- =============================================================================

-- Clean up existing view/tables if re-running this script
DROP VIEW IF EXISTS kathmandu_orders;
DROP TABLE IF EXISTS Orders;
DROP TABLE IF EXISTS CustomerPhones;
DROP TABLE IF EXISTS Products;
DROP TABLE IF EXISTS Customers;

-- =============================================================================
-- Exercise 3: Build the Four Tables and Insert Sample Data
-- =============================================================================

CREATE TABLE Customers (
    CustomerID INT AUTO_INCREMENT PRIMARY KEY,
    CustomerName VARCHAR(100) NOT NULL,
    CustomerCity VARCHAR(100) NOT NULL
);

CREATE TABLE CustomerPhones (
    PhoneID INT AUTO_INCREMENT PRIMARY KEY,
    CustomerID INT NOT NULL,
    PhoneNumber VARCHAR(20) NOT NULL,
    FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE Products (
    ProductID INT AUTO_INCREMENT PRIMARY KEY,
    ProductName VARCHAR(100) NOT NULL,
    Price DECIMAL(10, 2) NOT NULL
);

CREATE TABLE Orders (
    OrderID INT PRIMARY KEY,
    CustomerID INT NOT NULL,
    ProductID INT NOT NULL,
    FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    FOREIGN KEY (ProductID) REFERENCES Products(ProductID)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
);

-- Insert Customers (including Anisha Gurung with no orders for Exercises 4 & 5)
INSERT INTO Customers (CustomerID, CustomerName, CustomerCity) VALUES
(1, 'Sunita Rai', 'Kathmandu'),
(2, 'Rajan Thapa', 'Pokhara'),
(3, 'Anisha Gurung', 'Kathmandu');

-- Insert CustomerPhones (atomic phone numbers; Sunita's two numbers split)
INSERT INTO CustomerPhones (CustomerID, PhoneNumber) VALUES
(1, '9841000001'),
(1, '9841000009'),
(2, '9862000002'),
(3, '9851000003');

-- Insert Products
INSERT INTO Products (ProductID, ProductName, Price) VALUES
(1, 'Wireless Mouse', 850.00),
(2, 'USB-C Cable', 350.00);

-- Insert Orders (matching Table 01; Anisha Gurung has no order)
INSERT INTO Orders (OrderID, CustomerID, ProductID) VALUES
(101, 1, 1),
(102, 1, 2),
(103, 2, 1);

-- =============================================================================
-- Exercise 4: Practice INNER JOIN
-- Start with Customers, join Orders on CustomerID, then join Products on ProductID.
-- Expected: Anisha Gurung does NOT appear because she has no matching order.
-- =============================================================================

SELECT
    c.CustomerID,
    c.CustomerName,
    c.CustomerCity,
    o.OrderID,
    p.ProductName,
    p.Price
FROM Customers AS c
INNER JOIN Orders AS o
    ON c.CustomerID = o.CustomerID
INNER JOIN Products AS p
    ON o.ProductID = p.ProductID
ORDER BY o.OrderID;

-- =============================================================================
-- Exercise 5: Practice LEFT JOIN
-- Start with Customers and LEFT JOIN Orders on CustomerID.
-- Expected: Anisha Gurung appears with NULL in her OrderID column.
-- =============================================================================

SELECT
    c.CustomerID,
    c.CustomerName,
    c.CustomerCity,
    o.OrderID
FROM Customers AS c
LEFT JOIN Orders AS o
    ON c.CustomerID = o.CustomerID
ORDER BY c.CustomerID, o.OrderID;

-- =============================================================================
-- Exercise 6: Create a JOIN View
-- View combining Customers, Orders, and Products filtered to Kathmandu.
-- =============================================================================

CREATE OR REPLACE VIEW kathmandu_orders AS
SELECT
    c.CustomerName,
    c.CustomerCity,
    o.OrderID,
    p.ProductName,
    p.Price
FROM Customers AS c
INNER JOIN Orders AS o
    ON c.CustomerID = o.CustomerID
INNER JOIN Products AS p
    ON o.ProductID = p.ProductID
WHERE c.CustomerCity = 'Kathmandu';

-- Query the newly created view
SELECT * FROM kathmandu_orders;

-- =============================================================================
-- Exercise 7: Practice Aggregation Functions (6 Queries)
-- =============================================================================

-- 1. COUNT: Total number of orders placed
SELECT COUNT(*) AS TotalOrders
FROM Orders;

-- 2. SUM: Total revenue across all orders
SELECT SUM(p.Price) AS TotalRevenue
FROM Orders AS o
INNER JOIN Products AS p
    ON o.ProductID = p.ProductID;

-- 3. AVG: Average order price
SELECT ROUND(AVG(p.Price), 2) AS AverageOrderPrice
FROM Orders AS o
INNER JOIN Products AS p
    ON o.ProductID = p.ProductID;

-- 4. MAX: Highest product price in the catalogue
SELECT MAX(Price) AS HighestProductPrice
FROM Products;

-- 5. MIN: Lowest product price in the catalogue
SELECT MIN(Price) AS LowestProductPrice
FROM Products;

-- 6. GROUP BY: Order count and total spending grouped by CustomerCity
SELECT
    c.CustomerCity,
    COUNT(o.OrderID) AS OrderCount,
    SUM(p.Price) AS TotalSpent,
    ROUND(AVG(p.Price), 2) AS AverageOrderPrice
FROM Customers AS c
INNER JOIN Orders AS o
    ON c.CustomerID = o.CustomerID
INNER JOIN Products AS p
    ON o.ProductID = p.ProductID
GROUP BY c.CustomerCity;

-- =============================================================================
-- Exercise 8: CTE - Without and With
-- Goal: Find customers whose total order spending is above the average
--       customer total spending.
-- =============================================================================

-- Version A: Without a CTE (using a derived subquery)
SELECT
    c.CustomerID,
    c.CustomerName,
    c.CustomerCity,
    SUM(p.Price) AS TotalSpent
FROM Customers AS c
INNER JOIN Orders AS o
    ON c.CustomerID = o.CustomerID
INNER JOIN Products AS p
    ON o.ProductID = p.ProductID
GROUP BY c.CustomerID, c.CustomerName, c.CustomerCity
HAVING SUM(p.Price) > (
    SELECT AVG(customer_totals.TotalSpent)
    FROM (
        SELECT SUM(p2.Price) AS TotalSpent
        FROM Orders AS o2
        INNER JOIN Products AS p2
            ON o2.ProductID = p2.ProductID
        GROUP BY o2.CustomerID
    ) AS customer_totals
);

-- Version B: With a CTE (WITH clause) - identical result, cleaner structure
WITH CustomerOrderTotals AS (
    SELECT
        c.CustomerID,
        c.CustomerName,
        c.CustomerCity,
        SUM(p.Price) AS TotalSpent
    FROM Customers AS c
    INNER JOIN Orders AS o
        ON c.CustomerID = o.CustomerID
    INNER JOIN Products AS p
        ON o.ProductID = p.ProductID
    GROUP BY c.CustomerID, c.CustomerName, c.CustomerCity
)
SELECT
    CustomerID,
    CustomerName,
    CustomerCity,
    TotalSpent
FROM CustomerOrderTotals
WHERE TotalSpent > (
    SELECT AVG(TotalSpent)
    FROM CustomerOrderTotals
);
