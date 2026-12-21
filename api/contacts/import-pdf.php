<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/validator.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/ContactService.php';
require_once __DIR__ . '/../../src/services/PdfService.php';

requireHttpMethod('POST');
requireSameOrigin();

$pdo = null;

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);

    $upload = $_FILES['pdf'] ?? null;
    if (!is_array($upload)) {
        jsonError('Pilih file PDF ekspor Bondly untuk diimpor.', 422);
    }

    $uploadError = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
        $message = $uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
            ? 'Ukuran file PDF melebihi batas unggahan server.'
            : 'File PDF gagal diunggah. Silakan coba lagi.';
        jsonError($message, 422);
    }

    $temporaryPath = $upload['tmp_name'] ?? '';
    $fileSize = (int) ($upload['size'] ?? 0);
    if (
        !is_string($temporaryPath)
        || !is_uploaded_file($temporaryPath)
        || $fileSize < 1
        || $fileSize > 20 * 1024 * 1024
    ) {
        jsonError('File PDF tidak valid atau melebihi batas 20 MB.', 422);
    }

    $pdfContents = file_get_contents($temporaryPath);
    if ($pdfContents === false) {
        jsonError('File PDF tidak dapat dibaca.', 422);
    }

    $pdfService = new PdfService();
    try {
        $importedContacts = $pdfService->extractContactsFromExportPdf($pdfContents);
    } catch (InvalidArgumentException $e) {
        jsonError($e->getMessage(), 422);
    }

    $validatedContacts = [];
    foreach ($importedContacts as $index => $contact) {
        foreach (['name', 'phone', 'email'] as $requiredField) {
            if (!isset($contact[$requiredField]) || !is_string($contact[$requiredField])) {
                jsonError('Data kontak nomor ' . ($index + 1) . ' tidak memiliki kolom wajib yang valid.', 422);
            }
        }

        foreach (['address', 'notes'] as $optionalField) {
            if (
                array_key_exists($optionalField, $contact)
                && $contact[$optionalField] !== null
                && !is_string($contact[$optionalField])
            ) {
                jsonError('Data kontak nomor ' . ($index + 1) . ' memiliki kolom opsional yang tidak valid.', 422);
            }
        }

        $validation = validateContact($contact);
        if (!$validation['valid']) {
            jsonError(
                'Data kontak nomor ' . ($index + 1) . ' tidak valid: ' . implode(' ', $validation['errors']),
                422
            );
        }
        $validatedContacts[] = $validation['data'];
    }

    $contactService = new ContactService($pdo);
    $importedCount = 0;
    $skippedCount = 0;
    $pdo->beginTransaction();

    foreach ($validatedContacts as $contact) {
        try {
            $contactService->create((int) $user['id'], $contact);
            $importedCount++;
        } catch (DuplicateContactException) {
            $skippedCount++;
        }
    }

    $pdo->commit();
    $message = sprintf(
        'Import selesai: %d kontak ditambahkan, %d duplikat dilewati.',
        $importedCount,
        $skippedCount
    );
    jsonSuccess([
        'imported' => $importedCount,
        'skipped' => $skippedCount,
    ], $message, 200);
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonError('Gagal mengimpor data kontak dari PDF.', 500);
}
