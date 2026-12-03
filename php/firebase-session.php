<?php
require "koneksi.php";
require "auth.php";
require "firebase-auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Metode tidak diizinkan"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$token = is_array($data) ? ($data["idToken"] ?? "") : "";
$peran = is_array($data) ? ($data["role"] ?? "") : "";
$projectId = firebaseEnv("FIREBASE_PROJECT_ID");
if (!is_string($token) || $token === "" || strlen($token) > 16384 ||
    !in_array($peran, ["admin", "jamaah"], true) || $projectId === null) {
    http_response_code(400);
    echo json_encode(["error" => "Permintaan login tidak valid atau konfigurasi Firebase belum lengkap"]);
    exit;
}

try {
    $claims = verifyFirebaseIdToken($token, $projectId);
} catch (RuntimeException $e) {
    http_response_code(503);
    echo json_encode(["error" => $e->getMessage()]);
    exit;
}

if ($claims === null) {
    http_response_code(401);
    echo json_encode(["error" => "Sesi Google/Firebase tidak valid. Silakan coba login kembali."]);
    exit;
}

$uid = $claims["sub"];
$email = !empty($claims["email_verified"]) && is_string($claims["email"] ?? null)
    ? strtolower(trim($claims["email"]))
    : null;
$nomorHp = is_string($claims["phone_number"] ?? null) ? $claims["phone_number"] : null;
$namaInput = is_array($data) ? trim((string) ($data["name"] ?? "")) : "";
$nama = $namaInput !== "" ? $namaInput : trim((string) ($claims["name"] ?? ""));

if ($peran === "admin") {
    $kondisi = [];
    $nilai = [];
    if ($email !== null) {
        $kondisi[] = "LOWER(email) = ?";
        $nilai[] = $email;
    }
    if ($nomorHp !== null) {
        $variasiNomor = variasiNomorHp($nomorHp);
        $kondisi[] = "no_hp IN (" . implode(", ", array_fill(0, count($variasiNomor), "?")) . ")";
        array_push($nilai, ...$variasiNomor);
    }
    if (!$kondisi) {
        http_response_code(403);
        echo json_encode(["error" => "Akun pengurus harus memiliki email terverifikasi atau nomor HP terverifikasi"]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, nama, email, no_hp, firebase_uid FROM admin WHERE " . implode(" OR ", $kondisi));
    $stmt->execute($nilai);
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $admin = count($admins) === 1 ? $admins[0] : null;
    if ($admin === null || ($admin["firebase_uid"] !== null && !hash_equals($admin["firebase_uid"], $uid))) {
        http_response_code(403);
        echo json_encode(["error" => "Akun ini belum terdaftar sebagai pengurus. Minta pengurus utama memperbarui email/nomor HP akun Anda."]);
        exit;
    }

    if ($admin["firebase_uid"] === null) {
        $stmt = $pdo->prepare("UPDATE admin SET firebase_uid = ? WHERE id = ?");
        $stmt->execute([$uid, $admin["id"]]);
    }
    session_regenerate_id(true);
    $_SESSION["admin_id"] = $admin["id"];
    $_SESSION["admin_nama"] = $admin["nama"];
    echo json_encode(["status" => "ok", "role" => "admin", "redirect" => "dashboard.html"]);
    exit;
}

if ($email === null && $nomorHp === null) {
    http_response_code(403);
    echo json_encode(["error" => "Akun jamaah harus menggunakan email atau nomor HP yang sudah terverifikasi"]);
    exit;
}

$kondisi = ["firebase_uid = ?"];
$nilai = [$uid];
if ($email !== null) {
    $kondisi[] = "LOWER(email) = ?";
    $nilai[] = $email;
}
if ($nomorHp !== null) {
    $variasiNomor = variasiNomorHp($nomorHp);
    $kondisi[] = "no_hp IN (" . implode(", ", array_fill(0, count($variasiNomor), "?")) . ")";
    array_push($nilai, ...$variasiNomor);
}
$stmt = $pdo->prepare("SELECT id, nama, firebase_uid FROM jamaah WHERE " . implode(" OR ", $kondisi));
$stmt->execute($nilai);
$jamaah = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (count($jamaah) > 1) {
    http_response_code(409);
    echo json_encode(["error" => "Email atau nomor HP digunakan oleh beberapa data jamaah. Hubungi pengurus untuk memperbaikinya."]);
    exit;
}

if ($jamaah) {
    $akunJamaah = $jamaah[0];
    if ($akunJamaah["firebase_uid"] !== null && !hash_equals($akunJamaah["firebase_uid"], $uid)) {
        http_response_code(409);
        echo json_encode(["error" => "Data jamaah ini sudah terhubung ke akun lain. Hubungi pengurus."]);
        exit;
    }
    if ($akunJamaah["firebase_uid"] === null) {
        $stmt = $pdo->prepare("UPDATE jamaah SET firebase_uid = ? WHERE id = ?");
        $stmt->execute([$uid, $akunJamaah["id"]]);
    }
} else {
    if ($nama === "" || preg_match('/[\x00-\x1F\x7F]/', $nama) || !preg_match('/^.{1,100}$/us', $nama)) {
        http_response_code(400);
        echo json_encode(["error" => "Nama jamaah wajib diisi dan maksimal 100 karakter"]);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO jamaah (nama, no_hp, email, firebase_uid) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nama, $nomorHp, $email, $uid]);
    $akunJamaah = ["id" => $pdo->lastInsertId(), "nama" => $nama];
}

session_regenerate_id(true);
$_SESSION["jamaah_id"] = $akunJamaah["id"];
$_SESSION["jamaah_nama"] = $akunJamaah["nama"];
echo json_encode(["status" => "ok", "role" => "jamaah", "redirect" => "index.html"]);
