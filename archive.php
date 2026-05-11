<?php?>
<!DOCTYPE html>
<html>
<head>
    <title>Forms &amp; Reports – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; background: #f9f9f9; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; margin: 0; }
        .back { display: block; margin: 16px 0 24px 0; color: #555; font-size: 13px; text-decoration: none; }
        .back:hover { color: #1a1a2e; }
        h2 { color: #444; margin-top: 28px; margin-bottom: 6px;
             border-bottom: 1px solid #ddd; padding-bottom: 5px; font-size: 15px;
             text-transform: uppercase; letter-spacing: .5px; }
        ul { margin: 0 0 6px 0; padding: 0 0 0 18px; line-height: 2.1; }
        a { color: #1a1a2e; font-size: 14px; }
        a:hover { color: #27ae60; }
    </style>
</head>
<body>

<h1>Forms &amp; Reports</h1>
<a class="back" href="index.php">&#8592; Back to main menu</a>

<h2>Input Forms</h2>
<ul>
    <li><a href="purchase_form.php">Purchase — Record a car bought at auction</a></li>
    <li><a href="repair_form.php">Repair — Log a repair problem for a purchased car</a></li>
    <li><a href="repair_update.php">Repair Update — Enter actual costs once work is done</a></li>
    <li><a href="sale_form.php">Sale — Record a car sold to a customer</a></li>
    <li><a href="warranty_form.php">Warranty — Sell a warranty on a completed sale</a></li>
    <li><a href="payment_form.php">Payment — Record a customer payment</a></li>
    <li><a href="customer_form.php">Customer — Add a new customer</a></li>
</ul>

<h2>Buyer Reports</h2>
<ul>
    <li><a href="report_buyer.php">Buyer Dashboard — Purchase &amp; repair budget tracking</a></li>
</ul>

<h2>Salesperson Reports</h2>
<ul>
    <li><a href="report_lot.php">Lot View — Cars available with floor price &amp; book price</a></li>
    <li><a href="report_warranties.php">Warranties — All warranties sold</a></li>
    <li><a href="report_commissions.php">Commissions — Salesperson earnings</a></li>
    <li><a href="report_customer.php">Customer Lookup — Full account history by customer</a></li>
</ul>

<h2>Management Reports</h2>
<ul>
    <li><a href="report_inventory.php">Inventory — All cars on the lot</a></li>
    <li><a href="report_sales.php">Sales — All sales records</a></li>
    <li><a href="report_payments.php">Payments — Customer payment history</a></li>
    <li><a href="report_overdue.php">Overdue — Outstanding and late payments</a></li>
    <li><a href="report_profit.php">Profit — Profit per car and by make</a></li>
</ul>

</body>
</html>
