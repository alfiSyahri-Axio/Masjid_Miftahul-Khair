<?php
require "koneksi.php";
require "auth.php";
wajibLogin();

$metode = $_SERVER["REQUEST_METHOD"];

if ($metode === "GET") {
    $cari = trim($_GET["cari"] ?? "");

    if ($cari === "") {
        $stmt = $pdo->query("SELECT id, nama, alamat, no_hp FROM jamaah ORDER BY id DESC");
    } else {
        $kata = "%" . $cari . "%";
        $stmt = $pdo->prepare(
            "SELECT id, nama, alamat, no_hp FROM jamaah WHERE nama LIKE ? OR alamat LIKE ? OR no_hp LIKE ? ORDER BY nama ASC"
        );
        $stmt->execute([$kata, $kata, $kata]);
    }

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

if ($metode === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $nama = trim($data["nama"] ?? "");

    if ($nama === "") {
        http_response_code(400);
        echo json_encode(["error" => "Nama wajib diisi"]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO jamaah (nama, alamat, no_hp) VALUES (?, ?, ?)");
    $stmt->execute([$nama, $data["alamat"] ?? "", $data["no_hp"] ?? ""]);
    echo json_encode(["status" => "ok"]);
}

if ($metode === "PUT") {
    $id = (int) ($_GET["id"] ?? 0);
    $data = json_decode(file_get_contents("php://input"), true);
    $nama = trim($data["nama"] ?? "");

    if ($id <= 0 || $nama === "") {
        http_response_code(400);
        echo json_encode(["error" => "Data tidak valid"]);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE jamaah SET nama = ?, alamat = ?, no_hp = ? WHERE id = ?");
    $stmt->execute([$nama, $data["alamat"] ?? "", $data["no_hp"] ?? "", $id]);
    echo json_encode(["status" => "ok"]);
}

if ($metode === "DELETE") {
    $id = (int) ($_GET["id"] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM jamaah WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["status" => "ok"]);
}