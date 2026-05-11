<?php
// save_sale.php — handles POST from sale_form.php
require("db_connect.php");

$car_id          = (int)$_POST['car_id'];
$customer_id     = (int)$_POST['customer_id'];
$employee_id     = (int)$_POST['employee_id'];
$sale_date       = $_POST['sale_date'];
$sale_price      = (float)$_POST['sale_price'];
$down_payment    = (float)$_POST['down_payment'];
$financed_amount = (float)$_POST['financed_amount'];
$commission      = (float)$_POST['commission'];

// Types: car_id(i) customer_id(i) employee_id(i) sale_date(s) sale_price(d) down_payment(d) financed_amount(d) commission(d)
$stmt = mysqli_prepare($conn,
    "INSERT INTO sale (car_id, customer_id, employee_id, sale_date, sale_price, down_payment, financed_amount, commission)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iiisdddd",
    $car_id, $customer_id, $employee_id, $sale_date, $sale_price, $down_payment, $financed_amount, $commission);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

mysqli_close($conn);

header("Location: report_sales.php?msg=sale_saved");
exit();
?>
