<?php
require "koneksi.php";
require "auth.php";
wajibLogin();

$metode = $_SERVER["REQUEST_METHOD"];

if ($metode === "GET") {
    $stmt = $pdo->query("SELECT * FROM kegiatan ORDER BY tanggal ASC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

if ($metode === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $nama = trim($data["nama_kegiatan"] ?? "");

    if ($nama === "") {
        http_response_code(400);
        echo json_encode(["error" => "Nama kegiatan wajib diisi"]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO kegiatan (nama_kegiatan, tanggal, tempat) VALUES (?, ?, ?)");
    $stmt->execute([$nama, $data["tanggal"], $data["tempat"] ?? ""]);
    echo json_encode(["status" => "ok"]);
}
if ($metode === "PUT") {
    $id = (int) ($_GET["id"] ?? 0);
    $data = json_decode(file_get_contents("php://input"), true);
    $nama = trim($data["nama_kegiatan"] ?? "");

    if ($id <= 0 || $nama === "") {
        http_response_code(400);
        echo json_encode(["error" => "Data tidak valid"]);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE kegiatan SET nama_kegiatan = ?, tanggal = ?, tempat = ? WHERE id = ?");
    $stmt->execute([$nama, $data["tanggal"], $data["tempat"] ?? "", $id]);
    echo json_encode(["status" => "ok"]);
}
if ($metode === "DELETE") {
    $id = (int) ($_GET["id"] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM kegiatan WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["status" => "ok"]);
}