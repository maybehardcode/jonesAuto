<?php
// save_customer.php — handles POST from customer_form.php
require("db_connect.php");

$first_name  = $_POST['first_name'];
$last_name   = $_POST['last_name'];
$address     = $_POST['address'];
$city        = $_POST['city'];
$province    = $_POST['province'];
$postal_code = $_POST['postal_code'];
$phone       = $_POST['phone'];
$dob         = $_POST['dob'];
$gender      = $_POST['gender'];
$tax_id      = $_POST['tax_id'];

// Step 1: Insert customer
$stmt = mysqli_prepare($conn,
    "INSERT INTO customer (first_name, last_name, address, city, province, postal_code, phone, dob, gender, tax_id)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "ssssssssss",
    $first_name, $last_name, $address, $city, $province, $postal_code, $phone, $dob, $gender, $tax_id);
mysqli_stmt_execute($stmt);
$customer_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

// Step 2: Insert employment if employer was provided
$employer          = $_POST['employer'];
$title             = $_POST['title'];
$supervisor_phone  = $_POST['supervisor_phone'];
$emp_address       = $_POST['emp_address'];
$start_date        = $_POST['start_date'];

if (!empty($employer)) {
    $stmt = mysqli_prepare($conn,
        "INSERT INTO employment (customer_id, employer, title, supervisor_phone, emp_address, start_date)
         VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isssss",
        $customer_id, $employer, $title, $supervisor_phone, $emp_address, $start_date);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);

// Redirect to sale form so they can immediately sell this customer a car
header("Location: sale_form.php?msg=customer_saved");
exit();
?>
