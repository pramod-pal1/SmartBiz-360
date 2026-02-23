<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1]);

$data = request_data();
$id = input_int($data, "id");

if ($id <= 0) {
    json_error("Invalid user id.");
}
if ($id === current_user_id()) {
    json_error("You cannot delete your own active account.");
}

$link = db_link();
$stmt = mysqli_prepare($link, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to delete user. Linked data may exist.");
}

json_ok("User deleted successfully.");

