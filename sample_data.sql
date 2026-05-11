-- JonesAuto Sample Data
-- Run this in phpMyAdmin (jonesauto database selected) after setup.sql
--
-- IMPORTANT: Use TRUNCATE (not DELETE) to clear data before re-running.
-- TRUNCATE resets AUTO_INCREMENT to 1. DELETE does not.

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE payment;
TRUNCATE TABLE warranty_item;
TRUNCATE TABLE warranty;
TRUNCATE TABLE sale;
TRUNCATE TABLE repair;
TRUNCATE TABLE employment;
TRUNCATE TABLE purchase;
TRUNCATE TABLE car;
TRUNCATE TABLE customer;
TRUNCATE TABLE employee;
TRUNCATE TABLE book_price;
TRUNCATE TABLE repair_defaults;
SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------
-- EMPLOYEES: 2 buyers, 2 salespersons (IDs 1–4)
-- -------------------------------------------------------
INSERT INTO employee (first_name, last_name, phone, role) VALUES
('Camryn', 'Steeves', '403-111-0001', 'buyer'),
('Rogan',  'Gomes',   '403-111-0002', 'buyer'),
('Thomas', 'Monleon', '403-111-0003', 'salesperson'),
('Hashem', 'Alkadri', '403-111-0004', 'salesperson');

-- -------------------------------------------------------
-- CUSTOMERS (IDs 1–4)
-- -------------------------------------------------------
INSERT INTO customer (first_name, last_name, address, city, province, postal_code, phone, dob, gender, tax_id) VALUES
('Ahmad',    'A', '12 Maple St',  'Lethbridge', 'AB', 'T1H 1A1', '403-222-0001', '1985-06-14', 'M', 'SIN-001'),
('Nisreen',  'A', '34 Oak Ave',   'Lethbridge', 'AB', 'T1H 2B2', '403-222-0002', '1990-03-22', 'F', 'SIN-002'),
('Mohammad', 'A', '56 Pine Rd',   'Lethbridge', 'AB', 'T1H 3C3', '403-222-0003', '1978-11-05', 'M', 'SIN-003'),
('Malak',    'A', '78 Elm Blvd',  'Lethbridge', 'AB', 'T1H 4D4', '403-222-0004', '1995-08-30', 'F', 'SIN-004');

-- -------------------------------------------------------
-- EMPLOYMENT: one current employer per customer (IDs match customers 1–4)
-- -------------------------------------------------------
INSERT INTO employment (customer_id, employer, title, supervisor_phone, emp_address, start_date) VALUES
(1, 'Lethbridge College', 'Admin Assistant', '403-333-0001', '3000 College Dr',    '2018-09-01'),
(2, 'Canadian Tire',      'Store Manager',   '403-333-0002', '123 Mayor Magrath',  '2015-04-15'),
(3, 'City of Lethbridge', 'Clerk',           '403-333-0003', '910 4 Ave S',        '2020-01-10'),
(4, 'Tim Hortons',        'Shift Lead',      '403-333-0004', '500 University Dr',  '2022-06-01');

-- -------------------------------------------------------
-- CARS (IDs 1–8)
-- Budget = book_price - price_paid (maximum allowed repair spend)
-- -------------------------------------------------------
INSERT INTO car (make, model, year, color, mileage, car_condition, book_price, style, interior_color) VALUES
('Toyota',     'Camry',   2018, 'Silver', 85000,  'Good',      18500.00, 'Sedan', 'Black'),  -- budget $6500
('Honda',      'Civic',   2019, 'Blue',   62000,  'Excellent', 17000.00, 'Sedan', 'Grey'),   -- budget $5500
('Ford',       'F-150',   2017, 'Red',    110000, 'Fair',      22000.00, 'Truck', 'Black'),  -- budget $8000
('Chevrolet',  'Equinox', 2020, 'White',  45000,  'Excellent', 24000.00, 'SUV',   'Beige'),  -- budget $7000
('Nissan',     'Altima',  2016, 'Black',  95000,  'Good',      14000.00, 'Sedan', 'Black'),  -- budget $5000
('Toyota',     'RAV4',    2021, 'Grey',   30000,  'Excellent', 30000.00, 'SUV',   'Black'),  -- budget $8000  (on lot)
('Hyundai',    'Elantra', 2018, 'White',  70000,  'Good',      13000.00, 'Sedan', 'Grey'),   -- budget $4500  (on lot, OVER budget demo)
('Ford',       'Escape',  2019, 'Blue',   58000,  'Good',      19000.00, 'SUV',   'Black');  -- budget $6000  (on lot)

