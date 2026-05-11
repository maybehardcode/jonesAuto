<?php
// get_customer_search.php — AJAX customer search for salesman portal.
// Searches by name or phone, returns JSON array.
require("db_connect.php");
header('Content-Type: application/json');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if (strlen($q) < 2) { echo json_encode([]); exit(); }

$like = '%' . $q . '%';

$stmt = mysqli_prepare($conn,
    "SELECT c.customer_id, c.first_name, c.last_name, c.phone,
            COUNT(s.sale_id)    AS num_purchases,
            MAX(s.sale_date)    AS last_sale
     FROM customer c
     LEFT JOIN sale s ON c.customer_id = s.customer_id
     WHERE c.first_name LIKE ?
        OR c.last_name  LIKE ?
        OR CONCAT(c.first_name,' ',c.last_name) LIKE ?
        OR c.phone LIKE ?
     GROUP BY c.customer_id, c.first_name, c.last_name, c.phone
     ORDER BY c.last_name, c.first_name
     LIMIT 10");
mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
mysqli_stmt_execute($stmt);
$rows = [];
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $rows[] = $row;
}
mysqli_stmt_close($stmt);
echo json_encode($rows);
mysqli_close($conn);
?>
