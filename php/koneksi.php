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

// Buat tabel jika belum ada dan siapkan akun admin awal dari variabel lingkungan.
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS jamaah (id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, alamat VARCHAR(255), no_hp VARCHAR(20), email VARCHAR(254) NULL, firebase_uid VARCHAR(128) NULL UNIQUE)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS keuangan (id INT AUTO_INCREMENT PRIMARY KEY, tanggal DATE NOT NULL, jenis ENUM('pemasukan','pengeluaran') NOT NULL, keterangan VARCHAR(255) NOT NULL, jumlah DECIMAL(12,2) NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS kegiatan (id INT AUTO_INCREMENT PRIMARY KEY, nama_kegiatan VARCHAR(150) NOT NULL, tanggal DATE NOT NULL, tempat VARCHAR(150))");
    // Tabel admin lama dengan skema berbeda (tanpa kolom username) disimpan sebagai admin_lama, bukan dihapus.
    $adaAdmin = $pdo->query("SHOW TABLES LIKE 'admin'")->fetchColumn();
    if ($adaAdmin && !$pdo->query("SHOW COLUMNS FROM admin LIKE 'username'")->fetchColumn()) {
        $pdo->exec("RENAME TABLE admin TO admin_lama");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, nama VARCHAR(100) NOT NULL, password_hash VARCHAR(255) NOT NULL, email VARCHAR(254) NULL, no_hp VARCHAR(20) NULL, firebase_uid VARCHAR(128) NULL UNIQUE)");

    foreach ([
        "jamaah" => [
            "email" => "ALTER TABLE jamaah ADD COLUMN email VARCHAR(254) NULL",
            "firebase_uid" => "ALTER TABLE jamaah ADD COLUMN firebase_uid VARCHAR(128) NULL UNIQUE"
        ],
        "admin" => [
            "email" => "ALTER TABLE admin ADD COLUMN email VARCHAR(254) NULL",
            "no_hp" => "ALTER TABLE admin ADD COLUMN no_hp VARCHAR(20) NULL",
            "firebase_uid" => "ALTER TABLE admin ADD COLUMN firebase_uid VARCHAR(128) NULL UNIQUE"
        ]
    ] as $tabel => $kolomTabel) {
        foreach ($kolomTabel as $kolom => $sqlTambah) {
            if (!$pdo->query("SHOW COLUMNS FROM `$tabel` LIKE " . $pdo->quote($kolom))->fetchColumn()) {
                $pdo->exec($sqlTambah);
            }
        }
    }

    $adminUser = ambilEnv("ADMIN_USERNAME");
    $adminPass = ambilEnv("ADMIN_PASSWORD");
    if ($adminUser !== null && $adminPass !== null && (int) $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO admin (username, nama, password_hash) VALUES (?, ?, ?)");
        $st->execute([$adminUser, ambilEnv("ADMIN_NAMA") ?? "Administrator", password_hash($adminPass, PASSWORD_DEFAULT)]);
    }
} catch (PDOException $e) {
    error_log("Inisialisasi tabel gagal: " . $e->getMessage());
}
