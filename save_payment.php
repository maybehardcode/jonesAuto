<?php
// save_payment.php — handles POST from payment_form.php
require("db_connect.php");

$sale_id      = (int)$_POST['sale_id'];
$date_due     = $_POST['date_due'];
$date_paid    = $_POST['date_paid'];   // may be empty if not yet paid
$amount_due   = (float)$_POST['amount_due'];
$amount_paid  = (float)$_POST['amount_paid'];
$bank_account = $_POST['bank_account'];

// Store NULL if date_paid is empty
$date_paid_val = ($date_paid === '') ? null : $date_paid;

// Types: sale_id(i) date_due(s) date_paid(s or null) amount_due(d) amount_paid(d) bank_account(s)
$stmt = mysqli_prepare($conn,
    "INSERT INTO payment (sale_id, date_due, date_paid, amount_due, amount_paid, bank_account)
     VALUES (?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "issdds",
    $sale_id, $date_due, $date_paid_val, $amount_due, $amount_paid, $bank_account);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// If payment is late (date_paid > date_due), update the customer's late payment stats
if ($date_paid_val !== null && $date_paid_val > $date_due) {
    $days_late = (strtotime($date_paid_val) - strtotime($date_due)) / 86400;

    // Get customer_id from the sale
    $res = mysqli_query($conn, "SELECT customer_id FROM sale WHERE sale_id = $sale_id");
    $row = mysqli_fetch_assoc($res);
    $customer_id = $row['customer_id'];

    // Recalculate avg_days_late
    $stmt2 = mysqli_prepare($conn,
        "UPDATE customer
         SET late_payment_count = late_payment_count + 1,
             avg_days_late = ((avg_days_late * late_payment_count) + ?) / (late_payment_count + 1)
         WHERE customer_id = ?");
    mysqli_stmt_bind_param($stmt2, "di", $days_late, $customer_id);
    mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);
}

mysqli_close($conn);

header("Location: report_payments.php?msg=payment_saved");
exit();
?>
