<?php
require("db_connect.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Commission Report – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h2 { color: #444; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:hover td { background: #f5f5f5; }
        .total { font-weight: bold; background: #eef; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Salesperson Commission Report</h1>

<?php
// --- Commission from car sales, grouped by salesperson ---
// multi-table JOIN + GROUP BY + aggregate
$sql_sales = "SELECT e.employee_id,
                     e.first_name, e.last_name,
                     COUNT(s.sale_id)       AS num_sales,
                     SUM(s.commission)      AS sales_commission
              FROM employee e
              LEFT JOIN sale s ON e.employee_id = s.employee_id
              WHERE e.role = 'salesperson'
              GROUP BY e.employee_id, e.first_name, e.last_name
              ORDER BY sales_commission DESC";

$result_sales = mysqli_query($conn, $sql_sales);

// --- Commission from warranties, grouped by salesperson ---
//  JOIN + GROUP BY + aggregate
$sql_warranty = "SELECT e.employee_id,
                        SUM(w.commission) AS warranty_commission,
                        COUNT(w.warranty_id) AS num_warranties
                 FROM employee e
                 LEFT JOIN warranty w ON e.employee_id = w.employee_id
                 WHERE e.role = 'salesperson'
                 GROUP BY e.employee_id";

// Index warranty commissions by employee_id for easy lookup
$warranty_data = [];
$result_warranty = mysqli_query($conn, $sql_warranty);
while ($wr = mysqli_fetch_assoc($result_warranty)) {
    $warranty_data[$wr['employee_id']] = $wr;
}
?>

<h2>Commission by Salesperson</h2>
<table>
    <tr>
        <th>Salesperson</th>
        <th>Car Sales</th>
        <th>Car Commission</th>
        <th>Warranties Sold</th>
        <th>Warranty Commission</th>
        <th>Total Commission</th>
    </tr>
    <?php
    $grand_total = 0;
    while ($row = mysqli_fetch_assoc($result_sales)):
        $eid      = $row['employee_id'];
        $w_comm   = isset($warranty_data[$eid]) ? (float)$warranty_data[$eid]['warranty_commission'] : 0;
        $w_count  = isset($warranty_data[$eid]) ? (int)$warranty_data[$eid]['num_warranties'] : 0;
        $s_comm   = (float)$row['sales_commission'];
        $total    = $s_comm + $w_comm;
        $grand_total += $total;
    ?>
    <tr>
        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
        <td><?php echo (int)$row['num_sales']; ?></td>
        <td>$<?php echo number_format($s_comm, 2); ?></td>
        <td><?php echo $w_count; ?></td>
        <td>$<?php echo number_format($w_comm, 2); ?></td>
        <td>$<?php echo number_format($total, 2); ?></td>
    </tr>
    <?php endwhile; ?>
    <tr class="total">
        <td colspan="5">Grand Total</td>
        <td>$<?php echo number_format($grand_total, 2); ?></td>
    </tr>
</table>

<?php
$sql_detail = "SELECT e.first_name, e.last_name,
                      s.sale_date, s.sale_price, s.commission,
                      car.year, car.make, car.model
               FROM sale s
               JOIN employee e ON s.employee_id = e.employee_id
               JOIN car        ON s.car_id = car.car_id
               ORDER BY e.last_name, s.sale_date";

$result_detail = mysqli_query($conn, $sql_detail);
?>

<h2>Sale-by-Sale Breakdown</h2>
<table>
    <tr>
        <th>Salesperson</th>
        <th>Date</th>
        <th>Car</th>
        <th>Sale Price</th>
        <th>Commission</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result_detail)): ?>
    <tr>
        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
        <td><?php echo $row['sale_date']; ?></td>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></td>
        <td>$<?php echo number_format($row['sale_price'], 2); ?></td>
        <td>$<?php echo number_format($row['commission'], 2); ?></td>
    </tr>
    <?php endwhile; ?>
</table>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
