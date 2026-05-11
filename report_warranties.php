<?php
// report_warranties.php — all warranties with components, costs, and commissions
require("db_connect.php");
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Warranties – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h2 { color: #444; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; vertical-align: top; }
        tr:hover td { background: #f5f5f5; }
        .sub  { font-size: 12px; color: #666; }
        .components { margin: 0; padding: 0 0 0 15px; font-size: 13px; }
        .components li { margin: 2px 0; }
        .flash { background: #d4edda; border: 1px solid #c3e6cb; color: #155724;
                 padding: 10px 16px; margin: 15px 0; border-radius: 4px; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Warranties Report</h1>

<?php if ($msg === 'warranty_saved'): ?>
<div class="flash">Warranty saved successfully.</div>
<?php endif; ?>

<?php
// All warranties with sale, customer, car, and salesperson info
$sql = "SELECT w.warranty_id, w.start_date, w.total_cost, w.monthly_cost,
               w.is_lump_sum, w.commission,
               s.sale_id,
               c.first_name AS cust_first, c.last_name AS cust_last,
               car.year, car.make, car.model,
               e.first_name AS sp_first, e.last_name AS sp_last
        FROM warranty w
        JOIN sale s     ON w.sale_id     = s.sale_id
        JOIN customer c ON s.customer_id = c.customer_id
        JOIN car        ON s.car_id      = car.car_id
        JOIN employee e ON w.employee_id = e.employee_id
        ORDER BY w.start_date DESC";

$result  = mysqli_query($conn, $sql);
$count   = mysqli_num_rows($result);

// Load all warranty items grouped by warranty_id
$items_by_warranty = [];
$items_res = mysqli_query($conn,
    "SELECT warranty_id, component, length_months, deductible FROM warranty_item ORDER BY warranty_id");
while ($item = mysqli_fetch_assoc($items_res)) {
    $items_by_warranty[$item['warranty_id']][] = $item;
}
?>

<p><strong><?php echo $count; ?> warranty record(s).</strong>
   &nbsp;<a href="warranty_form.php">+ Add warranty</a></p>

<?php if ($count > 0): ?>
<table>
    <tr>
        <th>Customer</th>
        <th>Car</th>
        <th>Salesperson</th>
        <th>Start Date</th>
        <th>Total Cost</th>
        <th>Payment</th>
        <th>Commission</th>
        <th>Components Covered</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)):
        $wid = $row['warranty_id'];
    ?>
    <tr>
        <td><?php echo $row['cust_first'] . ' ' . $row['cust_last']; ?></td>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></td>
        <td><?php echo $row['sp_first'] . ' ' . $row['sp_last']; ?></td>
        <td><?php echo $row['start_date']; ?></td>
        <td>$<?php echo number_format($row['total_cost'], 2); ?></td>
        <td>
            <?php if ($row['is_lump_sum']): ?>
                Lump sum
            <?php else: ?>
                $<?php echo number_format($row['monthly_cost'], 2); ?>/mo
            <?php endif; ?>
        </td>
        <td>$<?php echo number_format($row['commission'], 2); ?></td>
        <td>
            <?php if (!empty($items_by_warranty[$wid])): ?>
            <ul class="components">
                <?php foreach ($items_by_warranty[$wid] as $item): ?>
                <li>
                    <?php echo htmlspecialchars($item['component']); ?>
                    — <?php echo $item['length_months']; ?> months
                    — $<?php echo number_format($item['deductible'], 2); ?> deductible
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
                <span class="sub">No items</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>No warranties recorded yet.</p>
<?php endif; ?>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
