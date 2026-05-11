<?php
// report_lot.php — Salesperson's lot view.
// Business questions:
//   - What cars are available to sell right now?
//   - What is the minimum price we can sell each car for (floor price)?
//   - How does the asking price compare to book value?
//   - What are the key selling points (condition, mileage, style)?
require("db_connect.php");

// Optional filter by make
$filter_make = isset($_GET['make']) ? trim($_GET['make']) : '';

// Get distinct makes for filter dropdown
$makes_result = mysqli_query($conn,
    "SELECT DISTINCT c.make FROM car c
     JOIN purchase p ON c.car_id = p.car_id
     LEFT JOIN sale s ON c.car_id = s.car_id
     WHERE s.car_id IS NULL ORDER BY c.make");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Lot Report – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1100px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h2 { color: #444; margin-top: 30px; }
        .filter { margin: 15px 0; }
        .filter select, .filter button
            { padding: 7px 12px; font-size: 14px; }
        .filter button { background: #1a1a2e; color: white; border: none; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; vertical-align: top; }
        tr:hover td { background: #f5f5f5; }
        .sub { font-size: 12px; color: #666; }
        .floor { color: #c0392b; font-weight: bold; }
        .book  { color: #2980b9; }
        .margin { color: #27ae60; font-weight: bold; }
        .repairs { font-size: 12px; color: #888; margin-top: 3px; }
        .back { margin-top: 20px; display: block; }
        .tag { display:inline-block; background:#eef; border:1px solid #aad;
               border-radius:3px; padding:1px 6px; font-size:12px; margin:1px; }
    </style>
</head>
<body>

<h1>Lot Report — Cars Available for Sale</h1>

<form class="filter" method="get" action="report_lot.php">
    <label><strong>Filter by make: </strong></label>
    <select name="make">
        <option value="">All makes</option>
        <?php while ($m = mysqli_fetch_assoc($makes_result)): ?>
        <option value="<?php echo $m['make']; ?>"
            <?php if ($filter_make === $m['make']) echo 'selected'; ?>>
            <?php echo $m['make']; ?>
        </option>
        <?php endwhile; ?>
    </select>
    <button type="submit">Filter</button>
    <?php if ($filter_make): ?>
        <a href="report_lot.php" style="margin-left:10px">Clear</a>
    <?php endif; ?>
</form>

<?php
// --- Query: Unsold cars with full pricing info for salesperson ---
// Advanced: 3-table JOIN + LEFT JOIN repair for cost totals + calculated floor price
$where = $filter_make ? "AND c.make = '" . mysqli_real_escape_string($conn, $filter_make) . "'" : '';

$sql = "SELECT c.car_id, c.year, c.make, c.model, c.color, c.mileage,
               c.car_condition, c.book_price, c.style, c.interior_color,
               p.price_paid, p.purchase_date,
               COALESCE(SUM(r.actual_cost), 0)      AS actual_repairs,
               COALESCE(SUM(r.estimated_cost), 0)   AS estimated_repairs,
               COUNT(r.repair_id)                   AS num_repairs,
               (p.price_paid
                + COALESCE(SUM(r.actual_cost), 0))  AS floor_price,
               (c.book_price
                - p.price_paid
                - COALESCE(SUM(r.actual_cost), 0))  AS margin_vs_book
        FROM car c
        JOIN purchase p ON c.car_id = p.car_id
        LEFT JOIN sale s ON c.car_id = s.car_id
        LEFT JOIN repair r ON c.car_id = r.car_id
        WHERE s.car_id IS NULL
        $where
        GROUP BY c.car_id, c.year, c.make, c.model, c.color, c.mileage,
                 c.car_condition, c.book_price, c.style, c.interior_color,
                 p.price_paid, p.purchase_date
        ORDER BY c.make, c.model";

$result = mysqli_query($conn, $sql);
$count  = mysqli_num_rows($result);
?>

<p>
    <strong><?php echo $count; ?> car(s) on the lot<?php echo $filter_make ? " — $filter_make" : ''; ?>.</strong>
    &nbsp;<span class="floor">Red = floor price (minimum to break even).</span>
    &nbsp;<span class="book">Blue = book price.</span>
</p>

<?php if ($count > 0): ?>
<table>
    <tr>
        <th>Car</th>
        <th>Details</th>
        <th>Paid at Auction</th>
        <th>Repairs Done</th>
        <th class="floor">Floor Price</th>
        <th class="book">Book Price</th>
        <th>Margin vs Book</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr>
        <td>
            <strong><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></strong><br>
            <span class="tag"><?php echo $row['style']; ?></span>
            <span class="tag"><?php echo $row['color']; ?></span>
            <span class="tag">Int: <?php echo $row['interior_color']; ?></span>
        </td>
        <td>
            <?php echo number_format($row['mileage']); ?> km<br>
            <span class="sub"><?php echo $row['car_condition']; ?> condition</span><br>
            <span class="sub">On lot since <?php echo $row['purchase_date']; ?></span>
        </td>
        <td>$<?php echo number_format($row['price_paid'], 2); ?></td>
        <td>
            <?php if ($row['num_repairs'] > 0): ?>
                <?php echo $row['num_repairs']; ?> repair(s)<br>
                <span class="repairs">
                    Est: $<?php echo number_format($row['estimated_repairs'], 2); ?><br>
                    Actual: $<?php echo number_format($row['actual_repairs'], 2); ?>
                </span>
            <?php else: ?>
                <span class="sub">None</span>
            <?php endif; ?>
        </td>
        <td class="floor">$<?php echo number_format($row['floor_price'], 2); ?><br>
            <span class="sub">(paid + actual repairs)</span>
        </td>
        <td class="book">$<?php echo number_format($row['book_price'], 2); ?></td>
        <td class="margin">
            $<?php echo number_format($row['margin_vs_book'], 2); ?><br>
            <span class="sub">book − floor</span>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>No cars on the lot<?php echo $filter_make ? " matching '$filter_make'" : ''; ?>.</p>
<?php endif; ?>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
