<?php
require "koneksi.php";
require "auth.php";
wajibLogin();

$metode = $_SERVER["REQUEST_METHOD"];

$jamaah = $pdo->query("SELECT COUNT(*) FROM jamaah")->fetchColumn();

$saldo = $pdo->query(
    "SELECT COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN jumlah ELSE -jumlah END), 0) FROM keuangan"
)->fetchColumn();

$kegiatan = $pdo->query("SELECT COUNT(*) FROM kegiatan WHERE tanggal >= CURDATE()")->fetchColumn();

echo json_encode([
    "jamaah"   => (int) $jamaah,
    "saldo"    => (float) $saldo,
    "kegiatan" => (int) $kegiatan
]);