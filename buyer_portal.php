<?php
require("db_connect.php");
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';

// --- Summary stats ---
// Cars on lot (purchased, unsold)
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS n FROM car c
     JOIN purchase p ON c.car_id = p.car_id
     LEFT JOIN sale s ON c.car_id = s.car_id
     WHERE s.car_id IS NULL");
$lot_count = mysqli_fetch_assoc($r)['n'];

// Cars with repairs over budget
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS n FROM (
         SELECT c.car_id,
                (c.book_price - p.price_paid) - COALESCE(SUM(r.estimated_cost),0) AS remaining
         FROM car c
         JOIN purchase p ON c.car_id = p.car_id
         LEFT JOIN repair r ON c.car_id = r.car_id
         GROUP BY c.car_id, c.book_price, p.price_paid
         HAVING remaining < 0
     ) AS over_budget");
$over_budget_count = mysqli_fetch_assoc($r)['n'];

// Cars with pending repairs (actual_cost = 0 but has repair rows)
$r = mysqli_query($conn,
    "SELECT COUNT(DISTINCT car_id) AS n FROM repair WHERE actual_cost = 0");
$pending_repairs_count = mysqli_fetch_assoc($r)['n'];

// Total cars purchased this month
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS n FROM purchase
     WHERE MONTH(purchase_date) = MONTH(CURDATE())
       AND YEAR(purchase_date)  = YEAR(CURDATE())");
$purchased_this_month = mysqli_fetch_assoc($r)['n'];

