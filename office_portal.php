<?php
// office_portal.php — Management / HR dashboard.
// Financial overview, overdue alerts, employee roster, report hub.
require("db_connect.php");

// --- Financial stats ---
// Total profit all-time: sale_price − price_paid − actual_repairs
$r = mysqli_query($conn,
    "SELECT COALESCE(SUM(
                s.sale_price - p.price_paid - COALESCE(rep.total_actual, 0)
             ), 0) AS total_profit,
            COUNT(*) AS cars_sold,
            COALESCE(SUM(s.sale_price), 0) AS total_revenue
     FROM sale s
     JOIN purchase p ON s.car_id = p.car_id
     LEFT JOIN (
         SELECT car_id, SUM(actual_cost) AS total_actual
         FROM repair GROUP BY car_id
     ) rep ON s.car_id = rep.car_id");
$financials = mysqli_fetch_assoc($r);

// Revenue + sales count this month
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS n, COALESCE(SUM(sale_price), 0) AS revenue
     FROM sale
     WHERE MONTH(sale_date) = MONTH(CURDATE())
       AND YEAR(sale_date)  = YEAR(CURDATE())");
$month_sales = mysqli_fetch_assoc($r);

// Overdue payments: count + total $
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS n, COALESCE(SUM(amount_due), 0) AS total_overdue
     FROM payment
     WHERE date_paid IS NULL AND date_due < CURDATE()");
$overdue_stats = mysqli_fetch_assoc($r);

