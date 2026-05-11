<?php
require("db_connect.php");

$buyers = mysqli_query($conn,
    "SELECT employee_id, first_name, last_name FROM employee
     WHERE role = 'buyer' ORDER BY last_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Purchase – JonesAuto Buyer</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 720px; margin: 40px auto; }
        h1 { background: #2c3e50; color: white; padding: 15px 20px; }
        h3 { border-bottom: 2px solid #2c3e50; padding-bottom: 5px; margin-top: 25px; }
        label { display: block; margin-top: 14px; font-weight: bold; }
        input[type=text], input[type=number], input[type=date],
        select { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 3px; }
        .row { display: flex; gap: 20px; }
        .row > div { flex: 1; }
        input[type=submit] { margin-top: 25px; padding: 10px 30px; background: #2c3e50;
                             color: white; border: none; cursor: pointer; font-size: 16px;
                             border-radius: 3px; }
        input[type=submit]:hover { background: #1a252f; }
        .back { margin-top: 15px; display: block; }
        .note { font-weight: normal; font-size: 12px; color: #888; }

        #book-status { margin-top: 8px; font-size: 13px; min-height: 20px; }
        #book-status.found { color: #27ae60; }
        #book-status.not-found { color: #e67e22; }
        #book-status.new-model { color: #8e44ad; }
        input.autofilled { background: #efffef; border-color: #27ae60; }
        input.new-model  { background: #fdf3ff; border-color: #8e44ad; }

        #price-guide { margin-top: 12px; padding: 12px 14px; background: #fff8e1;
                       border: 1px solid #f9a825; border-radius: 4px; font-size: 13px; }
        #price-guide p { margin: 4px 0; }
        #price-guide .suggest { margin-top: 8px; font-size: 14px; }
        #price-guide .hist { color: #1565c0; }
        #price-guide .def  { color: #555; }
    </style>
    <script>
        var lookupTimer = null;

        function triggerLookup() {
            clearTimeout(lookupTimer);
            lookupTimer = setTimeout(doLookup, 400); // debounce 400ms
        }

        function doLookup() {
            var make  = document.getElementById('make').value.trim();
            var model = document.getElementById('model').value.trim();
            var year  = document.getElementById('year').value.trim();
            var status = document.getElementById('book-status');
            var bookField = document.getElementById('book_price');

            if (make === '' || model === '' || year.length < 4) {
                status.textContent = '';
                status.className   = '';
                return;
            }

            status.textContent = 'Looking up...';
            status.className   = '';

            fetch('get_book_price.php?make=' + encodeURIComponent(make)
                + '&model=' + encodeURIComponent(model)
                + '&year='  + encodeURIComponent(year))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.found) {
                    bookField.value     = data.book_price.toFixed(2);
                    bookField.className = 'autofilled';
                    status.textContent  = '✓ Book price found in database';
                    status.className    = 'found';
                    document.getElementById('new_model_flag').value = '0';
                } else {
                    bookField.className = 'new-model';
                    status.textContent  = '★ New model — book price will be saved to database when you submit';
                    status.className    = 'new-model';
                    document.getElementById('new_model_flag').value = '1';
                }
                updatePriceGuide();
            })
            .catch(function() {
                status.textContent = '';
            });
        }

        function updatePriceGuide() {
            var condition = document.getElementById('car_condition').value;
            var bookPrice = parseFloat(document.getElementById('book_price').value);
            var guide = document.getElementById('price-guide');

            if (!condition || isNaN(bookPrice) || bookPrice <= 0) {
                guide.style.display = 'none';
                return;
            }

            guide.innerHTML = 'Loading repair estimate...';
            guide.style.display = 'block';

            fetch('get_repair_estimate.php?condition=' + encodeURIComponent(condition))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                // Use historical avg if we have real data, otherwise fall back to defaults
                var estimate = data.hist_avg !== null ? data.hist_avg : data.default_total;
                var suggestedMax = Math.max(0, bookPrice - estimate);

                var html = '<p><strong>Pricing guide — ' + condition + ' condition</strong></p>';

                if (data.hist_avg !== null) {
                    html += '<p class="hist">Historical avg actual repairs (' + data.hist_count + ' '
                          + condition.toLowerCase() + ' cars in system): '
                          + '<strong>$' + data.hist_avg.toFixed(0) + '</strong></p>';
                }
                html += '<p class="def">Default repair estimate for ' + condition + ' cars: '
                      + '<strong>$' + data.default_total.toFixed(0) + '</strong>'
                      + ' (' + data.default_items + ' typical items)</p>';

                var src = data.hist_avg !== null ? 'historical avg' : 'default estimate';
                html += '<p class="suggest">&#9654; Suggested max price paid: '
                      + '<strong>$' + suggestedMax.toFixed(0) + '</strong>'
                      + ' <span class="note">(book $' + bookPrice.toFixed(0)
                      + ' &minus; ' + src + ' $' + estimate.toFixed(0) + ')</span></p>';

                document.getElementById('price-guide').innerHTML = html;
                document.getElementById('price-max-hint').textContent = '— suggested max: $' + suggestedMax.toFixed(0);
                document.getElementById('price-max-hint').style.display = 'inline';
            });
        }
    </script>
</head>
<body>

<h1>Purchase — Record Car Bought at Auction</h1>
<p><a href="buyer_portal.php">← Back to Buyer Dashboard</a></p>

<form action="save_purchase.php" method="post">
<input type="hidden" name="new_model_flag" id="new_model_flag" value="0" />

    <h3>Vehicle Information</h3>
    <div class="row">
        <div>
            <label>Make</label>
            <input type="text" name="make" id="make" required
                   oninput="triggerLookup()" placeholder="e.g. Toyota" />
        </div>
        <div>
            <label>Model</label>
            <input type="text" name="model" id="model" required
                   oninput="triggerLookup()" placeholder="e.g. Camry" />
        </div>
        <div>
            <label>Year</label>
            <input type="number" name="year" id="year" min="1990" max="2026" required
                   oninput="triggerLookup()" />
        </div>
    </div>

    <div class="row">
        <div>
            <label>Book Price ($) <span class="note">auto-filled if model known</span></label>
            <input type="number" name="book_price" id="book_price" step="0.01" min="0"
                   oninput="updatePriceGuide()" />
            <div id="book-status"></div>
        </div>
        <div>
            <label>Condition</label>
            <select name="car_condition" id="car_condition" onchange="updatePriceGuide()">
                <option value="">-- select --</option>
                <option>Excellent</option>
                <option>Good</option>
                <option>Fair</option>
                <option>Poor</option>
            </select>
        </div>
    </div>

    <div id="price-guide" style="display:none"></div>

    <div class="row">
        <div>
            <label>Price Paid ($)
                <span class="note" id="price-max-hint" style="display:none;color:#e67e22"></span>
            </label>
            <input type="number" name="price_paid" step="0.01" min="0" required />
        </div>
    </div>

    <div class="row">
        <div>
            <label>Color</label>
            <input type="text" name="color" />
        </div>
        <div>
            <label>Mileage (km)</label>
            <input type="number" name="mileage" min="0" />
        </div>
    </div>

    <div class="row">
        <div>
            <label>Style</label>
            <select name="style">
                <option>Sedan</option>
                <option>SUV</option>
                <option>Truck</option>
                <option>Hatchback</option>
                <option>Van</option>
                <option>Coupe</option>
            </select>
        </div>
        <div>
            <label>Interior Color</label>
            <input type="text" name="interior_color" />
        </div>
    </div>

    <h3>Purchase Details</h3>
    <div class="row">
        <div>
            <label>Purchase Date</label>
            <input type="date" name="purchase_date" required />
        </div>
        <div>
            <label>Buyer</label>
            <select name="employee_id">
                <?php while ($b = mysqli_fetch_assoc($buyers)): ?>
                <option value="<?php echo $b['employee_id']; ?>">
                    <?php echo $b['first_name'] . ' ' . $b['last_name']; ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>

    <div class="row">
        <div>
            <label>Auction Location</label>
            <input type="text" name="location" />
        </div>
        <div>
            <label>Seller / Dealer</label>
            <input type="text" name="seller" />
        </div>
        <div>
            <label>Purchased at Auction?</label>
            <select name="is_auction">
                <option value="1">Yes</option>
                <option value="0">No</option>
            </select>
        </div>
    </div>

    <input type="submit" value="Save Purchase" />
</form>

<a class="back" href="buyer_portal.php">← Back to Buyer Dashboard</a>

</body>
</html>

<?php mysqli_close($conn); ?>
