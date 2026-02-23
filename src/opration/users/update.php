<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1]);

$data = request_data();
$id = input_int($data, "id");
$name = input_text($data, "name");
$email = input_text($data, "email");
$phone = input_text($data, "phone");
$address = input_text($data, "address");
$password = (string) ($data["password"] ?? "");
$roleId = input_int($data, "role_id");

if ($id <= 0) {
    json_error("Invalid user id.");
}
if ($name === "" || $email === "" || $roleId <= 0) {
    json_error("Name, email and role are required.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error("Invalid email format.");
}

$link = db_link();

if ($password !== "") {
    if (strlen($password) < 6) {
        json_error("Password must be at least 6 characters.");
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare(
        $link,
        "UPDATE users SET name = ?, email = ?, phone = ?, address = ?, role_id = ?, password = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "ssssisi", $name, $email, $phone, $address, $roleId, $hash, $id);
} else {
    $stmt = mysqli_prepare(
        $link,
        "UPDATE users SET name = ?, email = ?, phone = ?, address = ?, role_id = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "ssssii", $name, $email, $phone, $address, $roleId, $id);
}

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to update user. Email may already exist.");
}

json_ok("User updated successfully.");