-- -------------------------------------------------------
-- PURCHASES (all 8 cars, buyers alternate: Camryn=1, Rogan=2)
-- -------------------------------------------------------
INSERT INTO purchase (car_id, employee_id, purchase_date, location, seller, is_auction, price_paid) VALUES
(1, 1, '2025-11-01', 'Calgary Auto Auction',  'AuctionCo',    TRUE, 12000.00),
(2, 1, '2025-11-03', 'Calgary Auto Auction',  'AuctionCo',    TRUE, 11500.00),
(3, 2, '2025-11-05', 'Edmonton Auto Auction', 'CarSales Inc', TRUE, 14000.00),
(4, 2, '2025-11-08', 'Edmonton Auto Auction', 'CarSales Inc', TRUE, 17000.00),
(5, 1, '2025-11-10', 'Calgary Auto Auction',  'AuctionCo',    TRUE,  9000.00),
(6, 2, '2025-11-12', 'Edmonton Auto Auction', 'Premier Auto', TRUE, 22000.00),
(7, 1, '2025-11-15', 'Calgary Auto Auction',  'AuctionCo',    TRUE,  8500.00),
(8, 2, '2025-11-18', 'Edmonton Auto Auction', 'CarSales Inc', TRUE, 13000.00);

-- -------------------------------------------------------
-- REPAIRS
-- Cars 1–5 (sold) have completed repairs (actual_cost filled in).
-- Cars 6–8 (on lot) have estimated costs only — work not yet done.
-- Car 7 (Elantra) is intentionally OVER its $4500 budget to demo the warning.
-- -------------------------------------------------------
INSERT INTO repair (car_id, problem_num, description, estimated_cost, actual_cost) VALUES
-- Car 1: Toyota Camry (budget $6500)
(1, 1, 'Hood scratches — repaint',          800.00,  750.00),
(1, 2, 'Broken tail light — replace',       350.00,  300.00),
-- Car 2: Honda Civic (budget $5500)
(2, 1, 'Interior fabric stain — clean',     200.00,  150.00),
(2, 2, 'Driver door dent — body work',      600.00,  580.00),
-- Car 3: Ford F-150 (budget $8000)
(3, 1, 'Cracked windshield — replace',     1200.00, 1150.00),
(3, 2, 'Surface rust on bed — treat',       900.00,  950.00),
(3, 3, 'Front bumper scuff — repaint',      400.00,  380.00),
-- Car 4: Chevrolet Equinox (budget $7000)
(4, 1, 'Side panel scratch — repaint',      500.00,  480.00),
(4, 2, 'Worn wiper blades — replace',        60.00,   55.00),
-- Car 5: Nissan Altima (budget $5000)
(5, 1, 'Rear bumper dent — body work',      700.00,  680.00),
(5, 2, 'Headlight foggy — polish',          150.00,  100.00),
-- Car 6: Toyota RAV4 (on lot, budget $8000) — not done yet
(6, 1, 'Minor door scratch — repaint',      400.00,    0.00),
-- Car 7: Hyundai Elantra (on lot, budget $4500) — OVER BUDGET (est $5100 > $4500)
(7, 1, 'Broken side mirror — replace',      350.00,    0.00),
(7, 2, 'Front bumper crack — replace',     2800.00,    0.00),
(7, 3, 'Interior trim damage — repair',    1950.00,    0.00),
-- Car 8: Ford Escape (on lot, budget $6000) — not done yet
(8, 1, 'Paint chips on hood — touch up',    300.00,    0.00),
(8, 2, 'Worn wiper blades — replace',        60.00,    0.00);

