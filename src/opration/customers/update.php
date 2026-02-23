<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$id = input_int($data, "id");
$name = input_text($data, "name");
$email = input_text($data, "email");
$phone = input_text($data, "phone");
$address = input_text($data, "address");

if ($id <= 0) {
    json_error("Invalid customer id.");
}
if ($name === "" || $email === "" || $phone === "" || $address === "") {
    json_error("All fields are required.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error("Invalid email format.");
}

$link = db_link();
$stmt = mysqli_prepare(
    $link,
    "UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $phone, $address, $id);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to update customer. Email may already exist.");
}

if (mysqli_stmt_affected_rows($stmt) < 0) {
    json_error("Failed to update customer.");
}

json_ok("Customer updated successfully.");

