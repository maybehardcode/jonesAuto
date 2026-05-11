<?php
// report_sales.php — all sales with customer, car, and salesperson info
require("db_connect.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sales Report – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:hover td { background: #f5f5f5; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Sales Report</h1>
<?php include("flash.php"); ?>

<?php
$sql = "SELECT s.sale_id, s.sale_date,
               car.year, car.make, car.model,
               c.first_name AS cust_first, c.last_name AS cust_last,
               e.first_name AS emp_first,  e.last_name AS emp_last,
               s.sale_price, s.down_payment, s.financed_amount, s.commission
        FROM sale s
        JOIN car      ON s.car_id      = car.car_id
        JOIN customer c ON s.customer_id = c.customer_id
        JOIN employee e ON s.employee_id = e.employee_id
        ORDER BY s.sale_date DESC";

$result = mysqli_query($conn, $sql);
$count  = mysqli_num_rows($result);
?>

<p><strong>Total sales: <?php echo $count; ?></strong></p>

<?php if ($count > 0): ?>
<table>
    <tr>
        <th>#</th>
        <th>Date</th>
        <th>Car</th>
        <th>Customer</th>
        <th>Salesperson</th>
        <th>Sale Price</th>
        <th>Down Payment</th>
        <th>Financed</th>
        <th>Commission</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr>
        <td><?php echo $row['sale_id']; ?></td>
        <td><?php echo $row['sale_date']; ?></td>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></td>
        <td><?php echo $row['cust_first'] . ' ' . $row['cust_last']; ?></td>
        <td><?php echo $row['emp_first'] . ' ' . $row['emp_last']; ?></td>
        <td>$<?php echo number_format($row['sale_price'], 2); ?></td>
        <td>$<?php echo number_format($row['down_payment'], 2); ?></td>
        <td>$<?php echo number_format($row['financed_amount'], 2); ?></td>
        <td>$<?php echo number_format($row['commission'], 2); ?></td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>No sales recorded yet.</p>
<?php endif; ?>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