-- -------------------------------------------------------
-- SALES: cars 1–4 sold; cars 5–8 remain on lot
-- Salespersons: Thomas=3, Hashem=4
-- Down payment covers price_paid (company policy)
-- -------------------------------------------------------
INSERT INTO sale (car_id, customer_id, employee_id, sale_date, sale_price, down_payment, financed_amount, commission) VALUES
(1, 1, 3, '2025-12-01', 16500.00, 12000.00, 4500.00,  825.00),
(2, 2, 4, '2025-12-05', 15500.00, 11500.00, 4000.00,  775.00),
(3, 3, 3, '2025-12-10', 19500.00, 14000.00, 5500.00,  975.00),
(4, 4, 4, '2025-12-15', 22000.00, 17000.00, 5000.00, 1100.00);

-- -------------------------------------------------------
-- PAYMENTS (3 months each; March payments not yet paid)
-- Sale 2, payment 2: paid late (Feb 14 vs due Feb 5) — triggers late tracking
-- -------------------------------------------------------
INSERT INTO payment (sale_id, date_due, date_paid, amount_due, amount_paid, bank_account) VALUES
-- Sale 1 — Ahmad A (Toyota Camry, $4500 financed)
(1, '2026-01-01', '2026-01-01', 750.00, 750.00, 'TD-1001'),
(1, '2026-02-01', '2026-02-01', 750.00, 750.00, 'TD-1001'),
(1, '2026-03-01', NULL,         750.00,   0.00, 'TD-1001'),
-- Sale 2 — Nisreen A (Honda Civic, $4000 financed) — one late payment
(2, '2026-01-05', '2026-01-05', 667.00, 667.00, 'RBC-2002'),
(2, '2026-02-05', '2026-02-14', 667.00, 667.00, 'RBC-2002'),
(2, '2026-03-05', NULL,         667.00,   0.00, 'RBC-2002'),
-- Sale 3 — Mohammad A (Ford F-150, $5500 financed)
(3, '2026-01-10', '2026-01-10', 917.00, 917.00, 'BMO-3003'),
(3, '2026-02-10', '2026-02-10', 917.00, 917.00, 'BMO-3003'),
(3, '2026-03-10', NULL,         917.00,   0.00, 'BMO-3003'),
-- Sale 4 — Malak A (Chevrolet Equinox, $5000 financed)
(4, '2026-01-15', '2026-01-15', 833.00, 833.00, 'CIBC-4004'),
(4, '2026-02-15', '2026-02-15', 833.00, 833.00, 'CIBC-4004'),
(4, '2026-03-15', NULL,         833.00,   0.00, 'CIBC-4004');

