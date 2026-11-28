<?php

class User extends Model
{
    protected string $table = 'users';

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findPublic(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, full_name, role, is_active, last_login_at, created_at
             FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByUsernameOrRole(string $identifier): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE (username = ? OR role = ?) AND is_active = 1 ORDER BY id ASC LIMIT 1"
        );
        $stmt->execute([$identifier, $identifier]);
        return $stmt->fetch() ?: null;
    }

    public function paginate(int $limit = 10, int $page = 1, string $search = ''): array
    {
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE username LIKE ? OR full_name LIKE ?';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM users {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT id, username, full_name, role, is_active, last_login_at, created_at
             FROM users {$where}
             ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return [
            'data'         => $stmt->fetchAll(),
            'current_page' => $page,
            'total_pages'  => (int) ceil($total / max($limit, 1)),
            'total_data'   => $total,
        ];
    }
}