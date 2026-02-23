<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1]);

$data = request_data();
$name = input_text($data, "name");
$email = input_text($data, "email");
$phone = input_text($data, "phone");
$address = input_text($data, "address");
$password = (string) ($data["password"] ?? "");
$roleId = input_int($data, "role_id");

if ($name === "" || $email === "" || $password === "" || $roleId <= 0) {
    json_error("Name, email, password and role are required.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error("Invalid email format.");
}
if (strlen($password) < 6) {
    json_error("Password must be at least 6 characters.");
}

$link = db_link();
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare(
    $link,
    "INSERT INTO users (name, email, phone, address, password, role_id) VALUES (?, ?, ?, ?, ?, ?)"
);
mysqli_stmt_bind_param($stmt, "sssssi", $name, $email, $phone, $address, $hash, $roleId);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to create user. Email may already exist.");
}

json_ok("User created successfully.", ["id" => mysqli_insert_id($link)], 201);

