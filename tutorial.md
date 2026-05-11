# JonesAuto System - User Tutorial
## CPSC 3660 Winter 2026 - Hashem Alkadri

---

## Getting Started

1. Make sure WampServer is running (tray icon should be green)
2. Open a browser and go to: **http://localhost/jonesauto/**
3. The landing page shows three portal cards - select the one for your role:
   - **Buyer Portal** - purchasing cars and managing repairs
   - **Salesperson Portal** - selling cars to customers, warranties, commissions
   - **Management Portal** - financials, overdue payments, employee overview
4. All individual forms and reports are also accessible via the **"Direct form and report access"** link at the bottom of the landing page

---

## Buyer Portal

The Buyer Portal is the starting point for anyone purchasing cars at auction or managing repairs.

Open it by clicking **Buyer Portal** on the landing page.

The top of the page shows four stat cards:
- Cars on lot (purchased but not yet sold)
- Cars purchased this month
- Cars with pending repairs (actual cost not yet entered)
- Cars over repair budget (estimated repairs exceed the book-minus-purchase margin)

---

## Scenario 1: "We just bought a car at auction"
*(Demo question: "Please input a car we just bought on auction into your database system")*

**Step 1 - Record the purchase**

From the Buyer Portal, click **+ Record Purchase**, or go to **Purchase** from the archive page.

1. Enter make, model, and year - the form automatically looks up the book price from the database and fills it in (shown with a green indicator). If the model is not yet in the system, you can enter the book price manually and it will be saved for future purchases.
2. Select the condition (Excellent, Good, Fair, or Poor) - a pricing guide appears showing:
   - The default expected repair cost for that condition level
   - The historical average actual repair cost across cars of the same condition already in the system
   - A suggested maximum price to pay at auction (book price minus expected repairs)
3. Fill in: color, mileage, style, interior color
4. Fill in purchase details: date, price paid, which buyer attended, auction location, seller
5. Click **Save Purchase** - you are returned to the Buyer Portal with a confirmation banner

**Step 2 - Log repair problems found**

From the Buyer Portal, click **+ Log Repair**, or go directly to the Repair form.

1. Select the car from the dropdown - a budget box appears showing:
   - Book price and price paid at auction
   - Total repair budget (book price minus price paid)
   - Amount already committed in estimated repairs
   - Remaining budget, highlighted red if already exceeded
2. Suggested repairs appear below based on the car's condition - click **Use** next to any suggestion to auto-fill the description and estimated cost, or type values manually
3. Enter the problem number, description, and estimated cost
4. Click **Save Repair** - repeat for each problem found

**Step 3 - Update actual costs once repairs are complete**

From the Buyer Portal, click **Update Actual Costs**, or go to **Repair Update**.

1. All repairs where actual cost has not been entered are listed, grouped by car
2. The estimated cost is pre-filled as a starting point
3. Enter the actual cost for each completed repair and click **Update**

---

## Salesperson Portal

The Salesperson Portal is the starting point for selling cars and managing customer relationships.

Open it by clicking **Salesperson Portal** on the landing page.

Use the **Viewing as** dropdown at the top to select which salesperson's stats to display. The four stat cards update to show that person's sales count, revenue, commission earned (car sales and warranty sales combined), and warranties sold - all for the current month.

---

## Scenario 2: "Do you have Toyota cars? What is their information?"
*(Demo question: "I will buy a car from Toyota, do you have such cars in your store?")*

From the Salesperson Portal, the lot table at the bottom of the page shows all available cars.

1. Use the **Make** filter dropdown above the table and select **Toyota**
2. The table updates instantly to show only Toyotas on the lot, with:
   - Year, model, condition, style, color, mileage
   - **Floor price** (minimum to break even - purchase cost plus actual repairs)
   - **Book price** (industry reference value)
   - **Ask Price** input (defaults to book price, editable)
   - **Commission %** input (defaults to 5%)
   - **My Earnings** (live calculation of commission based on profit)

Alternatively, use **Lot View** from the archive page for a standalone report with a make filter.

---

## Scenario 3: "I want to buy this car"

**Step 1 - Find or add the customer**

From the Salesperson Portal, use the **Customer Search** box on the left side of the page.

1. Type the customer's name or phone number - results appear as you type
2. If the customer is found, their purchase history is shown. Click **Start Sale** to go directly to the sale form with that customer pre-selected
3. If the customer is not in the system, click **+ Add New Customer** to open the customer form:
   - Fill in personal info: name, address, phone, date of birth, gender, tax ID
   - Fill in current employment: employer, job title, supervisor phone, start date, employer address (recorded for credit and repossession purposes)
   - Click **Save Customer** - you are taken to the sale form

**Step 2 - Use the commission calculator (optional)**

Before opening the sale form, you can model the deal in the lot table:

1. Find the car in the lot table on the Salesperson Portal
2. Adjust the **Ask Price** - the field turns green if above floor price, red if below (meaning the dealership would lose money)
3. Adjust the **Commission %** if you want to offer the customer a better price by reducing your cut - the field turns orange with a note "Reduced rate - lower commission, easier sell"
4. Your estimated earnings update live based on profit (ask price minus floor price)
5. Click **Sell** to open the sale form with the car, price, and commission rate already filled in

