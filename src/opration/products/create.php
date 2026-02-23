<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$name = input_text($data, "name");
$category = input_text($data, "category");
$price = input_float($data, "price");
$stock = input_int($data, "stock");

if ($name === "" || $category === "") {
    json_error("Name and category are required.");
}
if ($price < 0 || $stock < 0) {
    json_error("Price and stock must be non-negative.");
}

$link = db_link();
$stmt = mysqli_prepare(
    $link,
    "INSERT INTO products (name, category, price, stock) VALUES (?, ?, ?, ?)"
);
mysqli_stmt_bind_param($stmt, "ssdi", $name, $category, $price, $stock);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to create product.");
}

json_ok("Product created successfully.", ["id" => mysqli_insert_id($link)], 201);

