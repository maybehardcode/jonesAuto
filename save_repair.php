<?php
// save_repair.php — handles POST from repair_form.php
require("db_connect.php");

$car_id         = (int)$_POST['car_id'];
$problem_num    = (int)$_POST['problem_num'];
$description    = $_POST['description'];
$estimated_cost = (float)$_POST['estimated_cost'];
$actual_cost    = (float)$_POST['actual_cost'];

$stmt = mysqli_prepare($conn,
    "INSERT INTO repair (car_id, problem_num, description, estimated_cost, actual_cost)
     VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iisdd",
    $car_id, $problem_num, $description, $estimated_cost, $actual_cost);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

mysqli_close($conn);

header("Location: report_buyer.php?msg=repair_saved");
exit();
?>
