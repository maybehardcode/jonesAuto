# JonesAuto Database Management System
## CPSC 3660 Introduction to Database Systems, Winter 2026
**Instructor:** Professor John Zhang
**Student:** Hashem Alkadri

---

## Project Documentation

- **report.pdf** - Full project report covering design decisions, ER diagram, development stages, queries, and lessons learned
- **tutorial.md** - User tutorial with step-by-step scenarios matching the demo questions

---

## Setup

1. Place all files in `C:\wamp64\www\jonesauto\`
2. Start WampServer, open phpMyAdmin at `http://localhost/phpmyadmin/`
3. Create a database named `jonesauto`
4. Run `setup.sql` to create all 12 tables
5. Run `sample_data.sql` to load test records and reference data
6. Open `http://localhost/jonesauto/` in a browser

---

## File Index

### Documentation
| File | Purpose |
|---|---|
| report.pdf | Full project report |
| stage5_tutorial.md | User tutorial |

### Database Scripts
| File | Purpose |
|---|---|
| setup.sql | Creates all 12 tables |
| sample_data.sql | Populates all tables with test records and reference data |

### Utilities
| File | Purpose |
|---|---|
| db_connect.php | Database connection, included by every page |
| flash.php | Success banner, included by form destination pages |

### Landing and Navigation
| File | Purpose |
|---|---|
| index.php | Landing page with three portal cards |
| archive.php | Direct access to all individual forms and reports |

### Portals
| File | Purpose |
|---|---|
| buyer_portal.php | Buyer dashboard: stat cards, recent purchases, quick actions |
| salesman_portal.php | Salesperson dashboard: lot browser, commission calculator, customer search |
| office_portal.php | Management dashboard: financials, overdue alerts, employee roster, report hub |

### Input Forms
| File | Purpose |
|---|---|
| purchase_form.php | Record a car purchased at auction |
| save_purchase.php | Saves to car and purchase; conditionally updates book_price |
| repair_form.php | Log repair problems with live budget display and condition-based suggestions |
| save_repair.php | Saves to repair |
| repair_update.php | Update actual costs for completed repairs |
| save_repair_update.php | Updates repair.actual_cost |
| customer_form.php | Add a new customer with employment history |
| save_customer.php | Saves to customer and employment |
| sale_form.php | Record a car sale with profit-based commission calculation |
| save_sale.php | Saves to sale |
| warranty_form.php | Sell a warranty with auto-calculated commission and monthly cost |
| save_warranty.php | Saves to warranty and warranty_item |
| payment_form.php | Record a customer payment |
| save_payment.php | Saves to payment; updates late payment stats on customer |

### AJAX Endpoints
| File | Purpose |
|---|---|
| get_book_price.php | Returns book price for a make/model/year lookup |
| get_repair_defaults.php | Returns repair suggestions for a car's condition |
| get_repair_estimate.php | Returns default and historical repair cost estimates by condition |
| get_customer_search.php | Returns customer search results by name or phone |

### Reports
| File | Purpose |
|---|---|
| report_inventory.php | All cars currently on the lot |
| report_sales.php | All sales records |
| report_payments.php | Full payment history |
| report_warranties.php | All warranties with components |
| report_buyer.php | Repair budgets and buyer estimate accuracy |
| report_lot.php | Available cars with floor price, book price, and margin |
| report_commissions.php | Commission totals per salesperson |
| report_overdue.php | Overdue payments and outstanding balances |
| report_profit.php | Profit per car sold and average margin by make |
| report_customer.php | Full account history lookup by customer name |
