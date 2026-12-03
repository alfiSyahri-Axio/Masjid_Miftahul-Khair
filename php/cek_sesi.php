<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate");
require "auth.php";

echo json_encode([
    "admin_login" => !empty($_SESSION["admin_id"]),
    "admin_nama"  => $_SESSION["admin_nama"] ?? null
]);
