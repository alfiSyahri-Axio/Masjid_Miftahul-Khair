<?php
require "koneksi.php";
require "auth.php";
wajibLogin();

$metode = $_SERVER["REQUEST_METHOD"];

if ($metode === "GET") {
    $stmt = $pdo->query("SELECT * FROM keuangan ORDER BY tanggal DESC, id DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

if ($metode === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $jenis = $data["jenis"] ?? "";

    if (!in_array($jenis, ["pemasukan", "pengeluaran"])) {
        http_response_code(400);
        echo json_encode(["error" => "Jenis tidak valid"]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO keuangan (tanggal, jenis, keterangan, jumlah) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $data["tanggal"],
        $jenis,
        trim($data["keterangan"]),
        (float) $data["jumlah"]
    ]);
    echo json_encode(["status" => "ok"]);
}
if ($metode === "PUT") {
    $id = (int) ($_GET["id"] ?? 0);
    $data = json_decode(file_get_contents("php://input"), true);
    $jenis = $data["jenis"] ?? "";

    if ($id <= 0 || !in_array($jenis, ["pemasukan", "pengeluaran"])) {
        http_response_code(400);
        echo json_encode(["error" => "Data tidak valid"]);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE keuangan SET tanggal = ?, jenis = ?, keterangan = ?, jumlah = ? WHERE id = ?"
    );
    $stmt->execute([
        $data["tanggal"],
        $jenis,
        trim($data["keterangan"]),
        (float) $data["jumlah"],
        $id
    ]);
    echo json_encode(["status" => "ok"]);
}
if ($metode === "DELETE") {
    $id = (int) ($_GET["id"] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM keuangan WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["status" => "ok"]);
}