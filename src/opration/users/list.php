<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1]);

$link = db_link();
$sql = "SELECT u.id, u.name, u.email, u.phone, u.address, u.role_id, r.role_name, u.created_at
        FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        ORDER BY u.id DESC";
$result = mysqli_query($link, $sql);

if (!$result) {
    json_error("Failed to fetch users.");
}

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
}

json_ok("Users fetched.", ["users" => $rows]);

