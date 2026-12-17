<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/ContactService.php';

requireHttpMethod('GET');

$contactId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($contactId === false || $contactId < 1) {
    jsonError('Parameter ID kontak tidak valid.', 400);
}

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);
    $contactService = new ContactService($pdo);

    $contact = $contactService->getById((int) $user['id'], $contactId);
    if ($contact === null) {
        jsonError('Kontak tidak ditemukan atau Anda tidak memiliki akses.', 404);
    }

    jsonSuccess($contact, 'Detail kontak berhasil dimuat.', 200);
} catch (Throwable $e) {
    jsonError('Gagal mengambil detail kontak.', 500);
}
