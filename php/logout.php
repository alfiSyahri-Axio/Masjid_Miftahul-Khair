<?php
require "koneksi.php";
require "auth.php";

$_SESSION = [];
session_destroy();

echo json_encode(["status" => "ok"]);