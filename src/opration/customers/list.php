<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1, 2]);

$link = db_link();
$sql = "SELECT id, name, email, phone, address, created_at FROM customers ORDER BY id DESC";
$result = mysqli_query($link, $sql);

if (!$result) {
    json_error("Failed to fetch customers.");
}

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
}

json_ok("Customers fetched.", ["customers" => $rows]);

