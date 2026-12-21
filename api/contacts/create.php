<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/validator.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/ContactService.php';

requireHttpMethod('POST');
requireSameOrigin();

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);

    $input = readJsonBody();
    $validation = validateContact($input);

    if (!$validation['valid']) {
        jsonError('Validasi kontak gagal. Periksa kembali isian Anda.', 422, $validation['errors']);
    }

    $contactService = new ContactService($pdo);
    $created = $contactService->create((int) $user['id'], $validation['data']);

    jsonSuccess($created, 'Kontak baru berhasil ditambahkan.', 201);
} catch (DuplicateContactException $e) {
    jsonError('Email atau nomor telepon sudah dipakai kontak lain.', 422, $e->getFieldErrors());
} catch (Throwable $e) {
    jsonError('Gagal menyimpan kontak baru ke database.', 500);
}
