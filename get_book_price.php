<?php
// get_book_price.php — AJAX endpoint
// Called by purchase_form.php as the buyer types make/model/year.
// Returns JSON: { found: true, book_price: 18500.00 }
//           or: { found: false }
require("db_connect.php");

header('Content-Type: application/json');

$make  = isset($_GET['make'])  ? trim($_GET['make'])  : '';
$model = isset($_GET['model']) ? trim($_GET['model']) : '';
$year  = isset($_GET['year'])  ? (int)$_GET['year']   : 0;

if ($make === '' || $model === '' || $year < 1990) {
    echo json_encode(['found' => false]);
    exit();
}

$stmt = mysqli_prepare($conn,
    "SELECT book_price FROM book_price WHERE make = ? AND model = ? AND year = ?");
mysqli_stmt_bind_param($stmt, "ssi", $make, $model, $year);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row    = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
mysqli_close($conn);

if ($row) {
    echo json_encode(['found' => true, 'book_price' => (float)$row['book_price']]);
} else {
    echo json_encode(['found' => false]);
}
?>
