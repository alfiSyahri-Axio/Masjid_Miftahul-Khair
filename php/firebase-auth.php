<?php
function firebaseEnv(string $name): ?string {
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
    return $value === false || $value === "" ? null : (string) $value;
}

function decodeBase64Url(string $value): string|false {
    $decoded = base64_decode(strtr($value, "-_", "+/") . str_repeat("=", (4 - strlen($value) % 4) % 4), true);
    return $decoded;
}

function verifyFirebaseIdToken(string $token, string $projectId): ?array {
    $parts = explode(".", $token);
    if (count($parts) !== 3) {
        return null;
    }

    $header = json_decode(decodeBase64Url($parts[0]) ?: "", true);
    $claims = json_decode(decodeBase64Url($parts[1]) ?: "", true);
    $signature = decodeBase64Url($parts[2]);
    if (!is_array($header) || !is_array($claims) || $signature === false ||
        ($header["alg"] ?? "") !== "RS256" || empty($header["kid"])) {
        return null;
    }

    $now = time();
    if (($claims["aud"] ?? null) !== $projectId ||
        ($claims["iss"] ?? null) !== "https://securetoken.google.com/" . $projectId ||
        !is_string($claims["sub"] ?? null) || $claims["sub"] === "" ||
        !is_numeric($claims["exp"] ?? null) || (int) $claims["exp"] <= $now ||
        !is_numeric($claims["iat"] ?? null) || (int) $claims["iat"] > $now + 60 ||
        !is_numeric($claims["auth_time"] ?? null) || (int) $claims["auth_time"] > $now + 60 ||
        (isset($claims["nbf"]) && (!is_numeric($claims["nbf"]) || (int) $claims["nbf"] > $now + 60))) {
        return null;
    }

    $curl = curl_init("https://www.googleapis.com/service_accounts/v1/metadata/x509/securetoken@system.gserviceaccount.com");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($response === false || $status !== 200) {
        error_log("Firebase certificate request failed: " . ($curlError ?: "HTTP " . $status));
        throw new RuntimeException("Layanan autentikasi sedang tidak tersedia. Coba lagi nanti.");
    }

    $certificates = json_decode($response, true);
    $certificate = is_array($certificates) ? ($certificates[$header["kid"]] ?? null) : null;
    $publicKey = is_string($certificate) ? openssl_pkey_get_public($certificate) : false;
    if ($publicKey === false || openssl_verify(
        $parts[0] . "." . $parts[1],
        $signature,
        $publicKey,
        OPENSSL_ALGO_SHA256
    ) !== 1) {
        return null;
    }

    return $claims;
}

function variasiNomorHp(string $nomor): array {
    $digit = preg_replace("/\\D+/", "", $nomor);
    if (str_starts_with($digit, "0")) {
        $digit = "62" . substr($digit, 1);
    }

    $variasi = [$nomor];
    if (str_starts_with($digit, "62") && strlen($digit) > 2) {
        $variasi[] = "+" . $digit;
        $variasi[] = $digit;
        $variasi[] = "0" . substr($digit, 2);
    }
    return array_values(array_unique($variasi));
}
