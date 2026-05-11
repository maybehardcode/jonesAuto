<?php
// repair_update.php — Update actual repair costs once work is completed.
// Shows all repairs still pending (actual_cost = 0), grouped by car.
require("db_connect.php");
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Repair Costs – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h3 { color: #444; margin-top: 25px; border-bottom: 1px solid #ddd; padding-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1a1a2e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        input[type=number] { width: 110px; padding: 5px; }
        input[type=submit] { padding: 5px 16px; background: #1a1a2e;
                             color: white; border: none; cursor: pointer; }
        input[type=submit]:hover { background: #333; }
        .flash { background: #d4edda; border: 1px solid #c3e6cb; color: #155724;
                 padding: 10px 16px; margin: 15px 0; border-radius: 4px; }
        .none  { color: #888; font-style: italic; margin-top: 20px; }
        .back  { margin-top: 20px; display: block; }
    </style>
</head>
<body>

<h1>Update Actual Repair Costs</h1>

<?php if ($msg === 'repair_updated'): ?>
<div class="flash">Repair cost updated successfully.</div>
<?php endif; ?>

<?php
// All repairs with actual_cost = 0, with car info
$sql = "SELECT r.repair_id, r.problem_num, r.description, r.estimated_cost,
               c.car_id, c.year, c.make, c.model
        FROM repair r
        JOIN car c ON r.car_id = c.car_id
        WHERE r.actual_cost = 0
        ORDER BY c.make, c.model, r.problem_num";

$result = mysqli_query($conn, $sql);

// Group by car
$by_car = [];
while ($row = mysqli_fetch_assoc($result)) {
    $key = $row['car_id'];
    if (!isset($by_car[$key])) {
        $by_car[$key] = [
            'label'   => $row['year'] . ' ' . $row['make'] . ' ' . $row['model'],
            'repairs' => []
        ];
    }
    $by_car[$key]['repairs'][] = $row;
}
?>

<?php if (empty($by_car)): ?>
    <p class="none">All repair costs have been recorded — nothing pending.</p>
<?php else: ?>
    <p>Enter the actual cost for each completed repair and click Update.</p>

    <?php foreach ($by_car as $car_id => $car): ?>
    <h3><?php echo htmlspecialchars($car['label']); ?></h3>
    <table>
        <tr>
            <th>#</th>
            <th>Description</th>
            <th>Estimated</th>
            <th>Actual Cost</th>
            <th></th>
        </tr>
        <?php foreach ($car['repairs'] as $rep): ?>
        <tr>
            <form action="save_repair_update.php" method="post">
            <input type="hidden" name="repair_id" value="<?php echo $rep['repair_id']; ?>" />
            <td><?php echo $rep['problem_num']; ?></td>
            <td><?php echo htmlspecialchars($rep['description']); ?></td>
            <td>$<?php echo number_format($rep['estimated_cost'], 2); ?></td>
            <td><input type="number" name="actual_cost" step="0.01" min="0"
                       value="<?php echo $rep['estimated_cost']; ?>" required /></td>
            <td><input type="submit" value="Update" /></td>
            </form>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endforeach; ?>
<?php endif; ?>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>

<?php mysqli_close($conn); ?>
