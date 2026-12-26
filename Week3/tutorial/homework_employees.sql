-- =============================================================================
-- Week 3 Homework: Applying Exercises 4 - 8 to the `employees` Sample Database
-- Dataset: https://github.com/datacharmer/test_db
-- Run after importing employees.sql into MySQL/MariaDB.
-- =============================================================================

USE employees;

-- =============================================================================
-- Explore Schema (Tables, Columns, Primary Keys, Foreign Keys)
-- =============================================================================

SHOW TABLES;

SELECT
    TABLE_NAME,
    COLUMN_NAME,
    COLUMN_KEY,
    DATA_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'employees'
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'employees'
  AND REFERENCED_TABLE_NAME IS NOT NULL;

-- =============================================================================
-- Homework Exercise 4: INNER JOIN
-- Join employees -> dept_emp -> departments for current department assignments
-- (to_date = '9999-01-01' represents current records in test_db).
-- =============================================================================

SELECT
    e.emp_no,
    CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
    d.dept_no,
    d.dept_name,
    de.from_date
FROM employees AS e
INNER JOIN dept_emp AS de
    ON e.emp_no = de.emp_no
INNER JOIN departments AS d
    ON de.dept_no = d.dept_no
WHERE de.to_date = '9999-01-01'
LIMIT 20;

-- =============================================================================
-- Homework Exercise 5: LEFT JOIN
-- Connect employees with dept_manager; employees who have never managed
-- a department appear with NULL in dept_no.
-- =============================================================================

SELECT
    e.emp_no,
    CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
    dm.dept_no AS managed_dept_no,
    dm.from_date AS manager_since
FROM employees AS e
LEFT JOIN dept_manager AS dm
    ON e.emp_no = dm.emp_no
ORDER BY dm.dept_no IS NULL, e.emp_no
LIMIT 25;

-- =============================================================================
-- Homework Exercise 6: Create a JOIN View
-- View showing current employees in the 'Development' department with their
-- current salary.
-- =============================================================================

CREATE OR REPLACE VIEW development_current_employees AS
SELECT
    e.emp_no,
    CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
    d.dept_name,
    s.salary
FROM employees AS e
INNER JOIN dept_emp AS de
    ON e.emp_no = de.emp_no
INNER JOIN departments AS d
    ON de.dept_no = d.dept_no
INNER JOIN salaries AS s
    ON e.emp_no = s.emp_no
WHERE d.dept_name = 'Development'
  AND de.to_date = '9999-01-01'
  AND s.to_date = '9999-01-01';

-- Verify the view
SELECT *
FROM development_current_employees
LIMIT 20;

-- =============================================================================
-- Homework Exercise 7: Aggregation Functions (6 Queries)
-- =============================================================================

-- 1. COUNT: Total number of employees
SELECT COUNT(*) AS total_employees
FROM employees;

-- 2. SUM: Total current payroll across all active salary records
SELECT SUM(salary) AS total_current_payroll
FROM salaries
WHERE to_date = '9999-01-01';

-- 3. AVG: Average current salary
SELECT ROUND(AVG(salary), 2) AS average_current_salary
FROM salaries
WHERE to_date = '9999-01-01';

-- 4. MAX: Highest current salary
SELECT MAX(salary) AS highest_current_salary
FROM salaries
WHERE to_date = '9999-01-01';

-- 5. MIN: Lowest current salary
SELECT MIN(salary) AS lowest_current_salary
FROM salaries
WHERE to_date = '9999-01-01';

-- 6. GROUP BY: Current employee count and salary summary per department
SELECT
    d.dept_name,
    COUNT(e.emp_no) AS employee_count,
    ROUND(AVG(s.salary), 2) AS avg_salary,
    MIN(s.salary) AS min_salary,
    MAX(s.salary) AS max_salary
FROM departments AS d
INNER JOIN dept_emp AS de
    ON d.dept_no = de.dept_no
INNER JOIN employees AS e
    ON de.emp_no = e.emp_no
INNER JOIN salaries AS s
    ON e.emp_no = s.emp_no
WHERE de.to_date = '9999-01-01'
  AND s.to_date = '9999-01-01'
GROUP BY d.dept_name
ORDER BY avg_salary DESC;

-- =============================================================================
-- Homework Exercise 8: CTE - Without and With
-- Goal: Find departments whose average current salary is higher than the
--       company-wide average current salary.
-- =============================================================================

-- Version A: Without a CTE
SELECT
    d.dept_name,
    ROUND(AVG(s.salary), 2) AS dept_avg_salary
FROM departments AS d
INNER JOIN dept_emp AS de
    ON d.dept_no = de.dept_no
INNER JOIN salaries AS s
    ON de.emp_no = s.emp_no
WHERE de.to_date = '9999-01-01'
  AND s.to_date = '9999-01-01'
GROUP BY d.dept_name
HAVING AVG(s.salary) > (
    SELECT AVG(salary)
    FROM salaries
    WHERE to_date = '9999-01-01'
)
ORDER BY dept_avg_salary DESC;

-- Version B: With a CTE (WITH clause)
WITH CurrentDepartmentSalaries AS (
    SELECT
        d.dept_name,
        s.salary
    FROM departments AS d
    INNER JOIN dept_emp AS de
        ON d.dept_no = de.dept_no
    INNER JOIN salaries AS s
        ON de.emp_no = s.emp_no
    WHERE de.to_date = '9999-01-01'
      AND s.to_date = '9999-01-01'
),
DepartmentAverages AS (
    SELECT
        dept_name,
        AVG(salary) AS dept_avg_salary
    FROM CurrentDepartmentSalaries
    GROUP BY dept_name
)
SELECT
    dept_name,
    ROUND(dept_avg_salary, 2) AS dept_avg_salary
FROM DepartmentAverages
WHERE dept_avg_salary > (
    SELECT AVG(salary)
    FROM salaries
    WHERE to_date = '9999-01-01'
)
ORDER BY dept_avg_salary DESC;
