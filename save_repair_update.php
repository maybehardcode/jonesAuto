<?php
// save_repair_update.php — handles POST from repair_update.php
require("db_connect.php");

$repair_id   = (int)$_POST['repair_id'];
$actual_cost = (float)$_POST['actual_cost'];

$stmt = mysqli_prepare($conn,
    "UPDATE repair SET actual_cost = ? WHERE repair_id = ?");
mysqli_stmt_bind_param($stmt, "di", $actual_cost, $repair_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

mysqli_close($conn);

header("Location: repair_update.php?msg=repair_updated");
exit();
?>
