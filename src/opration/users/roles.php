<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1]);

$link = db_link();
$result = mysqli_query($link, "SELECT id, role_name FROM roles ORDER BY id ASC");

if (!$result) {
    json_error("Failed to fetch roles.");
}

$roles = [];
while ($row = mysqli_fetch_assoc($result)) {
    $roles[] = $row;
}

json_ok("Roles fetched.", ["roles" => $roles]);

