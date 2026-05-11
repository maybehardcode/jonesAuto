-- JonesAuto Database Setup
-- CPSC 3660 Winter 2026 - Hashem Alkadri
-- Run this once in phpMyAdmin to create all tables.
-- Make sure the 'jonesauto' database is selected first.

-- Drop tables in reverse dependency order (so foreign keys don't block drops)
DROP TABLE IF EXISTS repair_defaults;
DROP TABLE IF EXISTS book_price;
DROP TABLE IF EXISTS payment;
DROP TABLE IF EXISTS warranty_item;
DROP TABLE IF EXISTS warranty;
DROP TABLE IF EXISTS sale;
DROP TABLE IF EXISTS employment;
DROP TABLE IF EXISTS repair;
DROP TABLE IF EXISTS purchase;
DROP TABLE IF EXISTS car;
DROP TABLE IF EXISTS customer;
DROP TABLE IF EXISTS employee;

-- -------------------------------------------------------
-- EMPLOYEE
-- Covers both buyers (who attend auctions) and salespersons.
-- -------------------------------------------------------
CREATE TABLE employee (
    employee_id   INT AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    phone         VARCHAR(20),
    role          ENUM('buyer', 'salesperson') NOT NULL
);

-- -------------------------------------------------------
-- CUSTOMER
-- Person buying a car. Includes credit-tracking fields.
-- -------------------------------------------------------
CREATE TABLE customer (
    customer_id        INT AUTO_INCREMENT PRIMARY KEY,
    first_name         VARCHAR(50)  NOT NULL,
    last_name          VARCHAR(50)  NOT NULL,
    address            VARCHAR(100),
    city               VARCHAR(50),
    province           VARCHAR(50),
    postal_code        VARCHAR(10),
    phone              VARCHAR(20),
    dob                DATE,
    gender             ENUM('M', 'F', 'Other'),
    tax_id             VARCHAR(30),
    late_payment_count INT          DEFAULT 0,
    avg_days_late      DECIMAL(5,2) DEFAULT 0.00
);

-- -------------------------------------------------------
-- EMPLOYMENT
-- Current and past employers for a customer.
-- Used to contact them if JonesAuto needs to repossess.
-- -------------------------------------------------------
CREATE TABLE employment (
    employment_id    INT AUTO_INCREMENT PRIMARY KEY,
    customer_id      INT          NOT NULL,
    employer         VARCHAR(100) NOT NULL,
    title            VARCHAR(100),
    supervisor_phone VARCHAR(20),
    emp_address      VARCHAR(100),
    start_date       DATE,
    FOREIGN KEY (customer_id) REFERENCES customer(customer_id)
);

-- -------------------------------------------------------
-- CAR
-- The physical vehicle. Exists independently of who bought/sold it.
-- -------------------------------------------------------
CREATE TABLE car (
    car_id         INT AUTO_INCREMENT PRIMARY KEY,
    make           VARCHAR(50)  NOT NULL,
    model          VARCHAR(50)  NOT NULL,
    year           INT          NOT NULL,
    color          VARCHAR(30),
    mileage        INT,
    car_condition  VARCHAR(50),
    book_price     DECIMAL(10,2),
    style          VARCHAR(30),
    interior_color VARCHAR(30)
);

-- -------------------------------------------------------
-- PURCHASE
-- The event of buying a car at auction. One per car.
-- -------------------------------------------------------
CREATE TABLE purchase (
    purchase_id   INT AUTO_INCREMENT PRIMARY KEY,
    car_id        INT          NOT NULL UNIQUE,
    employee_id   INT,
    purchase_date DATE         NOT NULL,
    location      VARCHAR(100),
    seller        VARCHAR(100),
    is_auction    BOOLEAN      DEFAULT TRUE,
    price_paid    DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (car_id)      REFERENCES car(car_id),
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id)
);

-- -------------------------------------------------------
-- REPAIR
-- Problems found at purchase. Many per car.
-- Estimated cost recorded at purchase; actual cost filled in later.
-- -------------------------------------------------------
CREATE TABLE repair (
    repair_id      INT AUTO_INCREMENT PRIMARY KEY,
    car_id         INT          NOT NULL,
    problem_num    INT,
    description    VARCHAR(200),
    estimated_cost DECIMAL(10,2) DEFAULT 0.00,
    actual_cost    DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (car_id) REFERENCES car(car_id)
);

