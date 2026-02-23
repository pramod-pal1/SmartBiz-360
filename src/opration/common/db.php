<?php
require_once __DIR__ . "/../../../connection/connect.php";

if (!function_exists("db_link")) {
    function db_link() {
        global $link;
        return $link;
    }
}

