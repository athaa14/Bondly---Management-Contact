<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/ContactService.php';

requireHttpMethod(['DELETE', 'POST']);
requireSameOrigin();

$contactId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);

    if ($contactId === false || $contactId < 1) {
        $input = readJsonBody();
        $contactId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    }

    if ($contactId === false || $contactId < 1) {
        jsonError('Parameter ID kontak tidak valid.', 400);
    }

    $contactService = new ContactService($pdo);
    $deleted = $contactService->delete((int) $user['id'], $contactId);

    if (!$deleted) {
        jsonError('Kontak tidak ditemukan atau Anda tidak memiliki akses.', 404);
    }

    jsonSuccess(null, 'Kontak berhasil dihapus secara permanen.', 200);
} catch (Throwable $e) {
    jsonError('Gagal menghapus kontak.', 500);
}
