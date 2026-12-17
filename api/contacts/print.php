<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/ContactService.php';
require_once __DIR__ . '/../../src/services/PdfService.php';

requireHttpMethod('GET');

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);

    $keyword = trim((string) ($_GET['keyword'] ?? ''));

    $contactService = new ContactService($pdo);
    $contacts = $contactService->getAllForPrint((int) $user['id'], $keyword);

    $pdfService = new PdfService();
    $pdfService->outputContactsPdf($user, $contacts, $keyword);
} catch (Throwable $e) {
    jsonError('Gagal membuat PDF daftar kontak.', 500);
}
