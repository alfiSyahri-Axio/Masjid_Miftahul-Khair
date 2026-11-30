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

$totalJamaah = (int) $pdo->query("SELECT COUNT(*) FROM jamaah")->fetchColumn();

$daftarJamaah = $pdo->query("SELECT nama, alamat, no_hp FROM jamaah ORDER BY nama ASC")->fetchAll(PDO::FETCH_ASSOC);

$jamaahRahasia = [];
foreach ($daftarJamaah as $j) {
    $hp = $j["no_hp"];
    if (strlen($hp) > 4) {
        $hp = substr($hp, 0, 4) . str_repeat("*", strlen($hp) - 4);
    } elseif ($hp !== "") {
        $hp = str_repeat("*", strlen($hp));
    }

    $alamat = $j["alamat"];
    if (mb_strlen($alamat) > 5) {
        $alamat = mb_substr($alamat, 0, 5) . "***";
    } elseif ($alamat !== "") {
        $alamat = "***";
    }

    $jamaahRahasia[] = [
        "nama"   => $j["nama"],
        "alamat" => $alamat,
        "no_hp"  => $hp
    ];
}

echo json_encode([
    "kegiatan" => $kegiatan,
    "saldo" => (float) $saldo,
    "pemasukan_bulan_ini" => (float) $bulanIni["pemasukan"],
    "pengeluaran_bulan_ini" => (float) $bulanIni["pengeluaran"],
    "total_jamaah" => $totalJamaah,
    "jamaah" => $jamaahRahasia
]);