-- -------------------------------------------------------
-- SALE
-- Transaction connecting a car, customer, and salesperson.
-- -------------------------------------------------------
CREATE TABLE sale (
    sale_id        INT AUTO_INCREMENT PRIMARY KEY,
    car_id         INT           NOT NULL UNIQUE,
    customer_id    INT           NOT NULL,
    employee_id    INT           NOT NULL,
    sale_date      DATE          NOT NULL,
    sale_price     DECIMAL(10,2) NOT NULL,
    down_payment   DECIMAL(10,2) NOT NULL,
    financed_amount DECIMAL(10,2) NOT NULL,
    commission     DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (car_id)      REFERENCES car(car_id),
    FOREIGN KEY (customer_id) REFERENCES customer(customer_id),
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id)
);

-- -------------------------------------------------------
-- WARRANTY
-- A warranty sold alongside a sale.
-- Salesperson earns 25% commission; 1%/month interest if financed.
-- -------------------------------------------------------
CREATE TABLE warranty (
    warranty_id  INT AUTO_INCREMENT PRIMARY KEY,
    sale_id      INT           NOT NULL,
    employee_id  INT           NOT NULL,
    start_date   DATE          NOT NULL,
    total_cost   DECIMAL(10,2) NOT NULL,
    monthly_cost DECIMAL(10,2) DEFAULT 0.00,
    is_lump_sum  BOOLEAN       DEFAULT FALSE,
    commission   DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (sale_id)     REFERENCES sale(sale_id),
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id)
);

-- -------------------------------------------------------
-- WARRANTY_ITEM
-- Specific components covered by a warranty.
-- One warranty can cover multiple items.
-- -------------------------------------------------------
CREATE TABLE warranty_item (
    item_id      INT AUTO_INCREMENT PRIMARY KEY,
    warranty_id  INT           NOT NULL,
    component    VARCHAR(100)  NOT NULL,
    length_months INT          NOT NULL,
    deductible   DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (warranty_id) REFERENCES warranty(warranty_id)
);

-- -------------------------------------------------------
-- PAYMENT
-- Individual payments made by a customer toward a financed sale.
-- -------------------------------------------------------
CREATE TABLE payment (
    payment_id   INT AUTO_INCREMENT PRIMARY KEY,
    sale_id      INT           NOT NULL,
    date_due     DATE          NOT NULL,
    date_paid    DATE,
    amount_due   DECIMAL(10,2) NOT NULL,
    amount_paid  DECIMAL(10,2) DEFAULT 0.00,
    bank_account VARCHAR(50),
    FOREIGN KEY (sale_id) REFERENCES sale(sale_id)
);

-- -------------------------------------------------------
-- BOOK_PRICE
-- Industry reference price per make/model/year.
-- Auto-populated the first time a new model is purchased.
-- Buyers can look up or confirm the book price before bidding.
-- -------------------------------------------------------
CREATE TABLE book_price (
    book_price_id INT AUTO_INCREMENT PRIMARY KEY,
    make          VARCHAR(50)   NOT NULL,
    model         VARCHAR(50)   NOT NULL,
    year          INT           NOT NULL,
    book_price    DECIMAL(10,2) NOT NULL,
    UNIQUE KEY uq_book_price (make, model, year)
);

-- -------------------------------------------------------
-- REPAIR_DEFAULTS
-- Typical repair cost estimates by condition level and component.
-- Used in the repair form to suggest line items for a buyer.
-- Buyers can accept, adjust, or skip each suggestion.
-- -------------------------------------------------------
CREATE TABLE repair_defaults (
    repair_default_id INT AUTO_INCREMENT PRIMARY KEY,
    condition_level   ENUM('Excellent', 'Good', 'Fair', 'Poor') NOT NULL,
    component         VARCHAR(100)  NOT NULL,
    estimated_cost    DECIMAL(10,2) NOT NULL,
    description       VARCHAR(200)
);
