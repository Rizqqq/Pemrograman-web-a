<?php
class ApiToken extends Model
{
    protected string $table = 'api_tokens';

    public function findUserByToken(string $plainToken): ?array
    {
        $sql = "SELECT t.id AS token_id,
                       t.name AS token_name,
                       t.abilities,
                       t.expires_at,
                       t.last_used_at,
                       u.id,
                       u.username,
                       u.full_name,
                       u.role
                FROM api_tokens t
                INNER JOIN users u ON u.id = t.user_id
                WHERE t.token_hash = ?
                  AND t.revoked_at IS NULL
                  AND (t.expires_at IS NULL OR t.expires_at > NOW())
                  AND u.is_active = 1
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([Security::hashToken($plainToken)]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function touch(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function lastId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function issue(
        int $userId,
        string $name = 'default',
        ?array $abilities = null,
        ?int $expiresInDays = null
    ): string {
        $plain = Security::generateToken();

        $expiresAt = null;
        if ($expiresInDays !== null && $expiresInDays > 0) {
            $expiresAt = date('Y-m-d H:i:s', time() + ($expiresInDays * 86400));
        }

        $stmt = $this->db->prepare(
            "INSERT INTO api_tokens (user_id, token_hash, name, abilities, expires_at)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $userId,
            Security::hashToken($plain),
            mb_substr($name, 0, 100),
            $abilities === null ? null : json_encode(array_values($abilities)),
            $expiresAt,
        ]);

        return $plain;
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, name, abilities, last_used_at, expires_at, revoked_at, created_at
             FROM api_tokens
             WHERE user_id = ?
             ORDER BY id DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function findForUser(int $id, ?int $userId = null)
    {
        $sql = "SELECT id, user_id, name, abilities, last_used_at, expires_at, revoked_at, created_at
                FROM api_tokens
                WHERE id = ?";
        $params = [$id];

        if ($userId !== null) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function revoke(int $id, ?int $userId = null): bool
    {
        $sql = "UPDATE api_tokens SET revoked_at = NOW()
                WHERE id = ? AND revoked_at IS NULL";
        $params = [$id];

        if ($userId !== null) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params) && $stmt->rowCount() > 0;
    }
}