<?php
require "koneksi.php";
require "auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Metode tidak diizinkan"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$username = trim($data["username"] ?? "");
$password = $data["password"] ?? "";

$stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
$stmt->execute([$username]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin || !password_verify($password, $admin["password_hash"])) {
    usleep(500000);
    http_response_code(401);
    echo json_encode(["error" => "Username atau kata sandi salah"]);
    exit;
}

session_regenerate_id(true);
$_SESSION["admin_id"] = $admin["id"];
$_SESSION["admin_nama"] = $admin["nama"];

echo json_encode(["status" => "ok"]);