<?php
// sale_form.php — Form 2: Record a car sold to a customer
// Accepts optional GET pre-fill from salesman_portal.php:
//   ?car_id=X  ?customer_id=Y  ?sp=Z  ?price=N  ?comm_pct=P
require("db_connect.php");

$pre_car_id     = isset($_GET['car_id'])      ? (int)$_GET['car_id']      : 0;
$pre_customer   = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$pre_sp         = isset($_GET['sp'])          ? (int)$_GET['sp']          : 0;
$pre_price      = isset($_GET['price'])       ? (float)$_GET['price']     : 0;
$pre_comm_pct   = isset($_GET['comm_pct'])    ? (float)$_GET['comm_pct']  : 5;

// Only show unsold cars + their floor prices (for profit-based commission calc)
$cars = mysqli_query($conn,
    "SELECT c.car_id, c.year, c.make, c.model, c.color,
            (p.price_paid + COALESCE(SUM(r.actual_cost), 0)) AS floor_price
     FROM car c
     JOIN purchase p ON c.car_id = p.car_id
     LEFT JOIN sale s ON c.car_id = s.car_id
     LEFT JOIN repair r ON c.car_id = r.car_id
     WHERE s.car_id IS NULL
     GROUP BY c.car_id, c.year, c.make, c.model, c.color, p.price_paid
     ORDER BY c.make, c.model");

$floor_prices = [];
$cars_rows = [];
while ($row = mysqli_fetch_assoc($cars)) {
    $floor_prices[$row['car_id']] = (float)$row['floor_price'];
    $cars_rows[] = $row;
}

// Pre-compute commission if arriving from portal
$pre_floor      = isset($floor_prices[$pre_car_id]) ? $floor_prices[$pre_car_id] : 0;
$pre_profit     = max(0, $pre_price - $pre_floor);
$pre_commission = $pre_profit * $pre_comm_pct / 100;

// All customers
$customers = mysqli_query($conn,
    "SELECT customer_id, first_name, last_name FROM customer ORDER BY last_name");

// Salespersons only
$salespersons = mysqli_query($conn,
    "SELECT employee_id, first_name, last_name FROM employee WHERE role = 'salesperson' ORDER BY last_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sale – JonesAuto</title>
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
        .note { color: #888; font-size: 13px; font-weight: normal; }
        .back { margin-top: 15px; display: block; }
    </style>
    <script>
        var floorPrices = <?php echo json_encode($floor_prices); ?>;
        var commPct = <?php echo $pre_comm_pct > 0 ? $pre_comm_pct : 5; ?>;

        function calcFinanced() {
            var price    = parseFloat(document.getElementById('sale_price').value)   || 0;
            var down     = parseFloat(document.getElementById('down_payment').value) || 0;
            var financed = price - down;
            document.getElementById('financed_amount').value = financed > 0 ? financed.toFixed(2) : '0.00';
        }

        // Commission = commPct% of profit (sale price − floor price)
        function calcCommission() {
            var carId  = document.getElementById('car_id').value;
            var price  = parseFloat(document.getElementById('sale_price').value) || 0;
            var floor  = floorPrices[carId] || 0;
            var profit = Math.max(0, price - floor);
            document.getElementById('commission').value = (profit * commPct / 100).toFixed(2);
            // Show floor/profit hint
            var hint = document.getElementById('comm-hint');
            if (carId && price > 0) {
                hint.textContent = 'floor $' + floor.toFixed(0) + ' \u2192 profit $' + profit.toFixed(0);
                hint.style.color = profit > 0 ? '#27ae60' : '#c0392b';
            } else {
                hint.textContent = '';
            }
        }
    </script>
</head>
<body>

<h1>Sale — Record Car Sold to Customer</h1>
<?php include("flash.php"); ?>

<form action="save_sale.php" method="post">

    <h3>Vehicle</h3>
    <label>Car (unsold inventory)</label>
    <select name="car_id" id="car_id" required onchange="calcCommission()">
        <option value="">-- select a car --</option>
        <?php foreach ($cars_rows as $c): ?>
        <option value="<?php echo $c['car_id']; ?>"
            <?php if ($pre_car_id === (int)$c['car_id']) echo 'selected'; ?>>
            <?php echo $c['year'] . ' ' . $c['make'] . ' ' . $c['model'] . ' (' . $c['color'] . ')'; ?>
        </option>
        <?php endforeach; ?>
    </select>

    <h3>Customer</h3>
    <label>Customer</label>
    <select name="customer_id" required>
        <option value="">-- select a customer --</option>
        <?php while ($cu = mysqli_fetch_assoc($customers)): ?>
        <option value="<?php echo $cu['customer_id']; ?>"
            <?php if ($pre_customer === (int)$cu['customer_id']) echo 'selected'; ?>>
            <?php echo $cu['last_name'] . ', ' . $cu['first_name']; ?>
        </option>
        <?php endwhile; ?>
    </select>

    <h3>Sale Details</h3>
    <div class="row">
        <div>
            <label>Salesperson</label>
            <select name="employee_id" required>
                <option value="">-- select --</option>
                <?php while ($sp = mysqli_fetch_assoc($salespersons)): ?>
                <option value="<?php echo $sp['employee_id']; ?>"
                    <?php if ($pre_sp === (int)$sp['employee_id']) echo 'selected'; ?>>
                    <?php echo $sp['first_name'] . ' ' . $sp['last_name']; ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label>Sale Date</label>
            <input type="date" name="sale_date" required />
        </div>
    </div>

    <div class="row">
        <div>
            <label>Sale Price ($)</label>
            <input type="number" id="sale_price" name="sale_price" step="0.01" min="0"
                   value="<?php echo $pre_price > 0 ? number_format($pre_price, 2, '.', '') : ''; ?>"
                   required oninput="calcFinanced(); calcCommission();" />
        </div>
        <div>
            <label>Down Payment ($) <span class="note">must cover purchase cost</span></label>
            <input type="number" id="down_payment" name="down_payment" step="0.01" min="0"
                   required oninput="calcFinanced();" />
        </div>
    </div>

    <div class="row">
        <div>
            <label>Financed Amount ($) <span class="note">auto-calculated</span></label>
            <input type="number" id="financed_amount" name="financed_amount" step="0.01" min="0" readonly />
        </div>
        <div>
            <label>Commission ($) <span class="note">default <?php echo $pre_comm_pct; ?>% of profit</span></label>
            <input type="number" id="commission" name="commission" step="0.01" min="0"
                   value="<?php echo $pre_price > 0 ? number_format($pre_commission, 2, '.', '') : ''; ?>" />
            <div id="comm-hint" style="font-size:12px;margin-top:3px;">
                <?php if ($pre_price > 0 && $pre_floor > 0): ?>
                floor $<?php echo number_format($pre_floor, 0); ?> &rarr;
                profit $<?php echo number_format($pre_profit, 0); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <input type="submit" value="Save Sale" />
</form>

<a class="back" href="<?php echo $pre_sp ? 'salesman_portal.php?sp=' . $pre_sp : 'index.php'; ?>">← Back</a>

</body>
</html>

<?php mysqli_close($conn); ?>
