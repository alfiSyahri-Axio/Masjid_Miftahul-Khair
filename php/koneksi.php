<?php
header("Content-Type: application/json; charset=utf-8");

function ambilEnv(string $kunci): ?string {
    $nilai = $_ENV[$kunci] ?? $_SERVER[$kunci] ?? getenv($kunci);
    if ($nilai === false || $nilai === "") {
        return null;
    }
    return (string) $nilai;
}

$host = "localhost";
$port = "3306";
$user = "root";
$pass = "";
$db   = "masjid_db";

$url = ambilEnv("MYSQL_URL") ?? ambilEnv("DATABASE_URL");
if ($url !== null) {
    $bagian = parse_url($url);
    if ($bagian !== false) {
        $host = $bagian["host"] ?? $host;
        $port = isset($bagian["port"]) ? (string) $bagian["port"] : $port;
        $user = isset($bagian["user"]) ? urldecode($bagian["user"]) : $user;
        $pass = isset($bagian["pass"]) ? urldecode($bagian["pass"]) : $pass;
        if (!empty($bagian["path"])) {
            $db = ltrim($bagian["path"], "/");
        }
    }
}

$host = ambilEnv("MYSQLHOST") ?? ambilEnv("DB_HOST") ?? $host;
$port = ambilEnv("MYSQLPORT") ?? ambilEnv("DB_PORT") ?? $port;
$user = ambilEnv("MYSQLUSER") ?? ambilEnv("DB_USER") ?? $user;
$pass = ambilEnv("MYSQLPASSWORD") ?? ambilEnv("DB_PASS") ?? ambilEnv("DB_PASSWORD") ?? $pass;
$db   = ambilEnv("MYSQLDATABASE") ?? ambilEnv("DB_NAME") ?? $db;

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Koneksi database gagal: " . $e->getMessage()]);
    exit;
}