// --- Recent purchases (last 5) ---
$recent = mysqli_query($conn,
    "SELECT c.car_id, c.year, c.make, c.model, c.car_condition,
            c.book_price, p.price_paid, p.purchase_date,
            (c.book_price - p.price_paid) AS repair_budget,
            COALESCE(SUM(r.estimated_cost),0) AS est_repairs,
            (c.book_price - p.price_paid) - COALESCE(SUM(r.estimated_cost),0) AS budget_remaining,
            e.first_name, e.last_name
     FROM car c
     JOIN purchase p    ON c.car_id = p.car_id
     LEFT JOIN employee e ON p.employee_id = e.employee_id
     LEFT JOIN repair r ON c.car_id = r.car_id
     GROUP BY c.car_id, c.year, c.make, c.model, c.car_condition,
              c.book_price, p.price_paid, p.purchase_date, e.first_name, e.last_name
     ORDER BY p.purchase_date DESC
     LIMIT 5");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Buyer Portal – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 960px; margin: 40px auto; background: #f4f6f8; }
        header { background: #2c3e50; color: white; padding: 18px 25px; display: flex;
                 align-items: center; justify-content: space-between; }
        header h1 { margin: 0; font-size: 22px; }
        header a { color: #aed6f1; font-size: 13px; text-decoration: none; }
        header a:hover { color: white; }
        .content { padding: 25px; }

        /* Stat cards */
        .cards { display: flex; gap: 16px; margin-bottom: 28px; }
        .card { flex: 1; background: white; border-radius: 6px; padding: 18px 20px;
                box-shadow: 0 1px 4px rgba(0,0,0,.1); text-align: center; }
        .card .num { font-size: 36px; font-weight: bold; margin: 6px 0; }
        .card .label { font-size: 13px; color: #777; }
        .card.alert .num { color: #c0392b; }
        .card.warn  .num { color: #e67e22; }
        .card.ok    .num { color: #27ae60; }

        /* Action buttons */
        .actions { display: flex; gap: 12px; margin-bottom: 28px; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 10px 20px; background: #2c3e50;
               color: white; text-decoration: none; border-radius: 4px; font-size: 14px; }
        .btn:hover { background: #1a252f; }
        .btn.secondary { background: #7f8c8d; }
        .btn.secondary:hover { background: #636e72; }

        /* Table */
        h2 { color: #2c3e50; border-bottom: 2px solid #2c3e50; padding-bottom: 6px; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; background: white;
                border-radius: 6px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        th { background: #2c3e50; color: white; padding: 10px 12px; text-align: left; font-size: 13px; }
        td { padding: 9px 12px; border-bottom: 1px solid #eee; font-size: 13px; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f0f4f8; }
        .over  { color: #c0392b; font-weight: bold; }
        .ok    { color: #27ae60; font-weight: bold; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 3px;
                 font-size: 11px; font-weight: bold; }
        .badge-warn { background: #ffeaa7; color: #d35400; }
        .badge-ok   { background: #d5f5e3; color: #1e8449; }
        .flash { background: #d4edda; border: 1px solid #c3e6cb; color: #155724;
                 padding: 10px 16px; margin-bottom: 20px; border-radius: 4px; }
        .sub { font-size: 11px; color: #999; }
    </style>
</head>
<body>

<header>
    <h1>JonesAuto — Buyer Portal</h1>
    <a href="salesman_portal.php">Salesperson Portal</a>
    <a href="office_portal.php">Management Portal</a>
    <a href="index.php">Main Menu</a>
</header>

<div class="content">

<?php if ($msg === 'purchase_saved'): ?>
<div class="flash">Car purchase recorded successfully.</div>
<?php elseif ($msg === 'repair_saved'): ?>
<div class="flash">Repair logged successfully.</div>
<?php elseif ($msg === 'repair_updated'): ?>
<div class="flash">Repair cost updated.</div>
<?php endif; ?>

<!-- Summary cards -->
<div class="cards">
    <div class="card ok">
        <div class="num"><?php echo $lot_count; ?></div>
        <div class="label">Cars on Lot</div>
    </div>
    <div class="card <?php echo $purchased_this_month > 0 ? 'ok' : ''; ?>">
        <div class="num"><?php echo $purchased_this_month; ?></div>
        <div class="label">Purchased This Month</div>
    </div>
    <div class="card <?php echo $pending_repairs_count > 0 ? 'warn' : 'ok'; ?>">
        <div class="num"><?php echo $pending_repairs_count; ?></div>
        <div class="label">Cars with Pending Repairs</div>
    </div>
    <div class="card <?php echo $over_budget_count > 0 ? 'alert' : 'ok'; ?>">
        <div class="num"><?php echo $over_budget_count; ?></div>
        <div class="label">Cars Over Repair Budget</div>
    </div>
</div>

<!-- Quick actions -->
<h2>Quick Actions</h2>
<div class="actions">
    <a class="btn" href="purchase_form.php">+ Record Purchase</a>
    <a class="btn" href="repair_form.php">+ Log Repair</a>
    <a class="btn" href="repair_update.php">✓ Update Actual Costs</a>
    <a class="btn secondary" href="report_buyer.php">Full Buyer Report</a>
    <a class="btn secondary" href="report_inventory.php">Full Inventory</a>
</div>

<!-- Recent purchases -->
<h2>Recent Purchases</h2>
<table>
    <tr>
        <th>Car</th>
        <th>Condition</th>
        <th>Purchased</th>
        <th>Buyer</th>
        <th>Paid</th>
        <th>Repair Budget</th>
        <th>Est. Repairs</th>
        <th>Budget Left</th>
        <th>Actions</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($recent)):
        $over = $row['budget_remaining'] < 0;
    ?>
    <tr>
        <td>
            <strong><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></strong>
        </td>
        <td>
            <span class="badge <?php echo $over ? 'badge-warn' : 'badge-ok'; ?>">
                <?php echo $row['car_condition']; ?>
            </span>
        </td>
        <td><?php echo $row['purchase_date']; ?></td>
        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
        <td>$<?php echo number_format($row['price_paid'], 0); ?></td>
        <td>$<?php echo number_format($row['repair_budget'], 0); ?></td>
        <td>$<?php echo number_format($row['est_repairs'], 0); ?></td>
        <td class="<?php echo $over ? 'over' : 'ok'; ?>">
            $<?php echo number_format($row['budget_remaining'], 0); ?>
            <?php echo $over ? ' ⚠' : ''; ?>
        </td>
        <td>
            <a href="repair_form.php?car_id=<?php echo $row['car_id']; ?>">+ Repair</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</div><!-- /content -->
</body>
</html>

<?php mysqli_close($conn); ?>
