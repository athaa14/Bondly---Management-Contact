<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/validator.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/ContactService.php';

requireHttpMethod(['PUT', 'POST']);
requireSameOrigin();

$contactId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);

    $input = readJsonBody();
    if ($contactId === false || $contactId < 1) {
        $contactId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    }

    if ($contactId === false || $contactId < 1) {
        jsonError('Parameter ID kontak tidak valid.', 400);
    }

    $validation = validateContact($input);
    if (!$validation['valid']) {
        jsonError('Validasi pembaruan kontak gagal. Periksa kembali isian Anda.', 422, $validation['errors']);
    }

    $contactService = new ContactService($pdo);
    $updated = $contactService->update((int) $user['id'], $contactId, $validation['data']);

    if ($updated === null) {
        jsonError('Kontak tidak ditemukan atau Anda tidak memiliki akses.', 404);
    }

    jsonSuccess($updated, 'Data kontak berhasil diperbarui.', 200);
} catch (DuplicateContactException $e) {
    jsonError('Email atau nomor telepon sudah dipakai kontak lain.', 422, $e->getFieldErrors());
} catch (Throwable $e) {
    jsonError('Gagal memperbarui data kontak.', 500);
}
