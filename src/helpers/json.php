<?php
declare(strict_types=1);

/**
 * Mengirim respons JSON dengan status HTTP yang sesuai lalu menghentikan eksekusi.
 */
function jsonResponse(int $statusCode, array $payload): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonSuccess(mixed $data = null, string $message = 'Berhasil.', int $statusCode = 200, array $extra = []): never
{
    $payload = array_merge([
        'success' => true,
        'message' => $message,
        'data' => $data,
    ], $extra);

    jsonResponse($statusCode, $payload);
}

function jsonError(string $message, int $statusCode = 400, array $errors = []): never
{
    $payload = [
        'success' => false,
        'message' => $message,
    ];

    if ($errors !== []) {
        $payload['errors'] = $errors;
    }

    jsonResponse($statusCode, $payload);
}

/**
 * Membaca request body JSON dan memastikan hasilnya berupa array asosiatif.
 */
function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        jsonError('Format JSON pada request body tidak valid.', 400);
    }

    return $decoded;
}

/**
 * Memastikan metode HTTP request sesuai dengan daftar yang diizinkan.
 */
function requireHttpMethod(string|array $allowedMethods): string
{
    $allowed = array_map('strtoupper', (array) $allowedMethods);
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (!in_array($method, $allowed, true)) {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }
        jsonError('Metode HTTP tidak diizinkan untuk endpoint ini.', 405);
    }

    return $method;
}
