<?php

require_once __DIR__ . "/response.php";

if (!function_exists("require_method")) {
    function require_method($method) {
        if (strtoupper($_SERVER["REQUEST_METHOD"]) !== strtoupper($method)) {
            json_error("Invalid request method.", 405);
        }
    }
}

if (!function_exists("request_data")) {
    function request_data() {
        $contentType = $_SERVER["CONTENT_TYPE"] ?? "";
        if (stripos($contentType, "application/json") !== false) {
            $raw = file_get_contents("php://input");
            if ($raw === false || trim($raw) === "") {
                return [];
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                json_error("Invalid JSON payload.", 400);
            }
            return $decoded;
        }
        return $_POST;
    }
}

if (!function_exists("input_text")) {
    function input_text($data, $key) {
        return isset($data[$key]) ? trim((string) $data[$key]) : "";
    }
}

if (!function_exists("input_int")) {
    function input_int($data, $key) {
        return isset($data[$key]) ? (int) $data[$key] : 0;
    }
}

if (!function_exists("input_float")) {
    function input_float($data, $key) {
        return isset($data[$key]) ? (float) $data[$key] : 0.0;
    }
}

