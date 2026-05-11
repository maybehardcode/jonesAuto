<?php
// save_warranty.php — handles POST from warranty_form.php
require("db_connect.php");

$sale_id      = (int)$_POST['sale_id'];
$employee_id  = (int)$_POST['employee_id'];
$start_date   = $_POST['start_date'];
$total_cost   = (float)$_POST['total_cost'];
$monthly_cost = (float)$_POST['monthly_cost'];
$is_lump_sum  = (int)$_POST['is_lump_sum'];
$commission   = (float)$_POST['commission'];

$component     = $_POST['component'];
$length_months = (int)$_POST['length_months'];
$deductible    = (float)$_POST['deductible'];

// Step 1: Insert warranty header
$stmt = mysqli_prepare($conn,
    "INSERT INTO warranty (sale_id, employee_id, start_date, total_cost, monthly_cost, is_lump_sum, commission)
     VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iisddid",
    $sale_id, $employee_id, $start_date, $total_cost, $monthly_cost, $is_lump_sum, $commission);
mysqli_stmt_execute($stmt);
$warranty_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

// Step 2: Insert the first warranty item (component)
$stmt = mysqli_prepare($conn,
    "INSERT INTO warranty_item (warranty_id, component, length_months, deductible)
     VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "isid",
    $warranty_id, $component, $length_months, $deductible);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

mysqli_close($conn);

header("Location: report_warranties.php?msg=warranty_saved");
exit();
?>
