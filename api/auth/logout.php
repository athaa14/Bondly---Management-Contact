<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/AuthService.php';

requireHttpMethod('POST');
requireSameOrigin();

try {
    $rawToken = getRawSessionTokenFromCookie();
    if ($rawToken !== null) {
        $pdo = getDatabaseConnection();
        $config = getAppConfig();
        $authService = new AuthService($pdo, (int) $config['session_ttl_seconds']);
        $authService->logout($rawToken);
    }

    clearSessionCookie();
    jsonSuccess(null, 'Logout berhasil. Sesi Anda telah diakhiri.', 200);
} catch (Throwable $e) {
    clearSessionCookie();
    jsonError('Terjadi kesalahan saat mengakhiri sesi.', 500);
}
