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
$validation = validateRegistration($input);

if (!$validation['valid']) {
    jsonError('Validasi registrasi gagal. Periksa kembali data Anda.', 422, $validation['errors']);
}

try {
    $pdo = getDatabaseConnection();
    $config = getAppConfig();
    $authService = new AuthService($pdo, (int) $config['session_ttl_seconds']);

    $user = $authService->register(
        $validation['data']['full_name'],
        $validation['data']['email'],
        $validation['data']['password']
    );

    jsonSuccess($user, 'Registrasi berhasil! Silakan login dengan akun Anda.', 201);
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 409, ['email' => $e->getMessage()]);
} catch (Throwable $e) {
    jsonError('Terjadi kesalahan pada server saat registrasi.', 500);
}
