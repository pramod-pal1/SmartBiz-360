<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$id = input_int($data, "id");

if ($id <= 0) {
    json_error("Invalid customer id.");
}

$link = db_link();
$stmt = mysqli_prepare($link, "DELETE FROM customers WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to delete customer. Linked sales may exist.");
}

json_ok("Customer deleted successfully.");

