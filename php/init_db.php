<?php
// Membuat tabel dari database.sql bila belum ada (aman dijalankan berulang).
ob_start();
require __DIR__ . "/koneksi.php";
ob_end_clean();
$sql = file_get_contents(__DIR__ . "/../database.sql");
$sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;/mi', '', $sql);
foreach (array_filter(array_map('trim', explode(";", $sql))) as $stmt) {
    $pdo->exec($stmt);
}
echo "Skema database siap\n";