// Total outstanding balance (all unpaid amounts)
$r = mysqli_query($conn,
    "SELECT COALESCE(SUM(amount_due) - SUM(amount_paid), 0) AS outstanding
     FROM payment");
$outstanding = mysqli_fetch_assoc($r)['outstanding'];

// Cars on lot
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS n FROM car c
     JOIN purchase p ON c.car_id = p.car_id
     LEFT JOIN sale s ON c.car_id = s.car_id
     WHERE s.car_id IS NULL");
$lot_count = mysqli_fetch_assoc($r)['n'];

// Customer count
$r = mysqli_query($conn, "SELECT COUNT(*) AS n FROM customer");
$customer_count = mysqli_fetch_assoc($r)['n'];

// --- Overdue alerts (top 6 ) ---
$overdue_rows = mysqli_query($conn,
    "SELECT c.first_name, c.last_name, c.phone,
            car.year, car.make, car.model,
            pay.date_due, pay.amount_due,
            DATEDIFF(CURDATE(), pay.date_due) AS days_overdue
     FROM payment pay
     JOIN sale s     ON pay.sale_id    = s.sale_id
     JOIN customer c ON s.customer_id  = c.customer_id
     JOIN car        ON s.car_id       = car.car_id
     WHERE pay.date_paid IS NULL AND pay.date_due < CURDATE()
     ORDER BY days_overdue DESC
     LIMIT 6");

// --- Employee roster with stats ---
$emp_rows = mysqli_query($conn,
    "SELECT e.employee_id, e.first_name, e.last_name, e.role,
            COUNT(DISTINCT s.sale_id)      AS sales_count,
            COALESCE(SUM(s.commission), 0) AS sales_commission,
            COUNT(DISTINCT pur.purchase_id) AS purchase_count,
            COALESCE(SUM(pur.price_paid), 0) AS purchase_spend
     FROM employee e
     LEFT JOIN sale     s   ON e.employee_id = s.employee_id
     LEFT JOIN purchase pur ON e.employee_id = pur.employee_id
     GROUP BY e.employee_id, e.first_name, e.last_name, e.role
     ORDER BY e.role, e.last_name");

$recent_sales = mysqli_query($conn,
    "SELECT s.sale_date, s.sale_price, s.commission,
            c.year, c.make, c.model,
            cu.first_name, cu.last_name,
            e.first_name AS sp_first, e.last_name AS sp_last
     FROM sale s
     JOIN car      c  ON s.car_id      = c.car_id
     JOIN customer cu ON s.customer_id = cu.customer_id
     JOIN employee e  ON s.employee_id = e.employee_id
     ORDER BY s.sale_date DESC
     LIMIT 5");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Management Portal – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1100px; margin: 40px auto; background: #f0f2f0; }
        header { background: #1e3a2a; color: white; padding: 18px 25px;
                 display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
        header h1 { margin: 0; font-size: 22px; }
        header .hlinks a { color: #a8d5b5; font-size: 13px; text-decoration: none; margin-left: 16px; }
        header .hlinks a:hover { color: white; }
        .content { padding: 25px; }

        .cards { display: flex; gap: 14px; margin-bottom: 28px; flex-wrap: wrap; }
        .card { flex: 1; min-width: 140px; background: white; border-radius: 6px;
                padding: 15px 16px; box-shadow: 0 1px 4px rgba(0,0,0,.1); text-align: center; }
        .card .num   { font-size: 28px; font-weight: bold; margin: 5px 0; }
        .card .label { font-size: 12px; color: #777; }
        .card .sub   { font-size: 11px; color: #aaa; margin-top: 3px; }
        .card.profit .num { color: #1e8449; }
        .card.ok     .num { color: #27ae60; }
        .card.alert  .num { color: #c0392b; }
        .card.warn   .num { color: #e67e22; }
        .card.info   .num { color: #1a5276; }

        .actions { display: flex; gap: 10px; margin-bottom: 28px; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 9px 18px; background: #1e3a2a;
               color: white; text-decoration: none; border-radius: 4px; font-size: 13px; }
        .btn:hover { background: #122218; }
        .btn.sec { background: #5d6d5f; }
        .btn.sec:hover { background: #485249; }

        h2 { color: #1e3a2a; border-bottom: 2px solid #1e3a2a; padding-bottom: 6px; margin-top: 0; }

        .two-col { display: flex; gap: 24px; margin-bottom: 28px; align-items: flex-start; }
        .col-l { flex: 1; min-width: 280px; }
        .col-r { flex: 1.2; min-width: 300px; }

        table { width: 100%; border-collapse: collapse; background: white;
                border-radius: 6px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        th { background: #1e3a2a; color: white; padding: 9px 11px; text-align: left; font-size: 12px; }
        td { padding: 8px 11px; border-bottom: 1px solid #eee; font-size: 13px; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f5f8f5; }
        .overdue-row td { background: #fff5f5; }
        .overdue-row:hover td { background: #ffe8e8; }
        .red   { color: #c0392b; font-weight: bold; }
        .green { color: #1e8449; font-weight: bold; }
        .sub   { font-size: 11px; color: #999; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 3px;
                 font-size: 11px; font-weight: bold; }
        .badge-buyer { background: #d6eaf8; color: #1a5276; }
        .badge-sales { background: #d5f5e3; color: #1e8449; }

        .report-hub { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 28px; }
        .report-group { flex: 1; min-width: 180px; background: white; border-radius: 6px;
                        padding: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        .report-group h3 { margin: 0 0 10px 0; font-size: 13px; color: #1e3a2a;
                           text-transform: uppercase; letter-spacing: .5px;
                           border-bottom: 1px solid #ddd; padding-bottom: 6px; }
        .report-group ul { margin: 0; padding: 0; list-style: none; }
        .report-group li { margin: 5px 0; }
        .report-group a { color: #1e3a2a; font-size: 13px; text-decoration: none; }
        .report-group a:hover { text-decoration: underline; color: #27ae60; }
        .report-group .new-link { color: #888; font-size: 12px; }
    </style>
</head>
<body>

<header>
    <h1>JonesAuto — Management Portal</h1>
    <div class="hlinks">
        <a href="buyer_portal.php">Buyer Portal</a>
        <a href="salesman_portal.php">Salesperson Portal</a>
        <a href="index.php">Main Menu</a>
    </div>
</header>

<div class="content">

<!-- Stat cards -->
<div class="cards">
    <div class="card profit">
        <div class="num">$<?php echo number_format($financials['total_profit'], 0); ?></div>
        <div class="label">Total Profit</div>
        <div class="sub"><?php echo $financials['cars_sold']; ?> cars sold</div>
    </div>
    <div class="card info">
        <div class="num">$<?php echo number_format($month_sales['revenue'], 0); ?></div>
        <div class="label">Revenue This Month</div>
        <div class="sub"><?php echo $month_sales['n']; ?> sale(s)</div>
    </div>
    <div class="card <?php echo $overdue_stats['n'] > 0 ? 'alert' : 'ok'; ?>">
        <div class="num"><?php echo $overdue_stats['n']; ?></div>
        <div class="label">Overdue Payments</div>
        <div class="sub">$<?php echo number_format($overdue_stats['total_overdue'], 0); ?> past due</div>
    </div>
    <div class="card <?php echo $outstanding > 0 ? 'warn' : 'ok'; ?>">
        <div class="num">$<?php echo number_format($outstanding, 0); ?></div>
        <div class="label">Outstanding Balance</div>
        <div class="sub">total owed by customers</div>
    </div>
    <div class="card ok">
        <div class="num"><?php echo $lot_count; ?></div>
        <div class="label">Cars on Lot</div>
        <div class="sub">ready to sell</div>
    </div>
    <div class="card info">
        <div class="num"><?php echo $customer_count; ?></div>
        <div class="label">Customers</div>
        <div class="sub">in system</div>
    </div>
</div>

<!-- Quick actions -->
<h2>Quick Actions</h2>
<div class="actions">
    <a class="btn" href="payment_form.php">+ Record Payment</a>
    <a class="btn" href="sale_form.php">+ Record Sale</a>
    <a class="btn" href="customer_form.php">+ Add Customer</a>
    <a class="btn sec" href="report_overdue.php">Full Overdue Report</a>
    <a class="btn sec" href="report_profit.php">Profit Report</a>
    <a class="btn sec" href="report_commissions.php">Commission Report</a>
</div>

<!-- Overdue alerts - Recent Sales -->
<div class="two-col">

    <div class="col-l">
        <h2>Overdue Payment Alerts
            <?php if ($overdue_stats['n'] > 0): ?>
            <span style="font-size:14px;color:#c0392b;">(<?php echo $overdue_stats['n']; ?>)</span>
            <?php endif; ?>
        </h2>
        <?php $od_count = 0; while ($row = mysqli_fetch_assoc($overdue_rows)): $od_count++; ?>
        <table style="margin-bottom:6px;">
            <tr class="overdue-row">
                <td>
                    <strong><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></strong><br>
                    <span class="sub"><?php echo $row['phone']; ?></span>
                </td>
                <td>
                    <?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?><br>
                    <span class="sub">Due: <?php echo $row['date_due']; ?></span>
                </td>
                <td style="text-align:right;">
                    <span class="red"><?php echo $row['days_overdue']; ?> days</span><br>
                    <span class="sub">$<?php echo number_format($row['amount_due'], 0); ?></span>
                </td>
            </tr>
        </table>
        <?php endwhile; ?>
        <?php if ($od_count === 0): ?>
        <p style="color:#27ae60;font-size:14px;">&#10003; No overdue payments.</p>
        <?php else: ?>
        <a class="btn sec" href="report_overdue.php" style="font-size:12px;padding:7px 14px;">
            View All Overdue &rarr;
        </a>
        <?php endif; ?>
    </div>

    <div class="col-r">
        <h2>Recent Sales</h2>
        <table>
            <tr>
                <th>Car</th>
                <th>Customer</th>
                <th>Salesperson</th>
                <th>Price</th>
                <th>Profit</th>
            </tr>
            <?php
            $rc = 0;
            while ($row = mysqli_fetch_assoc($recent_sales)):
                $rc++;
            ?>
            <tr>
                <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?><br>
                    <span class="sub"><?php echo $row['sale_date']; ?></span></td>
                <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
                <td><?php echo $row['sp_first'] . ' ' . $row['sp_last']; ?></td>
                <td>$<?php echo number_format($row['sale_price'], 0); ?></td>
                <td class="green">$<?php echo number_format($row['commission'], 0); ?><br>
                    <span class="sub">commission</span></td>
            </tr>
            <?php endwhile; ?>
            <?php if ($rc === 0): ?>
            <tr><td colspan="5" style="color:#999;font-style:italic;">No sales yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

<!-- Employee Roster -->
<h2>Employee Roster</h2>
<table style="margin-bottom:28px;">
    <tr>
        <th>Name</th>
        <th>Role</th>
        <th>Activity</th>
        <th>Commission / Spend</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($emp_rows)): ?>
    <tr>
        <td><strong><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></strong></td>
        <td>
            <span class="badge <?php echo $row['role'] === 'buyer' ? 'badge-buyer' : 'badge-sales'; ?>">
                <?php echo ucfirst($row['role']); ?>
            </span>
        </td>
        <td>
            <?php if ($row['role'] === 'salesperson'): ?>
                <?php echo $row['sales_count']; ?> sale(s)
            <?php else: ?>
                <?php echo $row['purchase_count']; ?> purchase(s)
            <?php endif; ?>
        </td>
        <td>
            <?php if ($row['role'] === 'salesperson'): ?>
                <span class="green">$<?php echo number_format($row['sales_commission'], 0); ?></span>
                <span class="sub"> earned</span>
            <?php else: ?>
                <span style="color:#1a5276;font-weight:bold;">
                    $<?php echo number_format($row['purchase_spend'], 0); ?>
                </span>
                <span class="sub"> spent on inventory</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

<!-- Report Hub -->
<h2>Report Hub</h2>
<div class="report-hub">

    <div class="report-group">
        <h3>Financial</h3>
        <ul>
            <li><a href="report_profit.php">Profit per car &amp; by make</a></li>
            <li><a href="report_commissions.php">Salesperson commissions</a></li>
            <li><a href="report_warranties.php">Warranties sold</a></li>
        </ul>
    </div>

    <div class="report-group">
        <h3>Payments</h3>
        <ul>
            <li><a href="report_payments.php">Full payment history</a></li>
            <li><a href="report_overdue.php">Overdue &amp; outstanding</a></li>
        </ul>
    </div>

    <div class="report-group">
        <h3>Inventory &amp; Sales</h3>
        <ul>
            <li><a href="report_inventory.php">Full inventory</a></li>
            <li><a href="report_lot.php">Lot view (floor &amp; book price)</a></li>
            <li><a href="report_sales.php">All sales records</a></li>
            <li><a href="report_buyer.php">Buyer repair report</a></li>
        </ul>
    </div>

    <div class="report-group">
        <h3>Customers</h3>
        <ul>
            <li><a href="report_customer.php">Customer account lookup</a></li>
        </ul>
    </div>

    <div class="report-group">
        <h3>Input Forms</h3>
        <ul>
            <li><a href="payment_form.php">Record payment</a></li>
            <li><a href="sale_form.php">Record sale</a></li>
            <li><a href="purchase_form.php">Record purchase</a></li>
            <li><a href="customer_form.php">Add customer</a></li>
            <li><a href="warranty_form.php">Add warranty</a></li>
            <li><a href="repair_form.php">Log repair</a></li>
            <li><a href="repair_update.php">Update repair costs</a></li>
        </ul>
    </div>

</div>

</div><!-- /content -->
</body>
</html>

<?php mysqli_close($conn); ?>
