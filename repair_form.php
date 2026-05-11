<?php
require("db_connect.php");

$cars = mysqli_query($conn,
    "SELECT c.car_id, c.year, c.make, c.model, c.car_condition,
            c.book_price, p.price_paid,
            (c.book_price - p.price_paid)          AS repair_budget,
            COALESCE(SUM(r.estimated_cost), 0)      AS est_total,
            (c.book_price - p.price_paid)
              - COALESCE(SUM(r.estimated_cost), 0)  AS budget_remaining
     FROM car c
     JOIN purchase p  ON c.car_id = p.car_id
     LEFT JOIN repair r ON c.car_id = r.car_id
     GROUP BY c.car_id, c.year, c.make, c.model, c.car_condition,
              c.book_price, p.price_paid
     ORDER BY c.make, c.model");

$car_data = [];
while ($c = mysqli_fetch_assoc($cars)) {
    $car_data[$c['car_id']] = $c;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Log Repair – JonesAuto Buyer</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 740px; margin: 40px auto; }
        h1 { background: #2c3e50; color: white; padding: 15px 20px; }
        h3 { border-bottom: 2px solid #2c3e50; padding-bottom: 5px; margin-top: 25px; }
        label { display: block; margin-top: 14px; font-weight: bold; }
        input[type=text], input[type=number], select
            { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box;
              border: 1px solid #ccc; border-radius: 3px; }
        .row { display: flex; gap: 20px; }
        .row > div { flex: 1; }
        input[type=submit] { margin-top: 25px; padding: 10px 30px; background: #2c3e50;
                             color: white; border: none; cursor: pointer; font-size: 16px;
                             border-radius: 3px; }
        input[type=submit]:hover { background: #1a252f; }
        .back { margin-top: 15px; display: block; }
        .note { font-weight: normal; font-size: 12px; color: #888; }

        /* Budget box */
        #budget-box { margin-top: 12px; padding: 12px; background: #f0f8ff;
                      border: 1px solid #aad; border-radius: 4px; }
        #budget-box.over { background: #fff0f0; border-color: #c0392b; }
        #budget-box p { margin: 4px 0; font-size: 14px; }
        .warn { color: #c0392b; font-weight: bold; }

        /* Suggestions panel */
        #suggestions-box { margin-top: 16px; }
        #suggestions-box h4 { margin: 0 0 8px 0; color: #555; }
        .suggestion-item { display: flex; align-items: center; gap: 10px;
                           padding: 7px 10px; margin: 4px 0;
                           background: #f9f9f9; border: 1px solid #ddd;
                           border-radius: 3px; cursor: pointer; }
        .suggestion-item:hover { background: #eef7ff; border-color: #aad; }
        .suggestion-item .comp { font-weight: bold; flex: 1; }
        .suggestion-item .cost { color: #2980b9; font-weight: bold; width: 70px; text-align: right; }
        .suggestion-item .desc { font-size: 12px; color: #888; flex: 2; }
        .add-btn { padding: 3px 10px; background: #2c3e50; color: white;
                   border: none; border-radius: 3px; cursor: pointer; font-size: 12px; }
        #no-suggestions { color: #888; font-style: italic; font-size: 13px; }
    </style>
    <script>
        var carData = <?php echo json_encode($car_data); ?>;

        function onCarChange() {
            var id  = document.getElementById('car_id').value;
            var box = document.getElementById('budget-box');
            if (!id || !carData[id]) { box.style.display = 'none'; return; }

            var d = carData[id];
            box.style.display = 'block';
            box.className = d.budget_remaining < 0 ? 'over' : '';
            document.getElementById('b-book').textContent    = '$' + parseFloat(d.book_price).toFixed(2);
            document.getElementById('b-paid').textContent    = '$' + parseFloat(d.price_paid).toFixed(2);
            document.getElementById('b-budget').textContent  = '$' + parseFloat(d.repair_budget).toFixed(2);
            document.getElementById('b-used').textContent    = '$' + parseFloat(d.est_total).toFixed(2);
            document.getElementById('b-remain').textContent  = '$' + parseFloat(d.budget_remaining).toFixed(2);
            document.getElementById('b-warn').style.display  = d.budget_remaining < 0 ? 'block' : 'none';

            loadSuggestions(id);
        }

        function loadSuggestions(car_id) {
            var box = document.getElementById('suggestions-box');
            var list = document.getElementById('suggestions-list');
            list.innerHTML = '<span id="no-suggestions">Loading...</span>';
            box.style.display = 'block';

            fetch('get_repair_defaults.php?car_id=' + car_id)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.length === 0) {
                    list.innerHTML = '<span id="no-suggestions">No suggestions for this condition.</span>';
                    return;
                }
                list.innerHTML = '';
                data.forEach(function(item) {
                    var div = document.createElement('div');
                    div.className = 'suggestion-item';
                    div.innerHTML =
                        '<span class="comp">' + item.component + '</span>' +
                        '<span class="desc">' + item.description + '</span>' +
                        '<span class="cost">$' + parseFloat(item.estimated_cost).toFixed(2) + '</span>' +
                        '<button type="button" class="add-btn" onclick="fillFromSuggestion(' +
                            JSON.stringify(item.component) + ',' +
                            item.estimated_cost + ')">Use</button>';
                    list.appendChild(div);
                });
            });
        }

        function fillFromSuggestion(component, cost) {
            document.getElementById('description').value   = component;
            document.getElementById('estimated_cost').value = parseFloat(cost).toFixed(2);
            document.getElementById('description').focus();
        }
    </script>
</head>
<body>

<h1>Log Repair Problem</h1>
<p><a href="buyer_portal.php">← Back to Buyer Dashboard</a></p>

<form action="save_repair.php" method="post">

    <h3>Select Car</h3>
    <label>Car</label>
    <select name="car_id" id="car_id" onchange="onCarChange()" required>
        <option value="">-- select a car --</option>
        <?php foreach ($car_data as $cid => $c): ?>
        <option value="<?php echo $cid; ?>">
            <?php echo $c['year'] . ' ' . $c['make'] . ' ' . $c['model']
                . ' — ' . $c['car_condition']
                . ' — budget left: $' . number_format($c['budget_remaining'], 0); ?>
        </option>
        <?php endforeach; ?>
    </select>

    <div id="budget-box" style="display:none">
        <p><strong>Book price:</strong> <span id="b-book"></span>
           &nbsp;|&nbsp; <strong>Paid at auction:</strong> <span id="b-paid"></span></p>
        <p><strong>Total repair budget:</strong> <span id="b-budget"></span>
           &nbsp;|&nbsp; <strong>Committed so far:</strong> <span id="b-used"></span>
           &nbsp;|&nbsp; <strong>Remaining:</strong> <span id="b-remain"></span></p>
        <p id="b-warn" class="warn" style="display:none">
            ⚠ Estimated repairs already exceed budget — review before adding more.
        </p>
    </div>

    <div id="suggestions-box" style="display:none">
        <h3>Suggested Repairs <span style="font-weight:normal;font-size:13px;color:#888">
            — based on condition. Click Use to fill the form below.</span></h3>
        <div id="suggestions-list"></div>
    </div>

    <h3>Repair Details</h3>
    <div class="row">
        <div>
            <label>Problem #</label>
            <input type="number" name="problem_num" min="1" required />
        </div>
        <div>
            <label>Estimated Cost ($)</label>
            <input type="number" name="estimated_cost" id="estimated_cost"
                   step="0.01" min="0" required />
        </div>
        <div>
            <label>Actual Cost ($) <span class="note">leave 0 if not done</span></label>
            <input type="number" name="actual_cost" step="0.01" min="0" value="0" />
        </div>
    </div>

    <label>Description</label>
    <input type="text" name="description" id="description"
           placeholder="e.g. front bumper scratch, broken side mirror" />

    <input type="submit" value="Save Repair" />
</form>

<a class="back" href="buyer_portal.php">← Back to Buyer Dashboard</a>

</body>
</html>

<?php mysqli_close($conn); ?>
