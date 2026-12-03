<?php
header("Content-Type: application/json; charset=utf-8");

$kunciKonfigurasi = [
    "apiKey" => "FIREBASE_API_KEY",
    "authDomain" => "FIREBASE_AUTH_DOMAIN",
    "projectId" => "FIREBASE_PROJECT_ID",
    "appId" => "FIREBASE_APP_ID",
    "messagingSenderId" => "FIREBASE_MESSAGING_SENDER_ID"
];
$config = [];
$lengkap = true;

foreach ($kunciKonfigurasi as $kunci => $env) {
    $nilai = $_ENV[$env] ?? $_SERVER[$env] ?? getenv($env);
    if ($nilai === false || $nilai === "") {
        $lengkap = false;
        continue;
    }
    $config[$kunci] = $nilai;
}

echo json_encode([
    "configured" => $lengkap,
    "firebase" => $lengkap ? $config : null
]);
