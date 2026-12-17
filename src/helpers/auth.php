<?php
declare(strict_types=1);

require_once __DIR__ . '/json.php';
require_once __DIR__ . '/../services/AuthService.php';

function getAppConfig(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../../config/app.php';
    }
    return $config;
}

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
}

function getSessionCookieOptions(int $expiresTimestamp): array
{
    return [
        'expires' => $expiresTimestamp,
        'path' => '/',
        'secure' => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function setSessionCookie(string $rawToken, int $expiresTimestamp): void
{
    $config = getAppConfig();
    setcookie($config['session_cookie_name'], $rawToken, getSessionCookieOptions($expiresTimestamp));
}

function clearSessionCookie(): void
{
    $config = getAppConfig();
    setcookie($config['session_cookie_name'], '', getSessionCookieOptions(time() - 3600));
}

function getRawSessionTokenFromCookie(): ?string
{
    $config = getAppConfig();
    $cookieName = $config['session_cookie_name'];
    $token = $_COOKIE[$cookieName] ?? null;

    if (!is_string($token) || trim($token) === '') {
        return null;
    }

    return $token;
}

/**
 * Validasi same-origin sederhana untuk request mutasi (proteksi CSRF tambahan).
 */
function requireSameOrigin(): void
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '') {
        return;
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $originHost = parse_url($origin, PHP_URL_HOST);
        $originPort = parse_url($origin, PHP_URL_PORT);
        $originAuthority = $originPort ? ($originHost . ':' . $originPort) : $originHost;
        if (strcasecmp((string) $originAuthority, $host) !== 0 && strcasecmp((string) $originHost, explode(':', $host)[0]) !== 0) {
            jsonError('Permintaan ditolak (origin tidak cocok).', 403);
        }
        return;
    }

    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        $refererHost = parse_url($referer, PHP_URL_HOST);
        if ($refererHost && strcasecmp($refererHost, explode(':', $host)[0]) !== 0) {
            jsonError('Permintaan ditolak (referer tidak cocok).', 403);
        }
    }
}

/**
 * Memastikan request berasal dari pengguna dengan sesi server yang masih aktif.
 */
function requireAuthApi(PDO $pdo): array
{
    $rawToken = getRawSessionTokenFromCookie();
    if ($rawToken === null) {
        jsonError('Sesi tidak ditemukan. Silakan login terlebih dahulu.', 401);
    }

    $config = getAppConfig();
    $authService = new AuthService($pdo, (int) $config['session_ttl_seconds']);
    $user = $authService->validateSession($rawToken);

    if ($user === null) {
        clearSessionCookie();
        jsonError('Sesi tidak valid atau sudah berakhir. Silakan login kembali.', 401);
    }

    return $user;
}
