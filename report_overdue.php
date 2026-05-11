<?php
// report_overdue.php
// Shows all unpaid/overdue payments and outstanding balances per customer.
// Advanced queries: subquery for balance calculation, date comparison for overdue.
require("db_connect.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Overdue Payments – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h2 { color: #444; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:hover td { background: #f5f5f5; }
        .overdue { color: #c0392b; font-weight: bold; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Overdue &amp; Outstanding Payments</h1>

<?php
// --- Query 1: Payments past due date and still unpaid ---
// Advanced: multi-table JOIN + date comparison using CURDATE()
$sql_overdue = "SELECT c.first_name, c.last_name, c.phone,
                       car.year, car.make, car.model,
                       p.date_due, p.amount_due,
                       DATEDIFF(CURDATE(), p.date_due) AS days_overdue
                FROM payment p
                JOIN sale s     ON p.sale_id = s.sale_id
                JOIN customer c ON s.customer_id = c.customer_id
                JOIN car        ON s.car_id = car.car_id
                WHERE p.date_paid IS NULL
                  AND p.date_due < CURDATE()
                ORDER BY days_overdue DESC";

$result_overdue = mysqli_query($conn, $sql_overdue);
$count_overdue  = mysqli_num_rows($result_overdue);
?>

<h2>Overdue Payments <span style="color:#c0392b">(<?php echo $count_overdue; ?>)</span></h2>

<?php if ($count_overdue > 0): ?>
<table>
    <tr>
        <th>Customer</th>
        <th>Phone</th>
        <th>Car</th>
        <th>Due Date</th>
        <th>Amount Due</th>
        <th>Days Overdue</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result_overdue)): ?>
    <tr>
        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
        <td><?php echo $row['phone']; ?></td>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></td>
        <td><?php echo $row['date_due']; ?></td>
        <td>$<?php echo number_format($row['amount_due'], 2); ?></td>
        <td class="overdue"><?php echo $row['days_overdue']; ?> days</td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>No overdue payments.</p>
<?php endif; ?>

<?php
// --- Query 2: Outstanding balance per customer ---
// Advanced: subquery calculates total paid vs total owed per sale,
// outer query filters to customers who still owe money.
$sql_balance = "SELECT c.first_name, c.last_name, c.phone,
                       c.late_payment_count, c.avg_days_late,
                       car.year, car.make, car.model,
                       s.sale_id, s.financed_amount,
                       SUM(p.amount_paid)  AS total_paid,
                       SUM(p.amount_due)   AS total_due,
                       SUM(p.amount_due) - SUM(p.amount_paid) AS balance_remaining
                FROM sale s
                JOIN customer c ON s.customer_id = c.customer_id
                JOIN car        ON s.car_id = car.car_id
                LEFT JOIN payment p ON s.sale_id = p.sale_id
                GROUP BY s.sale_id, c.customer_id, car.car_id
                HAVING balance_remaining > 0
                ORDER BY balance_remaining DESC";

$result_balance = mysqli_query($conn, $sql_balance);
$count_balance  = mysqli_num_rows($result_balance);
?>

<h2>Outstanding Balances by Customer (<?php echo $count_balance; ?>)</h2>

<?php if ($count_balance > 0): ?>
<table>
    <tr>
        <th>Customer</th>
        <th>Phone</th>
        <th>Car</th>
        <th>Financed</th>
        <th>Total Paid</th>
        <th>Balance Remaining</th>
        <th>Late Payments</th>
        <th>Avg Days Late</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result_balance)): ?>
    <tr>
        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
        <td><?php echo $row['phone']; ?></td>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></td>
        <td>$<?php echo number_format($row['financed_amount'], 2); ?></td>
        <td>$<?php echo number_format($row['total_paid'], 2); ?></td>
        <td>$<?php echo number_format($row['balance_remaining'], 2); ?></td>
        <td><?php echo $row['late_payment_count']; ?></td>
        <td><?php echo number_format($row['avg_days_late'], 1); ?> days</td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>All financed sales are fully paid.</p>
<?php endif; ?>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
