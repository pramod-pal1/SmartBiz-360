<?php

if (!function_exists("json_response")) {
    function json_response($success, $message, $data = [], $status = 200) {
        http_response_code($status);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(
            [
                "success" => $success,
                "message" => $message,
                "data" => $data
            ],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
}

if (!function_exists("json_ok")) {
    function json_ok($message, $data = [], $status = 200) {
        json_response(true, $message, $data, $status);
    }
}

if (!function_exists("json_error")) {
    function json_error($message, $status = 400, $data = []) {
        json_response(false, $message, $data, $status);
    }
}

