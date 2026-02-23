<?php

require_once __DIR__ . "/response.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!function_exists("require_login_api")) {
    function require_login_api() {
        if (!isset($_SESSION["user_id"])) {
            json_error("Unauthorized. Please login first.", 401);
        }
    }
}

if (!function_exists("require_roles_api")) {
    function require_roles_api($allowedRoles) {
        require_login_api();
        $roleId = isset($_SESSION["role_id"]) ? (int) $_SESSION["role_id"] : 0;
        if (!in_array($roleId, $allowedRoles, true)) {
            json_error("Forbidden: insufficient role permissions.", 403);
        }
    }
}

if (!function_exists("current_user_id")) {
    function current_user_id() {
        return isset($_SESSION["user_id"]) ? (int) $_SESSION["user_id"] : 0;
    }
}

