<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1, 2]);

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    json_error("Invalid sale id.");
}

$link = db_link();

$saleStmt = mysqli_prepare(
    $link,
    "SELECT id, customer_id, sale_date, grand_total FROM sales WHERE id = ? LIMIT 1"
);
mysqli_stmt_bind_param($saleStmt, "i", $id);
mysqli_stmt_execute($saleStmt);
$saleResult = mysqli_stmt_get_result($saleStmt);
$sale = mysqli_fetch_assoc($saleResult);

if (!$sale) {
    json_error("Sale not found.", 404);
}

$itemsStmt = mysqli_prepare(
    $link,
    "SELECT id, product_id, quantity, unit_price, line_total FROM sale_items WHERE sale_id = ? ORDER BY id ASC"
);
mysqli_stmt_bind_param($itemsStmt, "i", $id);
mysqli_stmt_execute($itemsStmt);
$itemsResult = mysqli_stmt_get_result($itemsStmt);
$items = [];
while ($row = mysqli_fetch_assoc($itemsResult)) {
    $items[] = $row;
}

json_ok("Sale fetched.", ["sale" => $sale, "items" => $items]);

