<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/validator.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/AuthService.php';

requireHttpMethod('POST');
requireSameOrigin();

$input = readJsonBody();
$validation = validateLogin($input);

if (!$validation['valid']) {
    jsonError('Validasi login gagal.', 422, $validation['errors']);
}

try {
    $pdo = getDatabaseConnection();
    $config = getAppConfig();
    $authService = new AuthService($pdo, (int) $config['session_ttl_seconds']);

    $result = $authService->login(
        $validation['data']['email'],
        $validation['data']['password']
    );

    if ($result === null) {
        jsonError('Email atau password salah.', 401);
    }

    setSessionCookie($result['raw_token'], $result['expires_timestamp']);

    jsonSuccess($result['user'], 'Login berhasil.', 200);
} catch (Throwable $e) {
    jsonError('Terjadi kesalahan pada server saat login.', 500);
}
