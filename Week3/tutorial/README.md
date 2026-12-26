# Week 3 Tutorial — Advanced Database

## Exercise 1: Spot the Anomalies

Given **Table 01: Orders**:

| OrderID | CustomerName | CustomerPhone | CustomerCity | ProductName | Price |
|---|---|---|---|---|---|
| 101 | Sunita Rai | 9841000001 | Kathmandu | Wireless Mouse | 850 |
| 102 | Sunita Rai | 9841000001,9841000009 | Kathmandu | USB-C Cable | 350 |
| 103 | Rajan Thapa | 9862000002 | Pokhara | Wireless Mouse | 850 |

### Answers

- **Q1. Sunita changes her phone number. What goes wrong if only one row gets updated?**  
  An **Update Anomaly** occurs. Sunita Rai appears in multiple rows (Orders `101` and `102`). Updating only one row leaves conflicting phone numbers in the database for the same customer, creating data inconsistency. In addition, row `102` stores two phone numbers in a single cell (`9841000001,9841000009`), making partial updates error-prone.

- **Q2. A new customer wants to register before ordering anything. Can this table hold them?**  
  **No** — this is an **Insertion Anomaly**. `OrderID` is the primary key of this table and cannot be `NULL`, and the table mixes customer data with order/product data. You cannot insert a new customer unless you also fabricate a fake order.

- **Q3. Rajan's order 103 gets cancelled and deleted. What else disappears with it?**  
  A **Deletion Anomaly** occurs. Because order `103` is the only row containing Rajan Thapa's details, deleting that order also permanently deletes Rajan's customer record (`Rajan Thapa`, phone `9862000002`, city `Pokhara`).

---

## Exercise 2: Normalize It (1NF → 2NF → 3NF)

### Step 1: First Normal Form (1NF)
**Rules:**
- Every column must contain only atomic (single) values.
- No repeating groups or comma-separated lists.
- Every row must be uniquely identifiable by a primary key.

**Changes made:**
- Split Sunita's `CustomerPhone` value (`9841000001,9841000009`) into atomic phone values so each cell holds a single phone number.
- If kept in a single flat table, the composite key `(OrderID, CustomerPhone)` uniquely identifies each row:

| OrderID (PK) | CustomerPhone (PK) | CustomerName | CustomerCity | ProductName | Price |
|---|---|---|---|---|---|
| 101 | 9841000001 | Sunita Rai | Kathmandu | Wireless Mouse | 850 |
| 102 | 9841000001 | Sunita Rai | Kathmandu | USB-C Cable | 350 |
| 102 | 9841000009 | Sunita Rai | Kathmandu | USB-C Cable | 350 |
| 103 | 9862000002 | Rajan Thapa | Pokhara | Wireless Mouse | 850 |

---

### Step 2: Second Normal Form (2NF)
**Rules:**
- Must already be in 1NF.
- Every non-key attribute must depend on the **entire** primary key (no partial dependencies).

**Changes made:**
- With composite key `(OrderID, CustomerPhone)`, `CustomerName`, `CustomerCity`, `ProductName`, and `Price` depend only on `OrderID` (not on `CustomerPhone`).
- Separating phone numbers into their own table (`CustomerPhones`) removes the partial dependency and prevents repeating order rows per phone number.
- Separating distinct entities into their own tables gives each table a single-column primary key (`CustomerID`, `ProductID`, `OrderID`, `PhoneID`), eliminating all partial dependencies.

---

