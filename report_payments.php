<?php
// report_payments.php — payment history for all customers
require("db_connect.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payments Report – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:hover td { background: #f5f5f5; }
        .late { color: #c0392b; font-weight: bold; }
        .unpaid { color: #e67e22; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Payment History</h1>
<?php include("flash.php"); ?>

<?php
$sql = "SELECT p.payment_id, p.date_due, p.date_paid, p.amount_due, p.amount_paid, p.bank_account,
               s.sale_id, s.financed_amount,
               c.first_name, c.last_name, c.late_payment_count, c.avg_days_late,
               car.year, car.make, car.model
        FROM payment p
        JOIN sale s     ON p.sale_id = s.sale_id
        JOIN customer c ON s.customer_id = c.customer_id
        JOIN car        ON s.car_id = car.car_id
        ORDER BY c.last_name, p.date_due";

$result = mysqli_query($conn, $sql);
?>

<table>
    <tr>
        <th>Customer</th>
        <th>Car</th>
        <th>Date Due</th>
        <th>Date Paid</th>
        <th>Amount Due</th>
        <th>Amount Paid</th>
        <th>Status</th>
        <th>Bank Account</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <?php
        // Determine payment status
        if ($row['date_paid'] === null) {
            $status = '<span class="unpaid">Unpaid</span>';
        } elseif ($row['date_paid'] > $row['date_due']) {
            $days = round((strtotime($row['date_paid']) - strtotime($row['date_due'])) / 86400);
            $status = '<span class="late">Late (' . $days . ' days)</span>';
        } else {
            $status = 'Paid';
        }
    ?>
    <tr>
        <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></td>
        <td><?php echo $row['date_due']; ?></td>
        <td><?php echo $row['date_paid'] ?? '—'; ?></td>
        <td>$<?php echo number_format($row['amount_due'], 2); ?></td>
        <td>$<?php echo number_format($row['amount_paid'], 2); ?></td>
        <td><?php echo $status; ?></td>
        <td><?php echo $row['bank_account']; ?></td>
    </tr>
    <?php endwhile; ?>
</table>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
