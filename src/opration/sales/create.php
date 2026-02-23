<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$customerId = input_int($data, "customer_id");
$productId = input_int($data, "product_id");
$quantity = input_int($data, "quantity");
$unitPriceInput = input_float($data, "unit_price");

if ($customerId <= 0 || $productId <= 0 || $quantity <= 0) {
    json_error("Customer, product and quantity are required.");
}

$link = db_link();
mysqli_begin_transaction($link);

try {
    $productStmt = mysqli_prepare($link, "SELECT price, stock FROM products WHERE id = ? FOR UPDATE");
    mysqli_stmt_bind_param($productStmt, "i", $productId);
    mysqli_stmt_execute($productStmt);
    $productRes = mysqli_stmt_get_result($productStmt);
    $product = mysqli_fetch_assoc($productRes);

    if (!$product) {
        throw new Exception("Product not found.");
    }
    if ((int) $product["stock"] < $quantity) {
        throw new Exception("Insufficient stock for selected product.");
    }

    $unitPrice = $unitPriceInput > 0 ? $unitPriceInput : (float) $product["price"];
    $lineTotal = $unitPrice * $quantity;

    $saleStmt = mysqli_prepare(
        $link,
        "INSERT INTO sales (customer_id, grand_total, created_by) VALUES (?, ?, ?)"
    );
    $createdBy = current_user_id();
    mysqli_stmt_bind_param($saleStmt, "idi", $customerId, $lineTotal, $createdBy);
    mysqli_stmt_execute($saleStmt);
    $saleId = mysqli_insert_id($link);

    $itemStmt = mysqli_prepare(
        $link,
        "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($itemStmt, "iiidd", $saleId, $productId, $quantity, $unitPrice, $lineTotal);
    mysqli_stmt_execute($itemStmt);

    $stockStmt = mysqli_prepare($link, "UPDATE products SET stock = stock - ? WHERE id = ?");
    mysqli_stmt_bind_param($stockStmt, "ii", $quantity, $productId);
    mysqli_stmt_execute($stockStmt);

    mysqli_commit($link);
    json_ok("Sale recorded successfully.", ["id" => $saleId], 201);
} catch (Exception $e) {
    mysqli_rollback($link);
    json_error($e->getMessage());
}

