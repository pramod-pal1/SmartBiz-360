<?php
require_once __DIR__ . "/../common/init.php";

require_method("POST");
require_roles_api([1, 2]);

$data = request_data();
$name = input_text($data, "name");
$email = input_text($data, "email");
$phone = input_text($data, "phone");
$address = input_text($data, "address");

if ($name === "" || $email === "" || $phone === "" || $address === "") {
    json_error("All fields are required.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error("Invalid email format.");
}

$link = db_link();
$stmt = mysqli_prepare($link, "INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $phone, $address);

if (!mysqli_stmt_execute($stmt)) {
    json_error("Unable to create customer. Email may already exist.");
}

json_ok("Customer created successfully.", ["id" => mysqli_insert_id($link)], 201);

