<?php
declare(strict_types=1);

class AuthService
{
    public function __construct(
        private PDO $pdo,
        private int $sessionTtlSeconds = 604800
    ) {
    }

    public function register(string $fullName, string $email, string $password): array
    {
        $checkStmt = $this->pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkStmt->execute(['email' => $email]);
        if ($checkStmt->fetch()) {
            throw new InvalidArgumentException('Email sudah terdaftar. Silakan gunakan email lain atau login.');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $insertStmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash) VALUES (:full_name, :email, :password_hash)'
        );
        $insertStmt->execute([
            'full_name' => $fullName,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        $userId = (int) $this->pdo->lastInsertId();

        return [
            'id' => $userId,
            'full_name' => $fullName,
            'email' => $email,
        ];
    }

    public function login(string $email, string $password): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, email, password_hash FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        // Bersihkan sesi yang sudah kedaluwarsa milik user ini
        $cleanupStmt = $this->pdo->prepare(
            'DELETE FROM user_sessions WHERE user_id = :user_id AND expires_at <= NOW()'
        );
        $cleanupStmt->execute(['user_id' => $user['id']]);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken, true);
        $expiresTimestamp = time() + $this->sessionTtlSeconds;
        $expiresAt = date('Y-m-d H:i:s', $expiresTimestamp);

        $sessionStmt = $this->pdo->prepare(
            'INSERT INTO user_sessions (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)'
        );
        $sessionStmt->execute([
            'user_id' => $user['id'],
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        return [
            'user' => [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
            ],
            'raw_token' => $rawToken,
            'expires_timestamp' => $expiresTimestamp,
        ];
    }

    public function validateSession(string $rawToken): ?array
    {
        $tokenHash = hash('sha256', $rawToken, true);

        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.full_name, u.email
             FROM user_sessions s
             INNER JOIN users u ON u.id = s.user_id
             WHERE s.token_hash = :token_hash
               AND s.revoked_at IS NULL
               AND s.expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => $tokenHash]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
        ];
    }

    public function logout(string $rawToken): void
    {
        $tokenHash = hash('sha256', $rawToken, true);

        $stmt = $this->pdo->prepare(
            'UPDATE user_sessions SET revoked_at = NOW() WHERE token_hash = :token_hash AND revoked_at IS NULL'
        );
        $stmt->execute(['token_hash' => $tokenHash]);
    }
}
