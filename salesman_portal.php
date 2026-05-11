<?php
// salesman_portal.php — Salesperson dashboard.
// Stat cards, customer search, interactive commission calculator on lot cars.
require("db_connect.php");
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';

// --- Salesperson list ---
$sp_list = [];
$r = mysqli_query($conn,
    "SELECT employee_id, first_name, last_name FROM employee
     WHERE role = 'salesperson' ORDER BY last_name");
while ($row = mysqli_fetch_assoc($r)) {
    $sp_list[$row['employee_id']] = $row;
}
reset($sp_list);
$default_sp = key($sp_list);
$sp_id = (isset($_GET['sp']) && isset($sp_list[(int)$_GET['sp']]))
          ? (int)$_GET['sp'] : $default_sp;
$sp = $sp_list[$sp_id];

// --- Stats ---
// Cars on lot (all, not just this salesperson)
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS n FROM car c
     JOIN purchase p ON c.car_id = p.car_id
     LEFT JOIN sale s ON c.car_id = s.car_id
     WHERE s.car_id IS NULL");
$lot_count = mysqli_fetch_assoc($r)['n'];

// Sales this month — selected salesperson
$stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS n,
            COALESCE(SUM(sale_price), 0) AS revenue,
            COALESCE(SUM(commission),  0) AS car_comm
     FROM sale
     WHERE employee_id = ?
       AND MONTH(sale_date) = MONTH(CURDATE())
       AND YEAR(sale_date)  = YEAR(CURDATE())");
mysqli_stmt_bind_param($stmt, "i", $sp_id);
mysqli_stmt_execute($stmt);
$sales_stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Warranty commissions this month — selected salesperson
$stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS n,
            COALESCE(SUM(commission), 0) AS warr_comm
     FROM warranty
     WHERE employee_id = ?
       AND MONTH(start_date) = MONTH(CURDATE())
       AND YEAR(start_date)  = YEAR(CURDATE())");
mysqli_stmt_bind_param($stmt, "i", $sp_id);
mysqli_stmt_execute($stmt);
$warr_stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$total_comm = (float)$sales_stats['car_comm'] + (float)$warr_stats['warr_comm'];

// --- Lot data for commission calculator ---
// Advanced: 4-table JOIN with aggregated repair costs, computed floor price
$lot_result = mysqli_query($conn,
    "SELECT c.car_id, c.year, c.make, c.model, c.color, c.car_condition,
            c.book_price, c.style, c.mileage,
            p.price_paid, p.purchase_date,
            COALESCE(SUM(r.actual_cost),     0) AS actual_repairs,
            COALESCE(SUM(r.estimated_cost),  0) AS est_repairs,
            COUNT(r.repair_id)                  AS num_repairs,
            (p.price_paid + COALESCE(SUM(r.actual_cost), 0)) AS floor_price
     FROM car c
     JOIN purchase p ON c.car_id = p.car_id
     LEFT JOIN sale s ON c.car_id = s.car_id
     LEFT JOIN repair r ON c.car_id = r.car_id
     WHERE s.car_id IS NULL
     GROUP BY c.car_id, c.year, c.make, c.model, c.color, c.car_condition,
              c.book_price, c.style, c.mileage, p.price_paid, p.purchase_date
     ORDER BY c.make, c.model");

$lot_data = [];
while ($row = mysqli_fetch_assoc($lot_result)) {
    $lot_data[$row['car_id']] = $row;
}

// --- Recent sales by this salesperson (last 5) ---
$stmt = mysqli_prepare($conn,
    "SELECT s.sale_id, s.sale_date, s.sale_price, s.commission,
            c.year, c.make, c.model,
            cu.first_name, cu.last_name
     FROM sale s
     JOIN car c       ON s.car_id      = c.car_id
     JOIN customer cu ON s.customer_id = cu.customer_id
     WHERE s.employee_id = ?
     ORDER BY s.sale_date DESC
     LIMIT 5");
mysqli_stmt_bind_param($stmt, "i", $sp_id);
mysqli_stmt_execute($stmt);
$recent_sales = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Salesperson Portal – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1100px; margin: 40px auto; background: #f4f6f8; }
        header { background: #1a3a4a; color: white; padding: 18px 25px;
                 display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
        header h1 { margin: 0; font-size: 22px; }
        header .hlinks a { color: #aed6f1; font-size: 13px; text-decoration: none; margin-left: 16px; }
        header .hlinks a:hover { color: white; }
        .content { padding: 25px; }

        /* Salesperson selector */
        .sp-bar { display: flex; align-items: center; gap: 12px; margin-bottom: 22px;
                  background: white; padding: 12px 16px; border-radius: 6px;
                  box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        .sp-bar label { font-weight: bold; white-space: nowrap; margin: 0; }
        .sp-bar select { padding: 6px 10px; border: 1px solid #ccc; border-radius: 3px; }
        .sp-bar button { padding: 6px 16px; background: #1a3a4a; color: white;
                         border: none; border-radius: 3px; cursor: pointer; }

        /* Stat cards */
        .cards { display: flex; gap: 16px; margin-bottom: 28px; flex-wrap: wrap; }
        .card { flex: 1; min-width: 150px; background: white; border-radius: 6px;
                padding: 16px 18px; box-shadow: 0 1px 4px rgba(0,0,0,.1); text-align: center; }
        .card .num   { font-size: 32px; font-weight: bold; margin: 6px 0; }
        .card .label { font-size: 12px; color: #777; }
        .card .sub   { font-size: 11px; color: #aaa; margin-top: 3px; }
        .card.ok   .num { color: #27ae60; }
        .card.earn .num { color: #1a5276; }
        .card.warn .num { color: #e67e22; }

        /* Actions */
        .actions { display: flex; gap: 12px; margin-bottom: 28px; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 10px 20px; background: #1a3a4a;
               color: white; text-decoration: none; border-radius: 4px; font-size: 14px; }
        .btn:hover { background: #0f2535; }
        .btn.sec { background: #6c7a7d; }
        .btn.sec:hover { background: #556468; }

        /* Section headers */
        h2 { color: #1a3a4a; border-bottom: 2px solid #1a3a4a; padding-bottom: 6px; margin-top: 0; }

        /* Two-column layout */
        .two-col { display: flex; gap: 24px; margin-bottom: 28px; }
        .two-col .col-left  { flex: 1; min-width: 280px; }
        .two-col .col-right { flex: 2; min-width: 300px; }

        /* Customer search */
        .search-box { display: flex; gap: 8px; }
        .search-box input { flex: 1; padding: 9px; border: 1px solid #ccc;
                            border-radius: 3px; font-size: 14px; }
        .search-box input:focus { outline: none; border-color: #1a3a4a; }
        #cust-results { margin-top: 10px; }
        .cust-row { background: white; border: 1px solid #ddd; border-radius: 4px;
                    padding: 9px 12px; margin-bottom: 6px; display: flex;
                    align-items: center; gap: 10px; }
        .cust-row .cname { font-weight: bold; flex: 1; }
        .cust-row .cinfo { font-size: 12px; color: #777; flex: 1.5; }
        .cust-row a.btn-sm { padding: 4px 12px; font-size: 12px; background: #1a3a4a;
                             color: white; text-decoration: none; border-radius: 3px; }
        .cust-row a.btn-sm:hover { background: #0f2535; }
        #cust-status { font-size: 13px; color: #888; margin-top: 6px; font-style: italic; }
        .add-cust { margin-top: 10px; }

        /* Flash */
        .flash { background: #d4edda; border: 1px solid #c3e6cb; color: #155724;
                 padding: 10px 16px; margin-bottom: 20px; border-radius: 4px; }

        /* Lot / commission calculator table */
        .lot-filters { display: flex; gap: 10px; margin-bottom: 12px; flex-wrap: wrap; align-items: center; }
        .lot-filters select, .lot-filters input[type=text]
            { padding: 6px 10px; border: 1px solid #ccc; border-radius: 3px; font-size: 13px; }
        .lot-filters label { font-size: 13px; font-weight: bold; margin: 0; }

        table { width: 100%; border-collapse: collapse; background: white;
                border-radius: 6px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        th { background: #1a3a4a; color: white; padding: 10px 10px; text-align: left; font-size: 12px; }
        td { padding: 8px 10px; border-bottom: 1px solid #eee; font-size: 13px; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f5f9fc; }
        .sub { font-size: 11px; color: #999; }
        .tag { display: inline-block; background: #eef; border: 1px solid #aad;
               border-radius: 3px; padding: 1px 5px; font-size: 11px; margin: 1px; }

        /* Commission calculator cells */
        .calc-input { width: 90px; padding: 5px 7px; border: 1px solid #ccc;
                      border-radius: 3px; font-size: 13px; text-align: right; }
        .comm-input { width: 55px; padding: 5px 7px; border: 1px solid #ccc;
                      border-radius: 3px; font-size: 13px; text-align: right; }
        .earn-cell { font-weight: bold; color: #1a5276; font-size: 13px; }
        .calc-note  { font-size: 11px; margin-top: 3px; min-height: 14px; }
        .floor-warn { color: #c0392b; }
        .comm-low   { color: #e67e22; }

        .btn-sell { display: inline-block; padding: 5px 14px; background: #27ae60;
                    color: white; text-decoration: none; border-radius: 3px; font-size: 12px;
                    white-space: nowrap; }
        .btn-sell:hover { background: #1e8449; }

        /* Recent sales table */
        .recent-table td { padding: 7px 10px; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 3px;
                 font-size: 11px; font-weight: bold; }
        .badge-ok { background: #d5f5e3; color: #1e8449; }
    </style>
    <script>
        var lotData = <?php echo json_encode($lot_data); ?>;
        var DEFAULT_COMM = 5;

        // --- Commission calculator ---
        function recalc(car_id) {
            var car = lotData[car_id];
            var ask = parseFloat(document.getElementById('ask_' + car_id).value);
            var pct = parseFloat(document.getElementById('pct_' + car_id).value);

            if (isNaN(ask) || isNaN(pct)) return;

            var floor      = parseFloat(car.floor_price);
            var profit     = Math.max(0, ask - floor);
            var commission = profit * pct / 100;
            var aboveFloor = ask >= floor;
            var belowStd   = pct < DEFAULT_COMM;

            // Style ask price input
            var askEl = document.getElementById('ask_' + car_id);
            askEl.style.background   = aboveFloor ? '#efffef' : '#fff0f0';
            askEl.style.borderColor  = aboveFloor ? '#27ae60' : '#c0392b';

            // Style commission % input
            var pctEl = document.getElementById('pct_' + car_id);
            pctEl.style.color       = belowStd ? '#e67e22' : '#333';
            pctEl.style.fontWeight  = belowStd ? 'bold' : 'normal';

            // Commission $
            document.getElementById('earn_' + car_id).textContent = '$' + commission.toFixed(0);
            document.getElementById('profit_' + car_id).textContent = 'profit $' + profit.toFixed(0);

            // Note
            var noteEl = document.getElementById('note_' + car_id);
            if (!aboveFloor) {
                noteEl.textContent = '\u26A0 Below floor \u2014 dealership loses money';
                noteEl.className   = 'calc-note floor-warn';
            } else if (belowStd) {
                noteEl.textContent = '\u2193 Reduced rate \u2014 lower commission, easier sell';
                noteEl.className   = 'calc-note comm-low';
            } else {
                noteEl.textContent = '\u2713 Standard rate';
                noteEl.className   = 'calc-note';
                noteEl.style.color = '#888';
            }

            // Update sell link to carry ask price and comm %
            var sellLink = document.getElementById('sell_' + car_id);
            sellLink.href = 'sale_form.php?car_id=' + car_id
                          + '&sp=<?php echo $sp_id; ?>'
                          + '&price=' + ask.toFixed(2)
                          + '&comm_pct=' + pct;
        }

        function resetComm(car_id) {
            document.getElementById('pct_' + car_id).value = DEFAULT_COMM;
            recalc(car_id);
        }

        // --- Client-side lot filter ---
        function filterLot() {
            var makeVal  = document.getElementById('filter-make').value.toLowerCase();
            var condVal  = document.getElementById('filter-cond').value.toLowerCase();
            var rows = document.querySelectorAll('tr.lot-row');
            rows.forEach(function(row) {
                var make = row.dataset.make.toLowerCase();
                var cond = row.dataset.cond.toLowerCase();
                var show = (makeVal === '' || make === makeVal)
                        && (condVal === '' || cond === condVal);
                row.style.display = show ? '' : 'none';
            });
        }

        // --- Customer search (AJAX) ---
        var searchTimer = null;
        function onSearchInput() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(doSearch, 350);
        }
        function doSearch() {
            var q = document.getElementById('cust-search').value.trim();
            var status = document.getElementById('cust-status');
            var results = document.getElementById('cust-results');

            if (q.length < 2) {
                results.innerHTML = '';
                status.textContent = 'Type at least 2 characters to search.';
                return;
            }
            status.textContent = 'Searching...';
            results.innerHTML  = '';

            fetch('get_customer_search.php?q=' + encodeURIComponent(q))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.length === 0) {
                    status.textContent = 'No customers found.';
                    return;
                }
                status.textContent = data.length + ' result(s)';
                results.innerHTML  = '';
                data.forEach(function(c) {
                    var last = c.last_sale ? 'Last purchase: ' + c.last_sale : 'No purchases yet';
                    var div = document.createElement('div');
                    div.className = 'cust-row';
                    div.innerHTML =
                        '<span class="cname">' + c.last_name + ', ' + c.first_name + '</span>' +
                        '<span class="cinfo">' + (c.phone || 'No phone') + '<br>' +
                            c.num_purchases + ' purchase(s) &mdash; ' + last + '</span>' +
                        '<a class="btn-sm" href="sale_form.php?customer_id=' + c.customer_id +
                            '&sp=<?php echo $sp_id; ?>">Start Sale</a>';
                    results.appendChild(div);
                });
            });
        }
    </script>
</head>
<body>

<header>
    <h1>JonesAuto — Salesperson Portal</h1>
    <div class="hlinks">
        <a href="buyer_portal.php">Buyer Portal</a>
        <a href="office_portal.php">Management Portal</a>
        <a href="index.php">Main Menu</a>
    </div>
</header>

<div class="content">

<?php if ($msg === 'sale_saved'): ?>
<div class="flash">Sale recorded successfully.</div>
<?php elseif ($msg === 'warranty_saved'): ?>
<div class="flash">Warranty saved.</div>
<?php endif; ?>

<!-- Salesperson selector -->
<form class="sp-bar" method="get" action="salesman_portal.php">
    <label>Viewing as:</label>
    <select name="sp">
        <?php foreach ($sp_list as $id => $s): ?>
        <option value="<?php echo $id; ?>" <?php if ($id === $sp_id) echo 'selected'; ?>>
            <?php echo $s['first_name'] . ' ' . $s['last_name']; ?>
        </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Switch</button>
    <span style="font-size:13px;color:#888;">Stats below are for the selected salesperson.</span>
</form>

<!-- Stat cards -->
<div class="cards">
    <div class="card ok">
        <div class="num"><?php echo $lot_count; ?></div>
        <div class="label">Cars on Lot</div>
        <div class="sub">available to sell</div>
    </div>
    <div class="card <?php echo $sales_stats['n'] > 0 ? 'ok' : ''; ?>">
        <div class="num"><?php echo $sales_stats['n']; ?></div>
        <div class="label">Sales This Month</div>
        <div class="sub">$<?php echo number_format($sales_stats['revenue'], 0); ?> revenue</div>
    </div>
    <div class="card earn">
        <div class="num">$<?php echo number_format($total_comm, 0); ?></div>
        <div class="label">Commission This Month</div>
        <div class="sub">
            Car: $<?php echo number_format($sales_stats['car_comm'], 0); ?>
            &nbsp;|&nbsp;
            Warranty: $<?php echo number_format($warr_stats['warr_comm'], 0); ?>
        </div>
    </div>
    <div class="card <?php echo $warr_stats['n'] > 0 ? 'ok' : ''; ?>">
        <div class="num"><?php echo $warr_stats['n']; ?></div>
        <div class="label">Warranties Sold</div>
        <div class="sub">this month</div>
    </div>
</div>

<!-- Quick actions -->
<h2>Quick Actions</h2>
<div class="actions">
    <a class="btn" href="sale_form.php?sp=<?php echo $sp_id; ?>">+ New Sale</a>
    <a class="btn" href="customer_form.php">+ New Customer</a>
    <a class="btn" href="warranty_form.php">+ Warranty</a>
    <a class="btn sec" href="report_commissions.php">Commission Report</a>
    <a class="btn sec" href="report_customer.php">Customer Lookup</a>
    <a class="btn sec" href="report_warranties.php">Warranties</a>
</div>

<!-- Customer search + Recent sales -->
<div class="two-col">

    <!-- Left: customer search -->
    <div class="col-left">
        <h2>Customer Search</h2>
        <div class="search-box">
            <input type="text" id="cust-search" placeholder="Search by name or phone..."
                   oninput="onSearchInput()" autocomplete="off" />
        </div>
        <div id="cust-status" style="font-size:13px;color:#888;margin-top:6px;">
            Type at least 2 characters to search.
        </div>
        <div id="cust-results"></div>
        <div class="add-cust">
            <a class="btn" href="customer_form.php" style="font-size:13px;padding:8px 16px;">
                + Add New Customer
            </a>
        </div>
    </div>

    <!-- Right: recent sales -->
    <div class="col-right">
        <h2>My Recent Sales</h2>
        <table class="recent-table">
            <tr>
                <th>Car</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Price</th>
                <th>Commission</th>
            </tr>
            <?php
            $recent_count = 0;
            while ($row = mysqli_fetch_assoc($recent_sales)):
                $recent_count++;
            ?>
            <tr>
                <td><strong><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></strong></td>
                <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
                <td><?php echo $row['sale_date']; ?></td>
                <td>$<?php echo number_format($row['sale_price'], 0); ?></td>
                <td><span class="badge badge-ok">$<?php echo number_format($row['commission'], 0); ?></span></td>
            </tr>
            <?php endwhile; ?>
            <?php if ($recent_count === 0): ?>
            <tr><td colspan="5" style="color:#999;font-style:italic;padding:12px">No sales recorded yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

<!-- Lot — Commission Calculator -->
<h2>Lot — Commission Calculator</h2>
<p style="font-size:13px;color:#555;margin-top:-10px;margin-bottom:14px;">
    Adjust <strong>Ask Price</strong> and <strong>Comm&nbsp;%</strong> per car to model your earnings.
    Lowering your rate gives pricing flexibility to close the deal — floor price must always be met.
</p>

<div class="lot-filters">
    <label>Make:</label>
    <select id="filter-make" onchange="filterLot()">
        <option value="">All</option>
        <?php
        $makes_seen = [];
        foreach ($lot_data as $car) {
            if (!in_array($car['make'], $makes_seen)) {
                $makes_seen[] = $car['make'];
                echo '<option value="' . htmlspecialchars($car['make']) . '">'
                   . htmlspecialchars($car['make']) . '</option>';
            }
        }
        ?>
    </select>
    <label>Condition:</label>
    <select id="filter-cond" onchange="filterLot()">
        <option value="">All</option>
        <option>Excellent</option>
        <option>Good</option>
        <option>Fair</option>
        <option>Poor</option>
    </select>
</div>

<table>
    <tr>
        <th>Car</th>
        <th>Details</th>
        <th>Floor Price</th>
        <th>Book Price</th>
        <th>Ask Price ($)</th>
        <th>Comm %</th>
        <th>My Earnings<br><span style="font-weight:normal;font-size:10px;">(% of profit)</span></th>
        <th>Action</th>
    </tr>
    <?php foreach ($lot_data as $cid => $car):
        $floor  = (float)$car['floor_price'];
        $book   = (float)$car['book_price'];
        $ask    = $book; // default ask = book price
        $pct    = 5;
        $earn   = $ask * $pct / 100;
    ?>
    <tr class="lot-row"
        data-make="<?php echo htmlspecialchars($car['make']); ?>"
        data-cond="<?php echo htmlspecialchars($car['car_condition']); ?>">
        <td>
            <strong><?php echo $car['year'] . ' ' . $car['make'] . ' ' . $car['model']; ?></strong><br>
            <span class="tag"><?php echo $car['style']; ?></span>
            <span class="tag"><?php echo $car['color']; ?></span>
        </td>
        <td>
            <span class="tag"><?php echo $car['car_condition']; ?></span><br>
            <span class="sub"><?php echo number_format($car['mileage']); ?> km</span><br>
            <span class="sub">On lot: <?php echo $car['purchase_date']; ?></span>
        </td>
        <td style="color:#c0392b;font-weight:bold;">
            $<?php echo number_format($floor, 0); ?><br>
            <span class="sub">min to break even</span>
        </td>
        <td style="color:#2980b9;">$<?php echo number_format($book, 0); ?></td>
        <td>
            <input  type="number" id="ask_<?php echo $cid; ?>"
                    class="calc-input"
                    value="<?php echo number_format($ask, 0, '.', ''); ?>"
                    step="100" min="0"
                    oninput="recalc(<?php echo $cid; ?>)"
                    style="background:#efffef;border-color:#27ae60;" />
        </td>
        <td>
            <input  type="number" id="pct_<?php echo $cid; ?>"
                    class="comm-input"
                    value="5" step="0.5" min="0.5" max="15"
                    oninput="recalc(<?php echo $cid; ?>)" />
            <br>
            <span style="font-size:11px;color:#888;cursor:pointer"
                  onclick="resetComm(<?php echo $cid; ?>)">↺ reset</span>
        </td>
        <td>
            <span class="earn-cell" id="earn_<?php echo $cid; ?>">
                $<?php echo number_format($earn, 0); ?>
            </span><br>
            <span class="sub" id="profit_<?php echo $cid; ?>" style="color:#555;">
                profit $<?php echo number_format($ask - $floor, 0); ?>
            </span><br>
            <span class="calc-note" id="note_<?php echo $cid; ?>"
                  style="color:#888;">&#10003; Standard rate</span>
        </td>
        <td>
            <a  class="btn-sell"
                id="sell_<?php echo $cid; ?>"
                href="sale_form.php?car_id=<?php echo $cid; ?>&sp=<?php echo $sp_id; ?>&price=<?php echo number_format($ask, 2, '.', ''); ?>&comm_pct=5">
                Sell &rarr;
            </a>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($lot_data)): ?>
    <tr><td colspan="8" style="color:#999;font-style:italic;padding:14px;">No cars on the lot.</td></tr>
    <?php endif; ?>
</table>

</div><!-- /content -->
</body>
</html>

<?php mysqli_close($conn); ?>
