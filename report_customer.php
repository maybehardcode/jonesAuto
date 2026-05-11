<?php
require("db_connect.php");

$search      = isset($_GET['search']) ? trim($_GET['search']) : '';
$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

// Search results
$search_results = [];
if ($search !== '') {
    $stmt = mysqli_prepare($conn,
        "SELECT customer_id, first_name, last_name, phone, city
         FROM customer
         WHERE first_name LIKE ? OR last_name LIKE ?
         ORDER BY last_name");
    $like = '%' . $search . '%';
    mysqli_stmt_bind_param($stmt, "ss", $like, $like);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $search_results[] = $r;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Customer Lookup – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h2, h3 { color: #444; margin-top: 25px; }
        form.search { margin: 20px 0; display: flex; gap: 10px; }
        form.search input[type=text] { flex: 1; padding: 8px; font-size: 15px; }
        form.search button { padding: 8px 20px; background: #1a1a2e; color: white; border: none; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:hover td { background: #f5f5f5; }
        .profit  { color: #27ae60; font-weight: bold; }
        .late    { color: #c0392b; font-weight: bold; }
        .unpaid  { color: #e67e22; }
        .info-box { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-top: 15px; }
        .info-box p { margin: 5px 0; }
        a.pick { color: #1a1a2e; font-weight: bold; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Customer Account Lookup</h1>

<form class="search" method="get" action="report_customer.php">
    <input type="text" name="search" placeholder="Search by first or last name..."
           value="<?php echo htmlspecialchars($search); ?>" />
    <button type="submit">Search</button>
</form>

<?php if ($search !== '' && count($search_results) === 0): ?>
    <p>No customers found matching "<?php echo htmlspecialchars($search); ?>".</p>

<?php elseif (count($search_results) > 0 && $customer_id === 0): ?>
    <h3>Results for "<?php echo htmlspecialchars($search); ?>"</h3>
    <table>
        <tr><th>Name</th><th>Phone</th><th>City</th><th></th></tr>
        <?php foreach ($search_results as $r): ?>
        <tr>
            <td><?php echo $r['first_name'] . ' ' . $r['last_name']; ?></td>
            <td><?php echo $r['phone']; ?></td>
            <td><?php echo $r['city']; ?></td>
            <td><a class="pick" href="?customer_id=<?php echo $r['customer_id']; ?>">View Account →</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if ($customer_id > 0):
    $stmt = mysqli_prepare($conn,
        "SELECT * FROM customer WHERE customer_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $cust = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$cust) { echo "<p>Customer not found.</p>"; } else {
?>
    <h2><?php echo $cust['first_name'] . ' ' . $cust['last_name']; ?></h2>

    <div class="info-box">
        <p><strong>Phone:</strong> <?php echo $cust['phone']; ?> &nbsp;|&nbsp;
           <strong>City:</strong> <?php echo $cust['city'] . ', ' . $cust['province']; ?> &nbsp;|&nbsp;
           <strong>DOB:</strong> <?php echo $cust['dob']; ?></p>
        <p><strong>Late payments:</strong> <?php echo $cust['late_payment_count']; ?> &nbsp;|&nbsp;
           <strong>Avg days late:</strong> <?php echo number_format($cust['avg_days_late'], 1); ?></p>
    </div>

    <?php
    $stmt = mysqli_prepare($conn,
        "SELECT * FROM employment WHERE customer_id = ? ORDER BY start_date DESC");
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $emp_result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    ?>

    <h3>Employment History</h3>
    <table>
        <tr><th>Employer</th><th>Title</th><th>Start Date</th><th>Supervisor Phone</th></tr>
        <?php while ($e = mysqli_fetch_assoc($emp_result)): ?>
        <tr>
            <td><?php echo $e['employer']; ?></td>
            <td><?php echo $e['title']; ?></td>
            <td><?php echo $e['start_date']; ?></td>
            <td><?php echo $e['supervisor_phone']; ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <?php
    $stmt = mysqli_prepare($conn,
        "SELECT s.sale_id, s.sale_date, s.sale_price, s.down_payment, s.financed_amount,
                car.year, car.make, car.model,
                e.first_name AS sp_first, e.last_name AS sp_last,
                COALESCE(SUM(p.amount_paid), 0)             AS total_paid,
                COALESCE(SUM(p.amount_due), 0)              AS total_due,
                COALESCE(SUM(p.amount_due), 0)
                  - COALESCE(SUM(p.amount_paid), 0)         AS balance_remaining
         FROM sale s
         JOIN car        ON s.car_id      = car.car_id
         JOIN employee e ON s.employee_id = e.employee_id
         LEFT JOIN payment p ON s.sale_id = p.sale_id
         WHERE s.customer_id = ?
         GROUP BY s.sale_id, car.car_id, e.employee_id");
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $sale_result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    ?>

    <h3>Purchase History</h3>
    <?php while ($s = mysqli_fetch_assoc($sale_result)):
        $sale_id = $s['sale_id'];
    ?>
    <table>
        <tr>
            <th>Car</th><th>Sale Date</th><th>Sale Price</th>
            <th>Down Payment</th><th>Financed</th><th>Balance Remaining</th>
        </tr>
        <tr>
            <td><?php echo $s['year'] . ' ' . $s['make'] . ' ' . $s['model']; ?></td>
            <td><?php echo $s['sale_date']; ?></td>
            <td>$<?php echo number_format($s['sale_price'], 2); ?></td>
            <td>$<?php echo number_format($s['down_payment'], 2); ?></td>
            <td>$<?php echo number_format($s['financed_amount'], 2); ?></td>
            <td class="profit">$<?php echo number_format($s['balance_remaining'], 2); ?></td>
        </tr>
    </table>

    <?php
        $stmt2 = mysqli_prepare($conn,
            "SELECT date_due, date_paid, amount_due, amount_paid, bank_account
             FROM payment WHERE sale_id = ? ORDER BY date_due");
        mysqli_stmt_bind_param($stmt2, "i", $sale_id);
        mysqli_stmt_execute($stmt2);
        $pay_result = mysqli_stmt_get_result($stmt2);
        mysqli_stmt_close($stmt2);
    ?>
    <table>
        <tr><th>Due Date</th><th>Date Paid</th><th>Amount Due</th><th>Amount Paid</th><th>Status</th><th>Bank</th></tr>
        <?php while ($p = mysqli_fetch_assoc($pay_result)):
            if ($p['date_paid'] === null) {
                $status = '<span class="unpaid">Unpaid</span>';
            } elseif ($p['date_paid'] > $p['date_due']) {
                $days = round((strtotime($p['date_paid']) - strtotime($p['date_due'])) / 86400);
                $status = '<span class="late">Late (' . $days . ' days)</span>';
            } else {
                $status = 'Paid';
            }
        ?>
        <tr>
            <td><?php echo $p['date_due']; ?></td>
            <td><?php echo $p['date_paid'] ?? '—'; ?></td>
            <td>$<?php echo number_format($p['amount_due'], 2); ?></td>
            <td>$<?php echo number_format($p['amount_paid'], 2); ?></td>
            <td><?php echo $status; ?></td>
            <td><?php echo $p['bank_account']; ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <?php endwhile; ?>

<?php } endif; ?>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