### Step 3: Third Normal Form (3NF)
**Rules:**
- Must already be in 2NF.
- No transitive dependencies (every non-key attribute must depend **only** and **directly** on its table's primary key).

**Changes made:**
- In `Orders`, `CustomerName` and `CustomerCity` depend on `CustomerID` (not `OrderID`), and `ProductName` and `Price` depend on `ProductID` (not `OrderID`).
- Move customer attributes into `Customers`, phone numbers into `CustomerPhones`, and product attributes into `Products`. `Orders` keeps only `OrderID` and the foreign keys `CustomerID` and `ProductID`.

---

### Final 4-Table Schema (3NF)

1. **`Customers`**
   - `CustomerID` (`INT`, **PK**)
   - `CustomerName` (`VARCHAR(100)`, `NOT NULL`)
   - `CustomerCity` (`VARCHAR(100)`, `NOT NULL`)

2. **`CustomerPhones`**
   - `PhoneID` (`INT`, **PK**)
   - `CustomerID` (`INT`, **FK** → `Customers.CustomerID`)
   - `PhoneNumber` (`VARCHAR(20)`, `NOT NULL`)

3. **`Products`**
   - `ProductID` (`INT`, **PK**)
   - `ProductName` (`VARCHAR(100)`, `NOT NULL`)
   - `Price` (`DECIMAL(10, 2)`, `NOT NULL`)

4. **`Orders`**
   - `OrderID` (`INT`, **PK**)
   - `CustomerID` (`INT`, **FK** → `Customers.CustomerID`)
   - `ProductID` (`INT`, **FK** → `Products.ProductID`)

> **Lossless Join Check:** Joining `Customers`, `CustomerPhones`, `Orders`, and `Products` on `CustomerID` and `ProductID` reconstructs all original order, customer, phone, and product details without losing any data.

---

## Exercises 3–8: phpMyAdmin SQL Script

1. Open [phpMyAdmin](https://fullstack.bicnepal.edu.np/phpmyadmin/).
2. Select your personal database (named after your username — **do not** select `information_schema`).
3. Open the **SQL** tab and run the queries from [schema_and_exercises.sql](schema_and_exercises.sql) section by section.

### Summary of Exercises in `schema_and_exercises.sql`
- **Exercise 3**: Creates `Customers`, `CustomerPhones`, `Products`, and `Orders` with primary and foreign keys, inserts Table 01 sample data, and inserts **Anisha Gurung** into `Customers` with no orders.
- **Exercise 4 (`INNER JOIN`)**: Joins `Customers` → `Orders` → `Products`. Returns 3 order rows; Anisha Gurung is excluded because she has no matching order.
- **Exercise 5 (`LEFT JOIN`)**: Left-joins `Customers` → `Orders`. Returns all customers including Anisha Gurung with `OrderID = NULL`.
- **Exercise 6 (`CREATE VIEW`)**: Creates `kathmandu_orders` joining `Customers`, `Orders`, and `Products` filtered by `CustomerCity = 'Kathmandu'`, then queries the view.
- **Exercise 7 (Aggregations)**: Six aggregate queries using `COUNT`, `SUM`, `AVG`, `MAX`, `MIN`, and `GROUP BY`.
- **Exercise 8 (CTE — Without and With)**: Compares a standard query using an inline subquery against an equivalent `WITH ... AS (...)` CTE query producing identical results.

---

## Homework: MySQL Employees Sample Database (`test_db`)

### Setup
1. Clone or download [datacharmer/test_db](https://github.com/datacharmer/test_db):
   ```bash
   git clone https://github.com/datacharmer/test_db.git
   cd test_db
   mysql -u <username> -p < employees.sql
   ```
   *(Or import `employees.sql` via MySQL CLI / phpMyAdmin.)*

### Key Tables & Relationships in `employees`
- `employees` (`emp_no` **PK**, `birth_date`, `first_name`, `last_name`, `gender`, `hire_date`)
- `departments` (`dept_no` **PK**, `dept_name`)
- `dept_emp` (`emp_no` **PK/FK** → `employees.emp_no`, `dept_no` **PK/FK** → `departments.dept_no`, `from_date`, `to_date`)
- `dept_manager` (`emp_no` **PK/FK** → `employees.emp_no`, `dept_no` **PK/FK** → `departments.dept_no`, `from_date`, `to_date`)
- `salaries` (`emp_no` **PK/FK** → `employees.emp_no`, `from_date` **PK**, `salary`, `to_date`)
- `titles` (`emp_no` **PK/FK** → `employees.emp_no`, `title` **PK**, `from_date` **PK**, `to_date`)

### Adapted Queries (Exercises 4–8)
See [homework_employees.sql](homework_employees.sql) for the adapted `INNER JOIN`, `LEFT JOIN`, `CREATE VIEW`, 6 aggregation queries, and CTE (without vs. with) queries tailored to the `employees` database.
