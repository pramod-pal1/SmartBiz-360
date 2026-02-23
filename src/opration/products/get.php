<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1, 2]);

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    json_error("Invalid product id.");
}

$link = db_link();
$stmt = mysqli_prepare(
    $link,
    "SELECT id, name, category, price, stock FROM products WHERE id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    json_error("Product not found.", 404);
}

json_ok("Product fetched.", ["product" => $row]);

