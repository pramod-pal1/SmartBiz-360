<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$id = input_int($data, "id");

if ($id <= 0) {
    json_error("Invalid product id.");
}

$link = db_link();
$stmt = mysqli_prepare($link, "DELETE FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to delete product. Linked sales may exist.");
}

json_ok("Product deleted successfully.");

