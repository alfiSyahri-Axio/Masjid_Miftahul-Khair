<?php
header("Content-Type: application/json; charset=utf-8");

$tanggal = $_GET["tanggal"] ?? date("d-m-Y");
if (!preg_match('/^\d{2}-\d{2}-\d{4}$/', $tanggal)) {
    http_response_code(400);
    echo json_encode(["error" => "Format tanggal tidak valid"]);
    exit;
}

$lat = -6.34031;
$lon = 120.47169;
$metode = 20;
$zona = "Asia/Makassar";

$url = "https://api.aladhan.com/v1/timings/" . $tanggal
    . "?latitude=" . $lat
    . "&longitude=" . $lon
    . "&method=" . $metode
    . "&timezonestring=" . urlencode($zona);

$respon = false;
$kodeHttp = 0;

if (function_exists("curl_init")) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT => "MasjidMiftahulKhair/1.0"
    ]);
    $respon = curl_exec($ch);
    $kodeHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
} else {
    $konteks = stream_context_create([
        "http" => [
            "timeout" => 10,
            "header" => "User-Agent: MasjidMiftahulKhair/1.0\r\n"
        ]
    ]);
    $respon = @file_get_contents($url, false, $konteks);
    $kodeHttp = $respon !== false ? 200 : 502;
}

if ($respon === false || $kodeHttp < 200 || $kodeHttp >= 300) {
    http_response_code(502);
    echo json_encode(["error" => "Gagal mengambil jadwal dari server Aladhan"]);
    exit;
}

echo $respon;
