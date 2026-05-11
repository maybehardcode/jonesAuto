<?php
// save_purchase.php — handles POST from purchase_form.php
require("db_connect.php");

$make           = $_POST['make'];
$model          = $_POST['model'];
$year           = (int)$_POST['year'];
$color          = $_POST['color'];
$mileage        = (int)$_POST['mileage'];
$car_condition  = $_POST['car_condition'];
$style          = $_POST['style'];
$interior_color = $_POST['interior_color'];
$book_price     = (float)$_POST['book_price'];
$new_model_flag = (int)$_POST['new_model_flag'];

$purchase_date  = $_POST['purchase_date'];
$price_paid     = (float)$_POST['price_paid'];
$employee_id    = (int)$_POST['employee_id'];
$location       = $_POST['location'];
$seller         = $_POST['seller'];
$is_auction     = (int)$_POST['is_auction'];

// --- Step 1: Insert into car ---
$stmt = mysqli_prepare($conn,
    "INSERT INTO car (make, model, year, color, mileage, car_condition, book_price, style, interior_color)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "ssisisdss",
    $make, $model, $year, $color, $mileage, $car_condition, $book_price, $style, $interior_color);
mysqli_stmt_execute($stmt);
$car_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

// --- Step 2: Insert into purchase ---
$stmt = mysqli_prepare($conn,
    "INSERT INTO purchase (car_id, employee_id, purchase_date, location, seller, is_auction, price_paid)
     VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iisssid",
    $car_id, $employee_id, $purchase_date, $location, $seller, $is_auction, $price_paid);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// --- Step 3: Auto-add to book_price table if this is a new model ---
// INSERT IGNORE skips silently if (make, model, year) already exists.
if ($new_model_flag === 1 && $book_price > 0) {
    $stmt = mysqli_prepare($conn,
        "INSERT IGNORE INTO book_price (make, model, year, book_price)
         VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssid", $make, $model, $year, $book_price);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);

header("Location: buyer_portal.php?msg=purchase_saved");
exit();
?>
