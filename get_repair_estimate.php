<?php
// get_repair_estimate.php — AJAX endpoint for purchase form pricing guide.
// Given a condition level, returns:
//   default_total   — sum of all repair_defaults costs for that condition
//   hist_avg        — avg actual repair cost per car (historical, from real data)
//   hist_count      — how many cars form that historical average
// Advanced query: subquery aggregates per-car repair totals, outer query averages them.
require("db_connect.php");
header('Content-Type: application/json');

$condition = isset($_GET['condition']) ? $_GET['condition'] : '';
$valid = ['Excellent', 'Good', 'Fair', 'Poor'];
if (!in_array($condition, $valid)) {
    echo json_encode(['error' => 'invalid condition']);
    exit();
}

$stmt = mysqli_prepare($conn,
    "SELECT COALESCE(SUM(estimated_cost), 0) AS default_total, COUNT(*) AS item_count
     FROM repair_defaults WHERE condition_level = ?");
mysqli_stmt_bind_param($stmt, "s", $condition);
mysqli_stmt_execute($stmt);
$d = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);


$stmt = mysqli_prepare($conn,
    "SELECT AVG(car_total) AS hist_avg, COUNT(*) AS car_count
     FROM (
         SELECT c.car_id, SUM(r.actual_cost) AS car_total
         FROM car c
         JOIN repair r ON c.car_id = r.car_id
         WHERE c.car_condition = ? AND r.actual_cost > 0
         GROUP BY c.car_id
     ) AS car_repairs");
mysqli_stmt_bind_param($stmt, "s", $condition);
mysqli_stmt_execute($stmt);
$h = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

echo json_encode([
    'condition'         => $condition,
    'default_total'     => (float)$d['default_total'],
    'default_items'     => (int)$d['item_count'],
    'hist_avg'          => $h['car_count'] > 0 ? round((float)$h['hist_avg'], 2) : null,
    'hist_count'        => (int)$h['car_count']
]);

mysqli_close($conn);
?>
