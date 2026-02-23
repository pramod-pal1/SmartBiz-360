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
$stmt = mysqli_prepare(
    $link,
    "UPDATE products SET name = ?, category = ?, price = ?, stock = ? WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "ssdii", $name, $category, $price, $stock, $id);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to update product.");
}

json_ok("Product updated successfully.");

