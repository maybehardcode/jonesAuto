<?php
// get_repair_defaults.php — AJAX endpoint
// Called by repair_form.php when a car is selected.
// Returns JSON array of default repairs for that car's condition.
require("db_connect.php");

header('Content-Type: application/json');

$car_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : 0;

if ($car_id < 1) {
    echo json_encode([]);
    exit();
}

// Get the car's condition
$stmt = mysqli_prepare($conn,
    "SELECT car_condition FROM car WHERE car_id = ?");
mysqli_stmt_bind_param($stmt, "i", $car_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$car = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$car) {
    echo json_encode([]);
    exit();
}

// Get defaults for that condition
$stmt = mysqli_prepare($conn,
    "SELECT repair_default_id, component, estimated_cost, description
     FROM repair_defaults WHERE condition_level = ? ORDER BY estimated_cost DESC");
mysqli_stmt_bind_param($stmt, "s", $car['car_condition']);
mysqli_stmt_execute($stmt);
$res      = mysqli_stmt_get_result($stmt);
$defaults = [];
while ($row = mysqli_fetch_assoc($res)) {
    $defaults[] = $row;
}
mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode($defaults);
?>