**Step 3 - Record the sale**

In the sale form:
1. The car, customer, salesperson, ask price, and commission are pre-filled if you arrived from the portal; otherwise select them manually
2. Enter the sale date
3. Enter the down payment - this must cover the original purchase price of the car
4. Financed amount auto-calculates (sale price minus down payment)
5. Commission is calculated as a percentage of profit (sale price minus floor price) - adjust if needed. The hint below the field shows the floor price and profit the calculation is based on
6. Click **Save Sale**

---

## Scenario 4: "Any warranties and any flexibility of payment?"
*(Demo question: "Any warranties and any flexibility of payment?")*

**Selling a warranty**

From the Salesperson Portal, click **+ Warranty**, or use the Warranty form from the archive page.

1. Select the sale from the dropdown (shows customer name and car)
2. The salesperson who made the sale is auto-filled
3. Enter the warranty start date
4. Select payment type:
   - **Monthly payments** - enter total cost and length in months; monthly cost auto-calculates using 1% per month interest: total x (1 + 0.01 x months) divided by months
   - **Lump sum** - customer pays the full amount upfront
5. Commission auto-calculates at 25% of total cost (adjustable)
6. Select the component covered (Drivetrain, Engine, Exterior/Paint, etc.), coverage length in months, and deductible amount
7. Click **Save Warranty**

**Payment flexibility**

The financed amount on a sale can be paid in installments. Each payment is recorded separately using the Payment form:

1. Click **+ Record Payment** from the Management Portal, or use the Payment form from the archive page
2. Select the sale, enter the due date, payment date, amount due, and amount paid
3. If the payment date is after the due date, the system automatically increments the customer's late payment count and updates their average days late

---

## Management Portal

The Management Portal gives office staff and managers a complete financial and operational overview.

Open it by clicking **Management Portal** on the landing page.

**Stat cards at a glance:**
- Total profit all-time (sale price minus purchase cost minus actual repairs for all sold cars)
- Revenue this month
- Overdue payments count and total dollar amount past due
- Total outstanding balance owed by all customers
- Cars on lot
- Total customers in the system

**Overdue alerts** are shown directly on the portal - no need to navigate to a separate report to see if any accounts need attention. Click **View All Overdue** to open the full overdue report.

**Employee roster** shows every employee with their role (Buyer or Salesperson), their activity count (purchases or sales), and either total commission earned or total inventory spend.

**Report hub** at the bottom organizes all reports and input forms into five categories: Financial, Payments, Inventory and Sales, Customers, and Input Forms.

---

## Scenario 5: Checking overdue accounts

1. Open the **Management Portal**
2. The overdue alerts panel on the left shows the most overdue payments with customer name, phone, car, due date, and days overdue
3. Click **View All Overdue** for the full report, which also shows outstanding balance per financed sale

---

## Scenario 6: Checking commissions and profit

From the **Management Portal**, the Report Hub section provides direct links:

- **Salesperson commissions** - commission per salesperson broken down by car sales and warranty sales
- **Profit per car and by make** - profit on every sold car; average margin grouped by manufacturer
- **All sales records** - every sale with customer, salesperson, price, and commission

These are also accessible from the Salesperson Portal under Quick Actions.

---

## Report Reference

| Report | Portal shortcut | What it shows |
|---|---|---|
| Inventory | Management - Report Hub | All unsold cars on the lot |
| Lot View | Salesperson - lot table | Available cars with floor price, book price, and commission calculator |
| Sales | Management - Report Hub | Every sale with customer and salesperson |
| Payment history | Management - Report Hub | All payments with Paid / Late / Unpaid status |
| Overdue accounts | Management - overdue panel | Payments past due and outstanding balances |
| Customer account | Management - Report Hub | Search by name for full history: car, payments, balance |
| Warranties | Salesperson - Quick Actions | All warranties with components and commissions |
| Commission | Salesperson - Quick Actions | Per salesperson: car sales plus warranty commissions |
| Profit | Management - Report Hub | Profit per car; average margin by make |
| Repair tracking | Buyer - Full Buyer Report | Budget vs estimated vs actual per car; buyer accuracy |

---

## Troubleshooting

| Problem | Solution |
|---|---|
| Page shows blank or PHP error | Check that WampServer tray icon is green; restart services if yellow or red |
| "Connection failed" error | Open db_connect.php and verify the password matches your WAMP install |
| Car not in the Sale form dropdown | It may already be sold; check the Inventory report |
| Customer not in the Sale form dropdown | Add them first using the Add New Customer form |
| Book price did not auto-fill | The make/model/year combination is not yet in the book_price table; enter it manually and it will be saved |
| Commission shows as zero | The ask price may equal the floor price, meaning profit is zero; increase the ask price above the floor |
| Repair budget shows negative | Estimated repairs exceed the book-minus-purchase margin; review with the buyer before adding more |
