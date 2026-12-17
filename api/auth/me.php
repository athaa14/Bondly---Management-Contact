<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/auth.php';

requireHttpMethod('GET');

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);
    jsonSuccess($user, 'Sesi aktif.', 200);
} catch (Throwable $e) {
    jsonError('Gagal memeriksa sesi pengguna.', 500);
}
