<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$saleId = input_int($data, "id");
$customerId = input_int($data, "customer_id");
$productId = input_int($data, "product_id");
$quantity = input_int($data, "quantity");
$unitPrice = input_float($data, "unit_price");

if ($saleId <= 0 || $customerId <= 0 || $productId <= 0 || $quantity <= 0 || $unitPrice < 0) {
    json_error("Invalid sale payload.");
}

$link = db_link();
mysqli_begin_transaction($link);

try {
    $oldItemStmt = mysqli_prepare(
        $link,
        "SELECT id, product_id, quantity FROM sale_items WHERE sale_id = ? ORDER BY id ASC LIMIT 1 FOR UPDATE"
    );
    mysqli_stmt_bind_param($oldItemStmt, "i", $saleId);
    mysqli_stmt_execute($oldItemStmt);
    $oldItemRes = mysqli_stmt_get_result($oldItemStmt);
    $oldItem = mysqli_fetch_assoc($oldItemRes);

    if (!$oldItem) {
        throw new Exception("Sale item not found.");
    }

    $restoreStmt = mysqli_prepare($link, "UPDATE products SET stock = stock + ? WHERE id = ?");
    $oldQty = (int) $oldItem["quantity"];
    $oldProductId = (int) $oldItem["product_id"];
    mysqli_stmt_bind_param($restoreStmt, "ii", $oldQty, $oldProductId);
    mysqli_stmt_execute($restoreStmt);

    $newProductStmt = mysqli_prepare($link, "SELECT stock FROM products WHERE id = ? FOR UPDATE");
    mysqli_stmt_bind_param($newProductStmt, "i", $productId);
    mysqli_stmt_execute($newProductStmt);
    $newProductRes = mysqli_stmt_get_result($newProductStmt);
    $newProduct = mysqli_fetch_assoc($newProductRes);

    if (!$newProduct) {
        throw new Exception("Selected product not found.");
    }
    if ((int) $newProduct["stock"] < $quantity) {
        throw new Exception("Insufficient stock for selected product.");
    }

    $lineTotal = $quantity * $unitPrice;

    $saleStmt = mysqli_prepare(
        $link,
        "UPDATE sales SET customer_id = ?, grand_total = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($saleStmt, "idi", $customerId, $lineTotal, $saleId);
    mysqli_stmt_execute($saleStmt);

    $updateItemStmt = mysqli_prepare(
        $link,
        "UPDATE sale_items SET product_id = ?, quantity = ?, unit_price = ?, line_total = ? WHERE id = ?"
    );
    $oldItemId = (int) $oldItem["id"];
    mysqli_stmt_bind_param($updateItemStmt, "iiddi", $productId, $quantity, $unitPrice, $lineTotal, $oldItemId);
    mysqli_stmt_execute($updateItemStmt);

    $deductStmt = mysqli_prepare($link, "UPDATE products SET stock = stock - ? WHERE id = ?");
    mysqli_stmt_bind_param($deductStmt, "ii", $quantity, $productId);
    mysqli_stmt_execute($deductStmt);

    mysqli_commit($link);
    json_ok("Sale updated successfully.");
} catch (Exception $e) {
    mysqli_rollback($link);
    json_error($e->getMessage());
}

