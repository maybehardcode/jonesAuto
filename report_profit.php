<?php
// report_profit.php
// Q10: Which cars made the most profit? What is average profit margin by make?
// Advanced: multi-table JOIN + calculated column + GROUP BY with aggregates
require("db_connect.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Profit Report – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h2 { color: #444; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:hover td { background: #f5f5f5; }
        .profit { color: #27ae60; font-weight: bold; }
        .total { font-weight: bold; background: #eef; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Profit Report</h1>

<?php
// --- Query 10a: Profit per individual sold car ---
// Advanced: 3-table JOIN + calculated column (sale_price - price_paid)
$sql_per_car = "SELECT car.year, car.make, car.model, car.color,
                       p.price_paid,
                       s.sale_price,
                       (s.sale_price - p.price_paid) AS profit,
                       s.sale_date
                FROM sale s
                JOIN car      ON s.car_id = car.car_id
                JOIN purchase p ON car.car_id = p.car_id
                ORDER BY profit DESC";

$result_per_car = mysqli_query($conn, $sql_per_car);
?>

<h2>Profit Per Car Sold</h2>
<table>
    <tr>
        <th>Car</th>
        <th>Color</th>
        <th>Sale Date</th>
        <th>Paid at Auction</th>
        <th>Sale Price</th>
        <th>Profit</th>
    </tr>
    <?php
    $total_profit = 0;
    while ($row = mysqli_fetch_assoc($result_per_car)):
        $total_profit += $row['profit'];
    ?>
    <tr>
        <td><?php echo $row['year'] . ' ' . $row['make'] . ' ' . $row['model']; ?></td>
        <td><?php echo $row['color']; ?></td>
        <td><?php echo $row['sale_date']; ?></td>
        <td>$<?php echo number_format($row['price_paid'], 2); ?></td>
        <td>$<?php echo number_format($row['sale_price'], 2); ?></td>
        <td class="profit">$<?php echo number_format($row['profit'], 2); ?></td>
    </tr>
    <?php endwhile; ?>
    <tr class="total">
        <td colspan="5">Total Profit (all sold cars)</td>
        <td class="profit">$<?php echo number_format($total_profit, 2); ?></td>
    </tr>
</table>

<?php
// --- Query 10b: Average profit margin grouped by car make ---
// Advanced: GROUP BY + AVG + calculated expression across 3 tables
$sql_by_make = "SELECT car.make,
                       COUNT(s.sale_id)                        AS cars_sold,
                       AVG(s.sale_price - p.price_paid)        AS avg_profit,
                       SUM(s.sale_price - p.price_paid)        AS total_profit,
                       AVG((s.sale_price - p.price_paid)
                           / p.price_paid * 100)               AS avg_margin_pct
                FROM sale s
                JOIN car        ON s.car_id  = car.car_id
                JOIN purchase p ON car.car_id = p.car_id
                GROUP BY car.make
                ORDER BY total_profit DESC";

$result_by_make = mysqli_query($conn, $sql_by_make);
?>

<h2>Average Profit Margin by Make</h2>
<table>
    <tr>
        <th>Make</th>
        <th>Cars Sold</th>
        <th>Avg Profit / Car</th>
        <th>Total Profit</th>
        <th>Avg Margin %</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result_by_make)): ?>
    <tr>
        <td><?php echo $row['make']; ?></td>
        <td><?php echo $row['cars_sold']; ?></td>
        <td class="profit">$<?php echo number_format($row['avg_profit'], 2); ?></td>
        <td class="profit">$<?php echo number_format($row['total_profit'], 2); ?></td>
        <td><?php echo number_format($row['avg_margin_pct'], 1); ?>%</td>
    </tr>
    <?php endwhile; ?>
</table>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
