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

function sensorTeks(?string $teks, int $tampil, string $akhiran = "***"): string {
    $teks = trim($teks ?? "");
    if ($teks === "") {
        return "";
    }

    $karakter = preg_split("//u", $teks, -1, PREG_SPLIT_NO_EMPTY);
    if ($karakter === false) {
        return strlen($teks) > $tampil ? substr($teks, 0, $tampil) . $akhiran : $akhiran;
    }

    if (count($karakter) > $tampil) {
        return implode("", array_slice($karakter, 0, $tampil)) . $akhiran;
    }

    return $akhiran;
}

$totalJamaah = (int) $pdo->query("SELECT COUNT(*) FROM jamaah")->fetchColumn();

$daftarJamaah = $pdo->query("SELECT nama, alamat, no_hp FROM jamaah ORDER BY nama ASC")->fetchAll(PDO::FETCH_ASSOC);

$jamaahRahasia = [];
foreach ($daftarJamaah as $j) {
    $hp = trim($j["no_hp"] ?? "");
    $hpSensor = $hp === "" ? "" : sensorTeks($hp, 4, str_repeat("*", max(3, strlen($hp) - 4)));

    $jamaahRahasia[] = [
        "nama"   => $j["nama"],
        "alamat" => sensorTeks($j["alamat"] ?? "", 5, "***"),
        "no_hp"  => $hpSensor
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