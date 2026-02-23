<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$saleId = input_int($data, "id");

if ($saleId <= 0) {
    json_error("Invalid sale id.");
}

$link = db_link();
mysqli_begin_transaction($link);

try {
    $itemsStmt = mysqli_prepare($link, "SELECT product_id, quantity FROM sale_items WHERE sale_id = ? FOR UPDATE");
    mysqli_stmt_bind_param($itemsStmt, "i", $saleId);
    mysqli_stmt_execute($itemsStmt);
    $itemsRes = mysqli_stmt_get_result($itemsStmt);

    $items = [];
    while ($row = mysqli_fetch_assoc($itemsRes)) {
        $items[] = $row;
    }
    if (count($items) === 0) {
        throw new Exception("Sale not found.");
    }

    $restoreStmt = mysqli_prepare($link, "UPDATE products SET stock = stock + ? WHERE id = ?");
    foreach ($items as $item) {
        $qty = (int) $item["quantity"];
        $productId = (int) $item["product_id"];
        mysqli_stmt_bind_param($restoreStmt, "ii", $qty, $productId);
        mysqli_stmt_execute($restoreStmt);
    }

    $deleteSaleStmt = mysqli_prepare($link, "DELETE FROM sales WHERE id = ?");
    mysqli_stmt_bind_param($deleteSaleStmt, "i", $saleId);
    mysqli_stmt_execute($deleteSaleStmt);

    mysqli_commit($link);
    json_ok("Sale deleted successfully.");
} catch (Exception $e) {
    mysqli_rollback($link);
    json_error($e->getMessage());
}

