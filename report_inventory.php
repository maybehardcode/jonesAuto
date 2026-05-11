<?php
// report_inventory.php
// Shows all cars currently on the lot (purchased but not yet sold).
require("db_connect.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Inventory – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:hover td { background: #f5f5f5; }
        .back { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Current Inventory</h1>
<?php include("flash.php"); ?>
<p>Cars on the lot — purchased but not yet sold.</p>

<?php
// Cars that have a purchase record but NO sale record
$sql = "SELECT c.car_id, c.make, c.model, c.year, c.color, c.mileage,
               c.car_condition, c.book_price,
               p.purchase_date, p.price_paid
        FROM car c
        JOIN purchase p ON c.car_id = p.car_id
        LEFT JOIN sale s ON c.car_id = s.car_id
        WHERE s.car_id IS NULL
        ORDER BY p.purchase_date DESC";

$result = mysqli_query($conn, $sql);
$count  = mysqli_num_rows($result);
?>

<p><strong>Cars on lot: <?php echo $count; ?></strong></p>

<?php if ($count > 0): ?>
<table>
    <tr>
        <th>ID</th>
        <th>Year</th>
        <th>Make</th>
        <th>Model</th>
        <th>Color</th>
        <th>Mileage</th>
        <th>Condition</th>
        <th>Book Price</th>
        <th>Paid at Auction</th>
        <th>Purchase Date</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr>
        <td><?php echo $row['car_id']; ?></td>
        <td><?php echo $row['year']; ?></td>
        <td><?php echo $row['make']; ?></td>
        <td><?php echo $row['model']; ?></td>
        <td><?php echo $row['color']; ?></td>
        <td><?php echo number_format($row['mileage']); ?> km</td>
        <td><?php echo $row['car_condition']; ?></td>
        <td>$<?php echo number_format($row['book_price'], 2); ?></td>
        <td>$<?php echo number_format($row['price_paid'], 2); ?></td>
        <td><?php echo $row['purchase_date']; ?></td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>No cars currently on the lot.</p>
<?php endif; ?>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
