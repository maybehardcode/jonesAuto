<?php
// warranty_form.php — Form 3: Sell a warranty on a completed sale.
// One warranty can cover multiple components (warranty_items).
// Commission = 25% of total cost. Interest = 1%/month if financed.
require("db_connect.php");

// All sales with customer + car info for the dropdown
$sales = mysqli_query($conn,
    "SELECT s.sale_id, s.employee_id,
            c.first_name, c.last_name,
            car.year, car.make, car.model,
            e.first_name AS sp_first, e.last_name AS sp_last
     FROM sale s
     JOIN customer c ON s.customer_id = c.customer_id
     JOIN car        ON s.car_id = car.car_id
     JOIN employee e ON s.employee_id = e.employee_id
     ORDER BY c.last_name");

// Index sale → employee for JS auto-fill
$sale_employee = [];
$sales_rows    = [];
while ($r = mysqli_fetch_assoc($sales)) {
    $sales_rows[] = $r;
    $sale_employee[$r['sale_id']] = [
        'emp_id'   => $r['employee_id'],
        'emp_name' => $r['sp_first'] . ' ' . $r['sp_last']
    ];
}

// All salespersons for manual override
$salespersons = mysqli_query($conn,
    "SELECT employee_id, first_name, last_name FROM employee
     WHERE role = 'salesperson' ORDER BY last_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Warranty – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 720px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h3 { border-bottom: 2px solid #1a1a2e; padding-bottom: 5px; margin-top: 25px; }
        label { display: block; margin-top: 14px; font-weight: bold; }
        input[type=text], input[type=number], input[type=date],
        select { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; }
        .row { display: flex; gap: 20px; }
        .row > div { flex: 1; }
        input[type=submit] { margin-top: 25px; padding: 10px 30px; background: #1a1a2e;
                             color: white; border: none; cursor: pointer; font-size: 16px; }
        input[type=submit]:hover { background: #333; }
        .info-box { background: #f0f8ff; border: 1px solid #aad; padding: 12px;
                    margin-top: 12px; border-radius: 4px; }
        .info-box p { margin: 4px 0; font-size: 14px; }
        .note { font-weight: normal; font-size: 12px; color: #888; }
        .back { margin-top: 15px; display: block; }
    </style>
    <script>
        // Sale → salesperson mapping from PHP
        var saleData = <?php echo json_encode($sale_employee); ?>;

        function onSaleChange() {
            var sale_id = document.getElementById('sale_id').value;
            if (!sale_id || !saleData[sale_id]) return;
            // Auto-select the salesperson who made the original sale
            var sel = document.getElementById('employee_id');
            for (var i = 0; i < sel.options.length; i++) {
                if (sel.options[i].value == saleData[sale_id].emp_id) {
                    sel.selectedIndex = i;
                    break;
                }
            }
        }

        function calcWarranty() {
            var total    = parseFloat(document.getElementById('total_cost').value)    || 0;
            var months   = parseInt(document.getElementById('length_months').value)   || 0;
            var lump     = document.getElementById('is_lump_sum').value === '1';

            // Commission = 25% of total cost
            document.getElementById('commission').value = (total * 0.25).toFixed(2);

            // Monthly cost with 1%/month simple interest
            if (!lump && months > 0) {
                var total_with_interest = total * (1 + 0.01 * months);
                document.getElementById('monthly_cost').value =
                    (total_with_interest / months).toFixed(2);
            } else {
                document.getElementById('monthly_cost').value = '0.00';
            }
        }

        function onPaymentTypeChange() {
            var lump = document.getElementById('is_lump_sum').value === '1';
            document.getElementById('monthly_row').style.display = lump ? 'none' : '';
            calcWarranty();
        }
    </script>
</head>
<body>

<h1>Warranty — Sell a Warranty</h1>

<form action="save_warranty.php" method="post">

    <h3>Link to Sale</h3>
    <label>Sale / Customer</label>
    <select name="sale_id" id="sale_id" onchange="onSaleChange()" required>
        <option value="">-- select a sale --</option>
        <?php foreach ($sales_rows as $s): ?>
        <option value="<?php echo $s['sale_id']; ?>">
            <?php echo $s['last_name'] . ', ' . $s['first_name']
                . ' — ' . $s['year'] . ' ' . $s['make'] . ' ' . $s['model']
                . ' (Sale #' . $s['sale_id'] . ')'; ?>
        </option>
        <?php endforeach; ?>
    </select>

    <label>Salesperson <span class="note">(auto-filled from sale, can override)</span></label>
    <select name="employee_id" id="employee_id" required>
        <option value="">-- select --</option>
        <?php while ($sp = mysqli_fetch_assoc($salespersons)): ?>
        <option value="<?php echo $sp['employee_id']; ?>">
            <?php echo $sp['first_name'] . ' ' . $sp['last_name']; ?>
        </option>
        <?php endwhile; ?>
    </select>

    <h3>Warranty Details</h3>
    <div class="row">
        <div>
            <label>Start Date</label>
            <input type="date" name="start_date" required />
        </div>
        <div>
            <label>Payment Type</label>
            <select name="is_lump_sum" id="is_lump_sum" onchange="onPaymentTypeChange()">
                <option value="0">Monthly payments</option>
                <option value="1">Lump sum (upfront)</option>
            </select>
        </div>
    </div>

    <div class="row">
        <div>
            <label>Total Cost ($)</label>
            <input type="number" id="total_cost" name="total_cost" step="0.01" min="0"
                   required oninput="calcWarranty()" />
        </div>
        <div>
            <label>Commission ($) <span class="note">25% of total — editable</span></label>
            <input type="number" id="commission" name="commission" step="0.01" min="0" />
        </div>
    </div>

    <div id="monthly_row" class="row">
        <div>
            <label>Monthly Cost ($) <span class="note">auto-calculated with 1%/month interest</span></label>
            <input type="number" id="monthly_cost" name="monthly_cost"
                   step="0.01" min="0" value="0.00" readonly />
        </div>
        <div style="padding-top:35px">
            <div class="info-box">
                <p>Formula: (total × (1 + 0.01 × months)) ÷ months</p>
            </div>
        </div>
    </div>

    <h3>Component Covered <span class="note">(one item — add more after saving)</span></h3>
    <div class="row">
        <div>
            <label>Component</label>
            <select name="component">
                <option>Drivetrain</option>
                <option>Engine</option>
                <option>Transmission</option>
                <option>Exterior / Paint</option>
                <option>Electrical</option>
                <option>Air Conditioning</option>
                <option>Brakes</option>
                <option>Suspension</option>
                <option>Comprehensive</option>
            </select>
        </div>
        <div>
            <label>Length (months)</label>
            <input type="number" name="length_months" id="length_months" min="1" max="60"
                   value="12" required oninput="calcWarranty()" />
        </div>
        <div>
            <label>Deductible ($)</label>
            <input type="number" name="deductible" step="0.01" min="0" value="0.00" />
        </div>
    </div>

    <input type="submit" value="Save Warranty" />
</form>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