-- -------------------------------------------------------
-- BOOK PRICES — common makes/models, covers all sample cars
-- -------------------------------------------------------
INSERT IGNORE INTO book_price (make, model, year, book_price) VALUES
-- Toyota
('Toyota', 'Camry',   2018, 18500.00),
('Toyota', 'Camry',   2019, 19500.00),
('Toyota', 'Camry',   2020, 20500.00),
('Toyota', 'RAV4',    2019, 27000.00),
('Toyota', 'RAV4',    2020, 28500.00),
('Toyota', 'RAV4',    2021, 30000.00),
('Toyota', 'Corolla', 2018, 16000.00),
('Toyota', 'Corolla', 2019, 17000.00),
('Toyota', 'Corolla', 2020, 18000.00),
-- Honda
('Honda',  'Civic',   2018, 16000.00),
('Honda',  'Civic',   2019, 17000.00),
('Honda',  'Civic',   2020, 18000.00),
('Honda',  'CR-V',    2019, 25000.00),
('Honda',  'CR-V',    2020, 26500.00),
('Honda',  'Accord',  2018, 21000.00),
('Honda',  'Accord',  2019, 22000.00),
-- Ford
('Ford',   'F-150',   2017, 22000.00),
('Ford',   'F-150',   2018, 25000.00),
('Ford',   'F-150',   2019, 27000.00),
('Ford',   'Escape',  2018, 18000.00),
('Ford',   'Escape',  2019, 19000.00),
('Ford',   'Escape',  2020, 20500.00),
('Ford',   'Explorer',2019, 30000.00),
('Ford',   'Explorer',2020, 32000.00),
-- Chevrolet
('Chevrolet', 'Equinox',   2019, 23000.00),
('Chevrolet', 'Equinox',   2020, 24000.00),
('Chevrolet', 'Malibu',    2018, 17500.00),
('Chevrolet', 'Silverado', 2018, 28000.00),
('Chevrolet', 'Silverado', 2019, 30000.00),
-- Nissan
('Nissan', 'Altima',  2016, 14000.00),
('Nissan', 'Altima',  2017, 15500.00),
('Nissan', 'Altima',  2018, 17000.00),
('Nissan', 'Rogue',   2019, 22000.00),
('Nissan', 'Rogue',   2020, 23500.00),
-- Hyundai
('Hyundai', 'Elantra', 2018, 13000.00),
('Hyundai', 'Elantra', 2019, 14500.00),
('Hyundai', 'Tucson',  2019, 21000.00),
('Hyundai', 'Tucson',  2020, 22500.00),
-- Mazda
('Mazda', 'Mazda3', 2018, 16500.00),
('Mazda', 'Mazda3', 2019, 17500.00),
('Mazda', 'CX-5',   2019, 24000.00),
('Mazda', 'CX-5',   2020, 25500.00),
-- Kia
('Kia', 'Sportage', 2019, 20000.00),
('Kia', 'Sportage', 2020, 21500.00),
('Kia', 'Forte',    2018, 13500.00),
('Kia', 'Forte',    2019, 14500.00),
-- Volkswagen
('Volkswagen', 'Jetta',  2018, 17000.00),
('Volkswagen', 'Jetta',  2019, 18500.00),
('Volkswagen', 'Tiguan', 2019, 24000.00),
('Volkswagen', 'Tiguan', 2020, 25500.00);

-- -------------------------------------------------------
-- REPAIR DEFAULTS — typical costs by condition and component
-- Excellent: mostly cosmetic, very minor work
-- Good: some body/cosmetic work expected
-- Fair: multiple repairs likely
-- Poor: significant work; rarely purchased per company policy
-- -------------------------------------------------------
INSERT INTO repair_defaults (condition_level, component, estimated_cost, description) VALUES
-- Excellent
('Excellent', 'Paint touch-up',   150.00, 'Minor chips or light surface scratches'),
('Excellent', 'Interior detail',  100.00, 'Full interior clean and deodorize'),
('Excellent', 'Wiper blades',      60.00, 'Replace worn wiper blades'),
-- Good
('Good', 'Body scratch — repaint',  600.00, 'One or two panel scratches, repaint'),
('Good', 'Door dent — body work',   500.00, 'Minor dent repair, one door'),
('Good', 'Headlight polish',        150.00, 'Restore cloudy or yellowed headlights'),
('Good', 'Interior stain — clean',  200.00, 'Seat/carpet stain treatment'),
('Good', 'Wiper blades',             60.00, 'Replace worn wiper blades'),
('Good', 'Paint touch-up',          200.00, 'Chips and minor scratches'),
-- Fair
('Fair', 'Bumper repair — front',  1200.00, 'Front bumper crack or heavy scuff'),
('Fair', 'Bumper repair — rear',    900.00, 'Rear bumper crack or heavy scuff'),
('Fair', 'Windshield replace',     1200.00, 'Full windshield replacement'),
('Fair', 'Body panel — repaint',    900.00, 'Full panel repaint, one side'),
('Fair', 'Surface rust treatment',  800.00, 'Treat and seal surface rust on body'),
('Fair', 'Interior trim repair',    600.00, 'Broken or missing interior trim pieces'),
('Fair', 'Headlight assembly',      500.00, 'Replace cracked or broken headlight unit'),
('Fair', 'Tail light replace',      350.00, 'Replace cracked or broken tail light'),
('Fair', 'Wiper blades',             60.00, 'Replace worn wiper blades'),
-- Poor
('Poor', 'Major body repair',     3000.00, 'Significant collision or structural damage'),
('Poor', 'Full respray',          2500.00, 'Complete exterior repaint'),
('Poor', 'Windshield replace',    1200.00, 'Full windshield replacement'),
('Poor', 'Multiple panel repair', 2000.00, 'Three or more panels requiring bodywork');
