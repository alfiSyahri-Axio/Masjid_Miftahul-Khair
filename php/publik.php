<?php
require "koneksi.php";

$kegiatan = $pdo->query(
    "SELECT nama_kegiatan, tanggal, tempat FROM kegiatan WHERE tanggal >= CURDATE() ORDER BY tanggal ASC LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);

$saldo = $pdo->query(
    "SELECT COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN jumlah ELSE -jumlah END), 0) FROM keuangan"
)->fetchColumn();

$bulanIni = $pdo->query(
    "SELECT
        COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN jumlah END), 0) AS pemasukan,
        COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN jumlah END), 0) AS pengeluaran
     FROM keuangan
     WHERE YEAR(tanggal) = YEAR(CURDATE()) AND MONTH(tanggal) = MONTH(CURDATE())"
)->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    "kegiatan" => $kegiatan,
    "saldo" => (float) $saldo,
    "pemasukan_bulan_ini" => (float) $bulanIni["pemasukan"],
    "pengeluaran_bulan_ini" => (float) $bulanIni["pengeluaran"]
]);