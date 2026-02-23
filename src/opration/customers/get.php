<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1, 2]);

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    json_error("Invalid customer id.");
}

$link = db_link();
$stmt = mysqli_prepare($link, "SELECT id, name, email, phone, address FROM customers WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    json_error("Customer not found.", 404);
}

json_ok("Customer fetched.", ["customer" => $row]);

