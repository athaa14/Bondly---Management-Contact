<?php
declare(strict_types=1);

class ContactService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(int $userId, string $keyword, int $page, int $pageSize): array
    {
        $keyword = trim($keyword);
        $whereSql = 'WHERE user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($keyword !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $likeTerm = '%' . $escaped . '%';
            $whereSql .= " AND (
                name LIKE :kw_name ESCAPE '!'
                OR phone LIKE :kw_phone ESCAPE '!'
                OR email LIKE :kw_email ESCAPE '!'
                OR COALESCE(address, '') LIKE :kw_address ESCAPE '!'
                OR COALESCE(notes, '') LIKE :kw_notes ESCAPE '!'
            )";
            $params['kw_name'] = $likeTerm;
            $params['kw_phone'] = $likeTerm;
            $params['kw_email'] = $likeTerm;
            $params['kw_address'] = $likeTerm;
            $params['kw_notes'] = $likeTerm;
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM contacts {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = $total > 0 ? (int) ceil($total / $pageSize) : 1;
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $pageSize;

        $listSql = "SELECT id, name, address, phone, email, notes, created_at, updated_at
                    FROM contacts
                    {$whereSql}
                    ORDER BY name ASC, id ASC
                    LIMIT :limit OFFSET :offset";

        $listStmt = $this->pdo->prepare($listSql);
        foreach ($params as $key => $value) {
            $listStmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $listStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStmt->execute();

        return [
            'items' => $listStmt->fetchAll(),
            'meta' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $totalPages,
                'keyword' => $keyword,
            ],
        ];
    }

    public function getById(int $userId, int $contactId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, address, phone, email, notes, created_at, updated_at
             FROM contacts
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $contactId,
            'user_id' => $userId,
        ]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $userId, array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO contacts (user_id, name, address, phone, email, notes)
             VALUES (:user_id, :name, :address, :phone, :email, :notes)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $data['name'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'notes' => $data['notes'],
        ]);

        $contactId = (int) $this->pdo->lastInsertId();
        $created = $this->getById($userId, $contactId);

        if ($created === null) {
            throw new RuntimeException('Gagal memuat ulang kontak yang baru dibuat.');
        }

        return $created;
    }

    public function update(int $userId, int $contactId, array $data): ?array
    {
        $existing = $this->getById($userId, $contactId);
        if ($existing === null) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE contacts
             SET name = :name,
                 address = :address,
                 phone = :phone,
                 email = :email,
                 notes = :notes
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'name' => $data['name'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'notes' => $data['notes'],
            'id' => $contactId,
            'user_id' => $userId,
        ]);

        return $this->getById($userId, $contactId);
    }

    public function delete(int $userId, int $contactId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM contacts WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $contactId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getAllForPrint(int $userId, string $keyword = ''): array
    {
        $keyword = trim($keyword);
        $whereSql = 'WHERE user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($keyword !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $likeTerm = '%' . $escaped . '%';
            $whereSql .= " AND (
                name LIKE :kw_name ESCAPE '!'
                OR phone LIKE :kw_phone ESCAPE '!'
                OR email LIKE :kw_email ESCAPE '!'
                OR COALESCE(address, '') LIKE :kw_address ESCAPE '!'
                OR COALESCE(notes, '') LIKE :kw_notes ESCAPE '!'
            )";
            $params['kw_name'] = $likeTerm;
            $params['kw_phone'] = $likeTerm;
            $params['kw_email'] = $likeTerm;
            $params['kw_address'] = $likeTerm;
            $params['kw_notes'] = $likeTerm;
        }

        $stmt = $this->pdo->prepare(
            "SELECT id, name, address, phone, email, notes, created_at
             FROM contacts
             {$whereSql}
             ORDER BY name ASC, id ASC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
