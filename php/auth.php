<?php
session_set_cookie_params([
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

function wajibLogin() {
    if (empty($_SESSION["admin_id"])) {
        http_response_code(401);
        echo json_encode(["error" => "Silakan login terlebih dahulu"]);
        exit;
    }
}