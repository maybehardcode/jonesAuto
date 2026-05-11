<?php
require("db_connect.php");

$sales = mysqli_query($conn,
    "SELECT s.sale_id, c.first_name, c.last_name,
            car.year, car.make, car.model,
            s.financed_amount
     FROM sale s
     JOIN customer c   ON s.customer_id = c.customer_id
     JOIN car          ON s.car_id = car.car_id
     ORDER BY c.last_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input[type=text], input[type=number], input[type=date],
        select { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; }
        .row { display: flex; gap: 20px; }
        .row > div { flex: 1; }
        input[type=submit] { margin-top: 25px; padding: 10px 30px; background: #1a1a2e;
                             color: white; border: none; cursor: pointer; font-size: 16px; }
        input[type=submit]:hover { background: #333; }
        .back { margin-top: 15px; display: block; }
    </style>
</head>
<body>

<h1>Payment — Record Customer Payment</h1>

<form action="save_payment.php" method="post">

    <label>Sale / Customer</label>
    <select name="sale_id" required>
        <option value="">-- select a sale --</option>
        <?php while ($s = mysqli_fetch_assoc($sales)): ?>
        <option value="<?php echo $s['sale_id']; ?>">
            <?php echo $s['last_name'] . ', ' . $s['first_name']
                . ' — ' . $s['year'] . ' ' . $s['make'] . ' ' . $s['model']
                . ' (Sale #' . $s['sale_id'] . ')'; ?>
        </option>
        <?php endwhile; ?>
    </select>

    <div class="row">
        <div>
            <label>Date Due</label>
            <input type="date" name="date_due" required />
        </div>
        <div>
            <label>Date Paid</label>
            <input type="date" name="date_paid" />
        </div>
    </div>

    <div class="row">
        <div>
            <label>Amount Due ($)</label>
            <input type="number" name="amount_due" step="0.01" min="0" required />
        </div>
        <div>
            <label>Amount Paid ($)</label>
            <input type="number" name="amount_paid" step="0.01" min="0" value="0.00" />
        </div>
    </div>

    <label>Bank Account</label>
    <input type="text" name="bank_account" />

    <input type="submit" value="Save Payment" />
</form>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
