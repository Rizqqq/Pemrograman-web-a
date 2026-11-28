<?php
class ApiRequestLog extends Model
{
    protected string $table = 'api_request_logs';

    public function record(
        ?int $userId,
        ?int $tokenId,
        string $method,
        string $path,
        int $status,
        int $durationMs,
        string $ip
    ): void {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO api_request_logs
                 (user_id, token_id, method, path, status_code, duration_ms, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $userId,
                $tokenId,
                strtoupper($method),
                mb_substr($path, 0, 255),
                $status,
                max(0, $durationMs),
                $ip,
            ]);
        } catch (PDOException $e) {
            Logger::error('API request log failed', ['error' => $e->getMessage()]);
        }
    }

    public function paginate(int $limit = 20, int $page = 1, array $filters = []): array
    {
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;

        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "l.status_code = :status";
            $params['status'] = (int) $filters['status'];
        }

        if (!empty($filters['method'])) {
            $where[] = "l.method = :method";
            $params['method'] = strtoupper((string) $filters['method']);
        }

        if (!empty($filters['path'])) {
            $where[] = "l.path LIKE :path";
            $params['path'] = '%' . $filters['path'] . '%';
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM api_request_logs l {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT l.*, u.username, t.name AS token_name
             FROM api_request_logs l
             LEFT JOIN users u ON l.user_id = u.id
             LEFT JOIN api_tokens t ON l.token_id = t.id
             {$whereSql}
             ORDER BY l.id DESC
             LIMIT {$limit} OFFSET {$offset}"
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