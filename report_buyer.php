<?php
require("db_connect.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Buyer Report – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1050px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h2 { color: #444; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; vertical-align: top; }
        tr:hover td { background: #f5f5f5; }
        .ok   { color: #27ae60; font-weight: bold; }
        .over { color: #c0392b; font-weight: bold; }
        .warn { background: #fff3cd !important; }
        .sub  { font-size: 12px; color: #666; }
        .back { margin-top: 20px; display: block; }
        .repairs-list { margin: 0; padding: 0 0 0 15px; font-size: 13px; }
        .repairs-list li { margin: 2px 0; }
    </style>
</head>
<body>

<h1>Buyer Report — Purchase &amp; Repair Tracking</h1>
<?php include("flash.php"); ?>

<?php
// --- Query: All purchased cars with repair cost summary vs budget ---
// Advanced: LEFT JOIN repair, GROUP BY car, calculated budget columns
$sql = "SELECT c.car_id, c.year, c.make, c.model, c.color,
               c.book_price, p.price_paid, p.purchase_date, p.location,
               e.first_name AS buyer_first, e.last_name AS buyer_last,
               (c.book_price - p.price_paid)             AS repair_budget,
               COALESCE(SUM(r.estimated_cost), 0)        AS est_total,
               COALESCE(SUM(r.actual_cost), 0)           AS act_total,
               COUNT(r.repair_id)                        AS num_repairs,
               (c.book_price - p.price_paid)
                 - COALESCE(SUM(r.estimated_cost), 0)    AS budget_remaining
        FROM car c
        JOIN purchase p   ON c.car_id      = p.car_id
        LEFT JOIN employee e ON p.employee_id = e.employee_id
        LEFT JOIN repair r   ON c.car_id   = r.car_id
        GROUP BY c.car_id, c.year, c.make, c.model, c.color,
                 c.book_price, p.price_paid, p.purchase_date, p.location,
                 e.first_name, e.last_name
        ORDER BY p.purchase_date DESC";

$result = mysqli_query($conn, $sql);

// Collect car IDs to load individual repairs in one query
$car_ids = [];
$rows    = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rows[]                    = $row;
    $car_ids[]                 = (int)$row['car_id'];
}

// Load all repair rows for these cars
$repairs_by_car = [];
if (count($car_ids) > 0) {
    $in  = implode(',', $car_ids);
    $res = mysqli_query($conn,
        "SELECT car_id, problem_num, description, estimated_cost, actual_cost
         FROM repair WHERE car_id IN ($in) ORDER BY car_id, problem_num");
    while ($r = mysqli_fetch_assoc($res)) {
        $repairs_by_car[$r['car_id']][] = $r;
    }
}

$over_count = 0;
foreach ($rows as $r) { if ($r['budget_remaining'] < 0) $over_count++; }
?>

<?php if ($over_count > 0): ?>
<p style="color:#c0392b;font-weight:bold;">
    ⚠ <?php echo $over_count; ?> car(s) have estimated repairs exceeding their budget.
</p>
<?php endif; ?>

<h2>All Purchased Cars</h2>
<table>
    <tr>
        <th>Car</th>
        <th>Purchased</th>
        <th>Buyer</th>
        <th>Book Price</th>
        <th>Paid</th>
        <th>Repair Budget<br><span class="sub">(book − paid)</span></th>
        <th>Est. Repairs</th>
        <th>Actual Repairs</th>
        <th>Budget Left</th>
        <th>Problems Logged</th>
    </tr>
    <?php foreach ($rows as $row):
        $over     = $row['budget_remaining'] < 0;
        $rowclass = $over ? ' class="warn"' : '';
    ?>
    <tr<?php echo $rowclass; ?>>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?><br>
            <span class="sub"><?php echo $row['color']; ?></span></td>
        <td><?php echo $row['purchase_date']; ?><br>
            <span class="sub"><?php echo $row['location']; ?></span></td>
        <td><?php echo $row['buyer_first'] . ' ' . $row['buyer_last']; ?></td>
        <td>$<?php echo number_format($row['book_price'], 2); ?></td>
        <td>$<?php echo number_format($row['price_paid'], 2); ?></td>
        <td>$<?php echo number_format($row['repair_budget'], 2); ?></td>
        <td>$<?php echo number_format($row['est_total'], 2); ?></td>
        <td>$<?php echo number_format($row['act_total'], 2); ?></td>
        <td class="<?php echo $over ? 'over' : 'ok'; ?>">
            $<?php echo number_format($row['budget_remaining'], 2); ?>
            <?php echo $over ? ' ⚠' : ''; ?>
        </td>
        <td>
            <?php
            $cid = $row['car_id'];
            if (isset($repairs_by_car[$cid]) && count($repairs_by_car[$cid]) > 0):
            ?>
            <ul class="repairs-list">
                <?php foreach ($repairs_by_car[$cid] as $rep): ?>
                <li>#<?php echo $rep['problem_num']; ?>: <?php echo htmlspecialchars($rep['description']); ?>
                    — est $<?php echo number_format($rep['estimated_cost'], 2); ?>
                    <?php if ($rep['actual_cost'] > 0): ?>
                        / actual $<?php echo number_format($rep['actual_cost'], 2); ?>
                    <?php else: ?>
                        <span class="sub">(not done)</span>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
                <span class="sub">None logged</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<?php
// --- Summary query: buyer performance — how accurate are their estimates? ---
// Advanced: subquery compares estimated vs actual costs per buyer
$sql_accuracy = "SELECT e.first_name, e.last_name,
                        COUNT(DISTINCT p.car_id)       AS cars_purchased,
                        SUM(r.estimated_cost)          AS total_estimated,
                        SUM(r.actual_cost)             AS total_actual,
                        SUM(r.actual_cost)
                          - SUM(r.estimated_cost)      AS estimate_error
                 FROM purchase p
                 JOIN employee e ON p.employee_id = e.employee_id
                 LEFT JOIN repair r ON p.car_id = r.car_id
                 WHERE e.role = 'buyer'
                 GROUP BY e.employee_id, e.first_name, e.last_name";

$res_acc = mysqli_query($conn, $sql_accuracy);
?>

<h2>Buyer Estimate Accuracy</h2>
<p class="sub">Positive error = actual repairs cost more than estimated (under-estimated).</p>
<table>
    <tr>
        <th>Buyer</th>
        <th>Cars Purchased</th>
        <th>Total Estimated</th>
        <th>Total Actual</th>
        <th>Estimate Error</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($res_acc)):
        $err   = (float)$row['estimate_error'];
        $cls   = $err > 0 ? 'over' : 'ok';
        $sign  = $err > 0 ? '+' : '';
    ?>
    <tr>
        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
        <td><?php echo $row['cars_purchased']; ?></td>
        <td>$<?php echo number_format($row['total_estimated'], 2); ?></td>
        <td>$<?php echo number_format($row['total_actual'], 2); ?></td>
        <td class="<?php echo $cls; ?>"><?php echo $sign . number_format($err, 2); ?></td>
    </tr>
    <?php endwhile; ?>
</table>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
