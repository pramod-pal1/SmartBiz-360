<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$id = input_int($data, "id");
$name = input_text($data, "name");
$category = input_text($data, "category");
$price = input_float($data, "price");
$stock = input_int($data, "stock");

if ($id <= 0) {
    json_error("Invalid product id.");
}
if ($name === "" || $category === "") {
    json_error("Name and category are required.");
}
if ($price < 0 || $stock < 0) {
    json_error("Price and stock must be non-negative.");
}

$link = db_link();
mysqli_begin_transaction($link);

try {
    $stmt = mysqli_prepare(
        $link,
        "UPDATE products SET name = ?, category = ?, price = ?, stock = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "ssdii", $name, $category, $price, $stock, $id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Unable to update product.");
    }

    // Keep historical sales in sync with latest product price (requested behavior).
    $repriceStmt = mysqli_prepare(
        $link,
        "UPDATE sale_items SET unit_price = ?, line_total = quantity * ? WHERE product_id = ?"
    );
    mysqli_stmt_bind_param($repriceStmt, "ddi", $price, $price, $id);
    mysqli_stmt_execute($repriceStmt);

    // Recalculate every sale grand_total after item line totals are updated.
    $recalcStmt = mysqli_prepare(
        $link,
        "UPDATE sales s
         JOIN (
            SELECT sale_id, COALESCE(SUM(line_total), 0) AS total
            FROM sale_items
            GROUP BY sale_id
         ) x ON x.sale_id = s.id
         SET s.grand_total = x.total"
    );
    mysqli_stmt_execute($recalcStmt);

    mysqli_commit($link);
    json_ok("Product updated successfully.");
} catch (Exception $e) {
    mysqli_rollback($link);
    json_error($e->getMessage());
}
