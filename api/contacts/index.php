<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/helpers/json.php';
require_once __DIR__ . '/../../src/helpers/validator.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/services/ContactService.php';

requireHttpMethod('GET');

try {
    $pdo = getDatabaseConnection();
    $user = requireAuthApi($pdo);
    $config = getAppConfig();

    $keyword = trim((string) ($_GET['keyword'] ?? ''));
    $pagination = validatePagination(
        $_GET['page'] ?? 1,
        $_GET['page_size'] ?? $config['pagination']['default_page_size'],
        (int) $config['pagination']['default_page_size'],
        (int) $config['pagination']['max_page_size']
    );

    $contactService = new ContactService($pdo);
    $result = $contactService->search(
        (int) $user['id'],
        $keyword,
        $pagination['page'],
        $pagination['page_size']
    );

    jsonSuccess(
        $result['items'],
        'Daftar kontak berhasil dimuat.',
        200,
        ['meta' => $result['meta']]
    );
} catch (Throwable $e) {
    jsonError('Gagal mengambil daftar kontak dari database.', 500);
}
