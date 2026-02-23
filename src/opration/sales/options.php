<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1, 2]);

$link = db_link();

$customersResult = mysqli_query($link, "SELECT id, name FROM customers ORDER BY name ASC");
$productsResult = mysqli_query($link, "SELECT id, name, price, stock FROM products ORDER BY name ASC");

if (!$customersResult || !$productsResult) {
    json_error("Failed to fetch dropdown options.");
}

$customers = [];
while ($row = mysqli_fetch_assoc($customersResult)) {
    $customers[] = $row;
}

$products = [];
while ($row = mysqli_fetch_assoc($productsResult)) {
    $products[] = $row;
}

json_ok("Options fetched.", ["customers" => $customers, "products" => $products]);

