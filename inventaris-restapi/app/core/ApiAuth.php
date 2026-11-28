<?php
class ApiAuth
{
    public static function authenticate(): array
    {
        $token = self::bearerToken();

        if ($token === null) {
            self::fail(401, 'Token API tidak ditemukan. Kirim header: Authorization: Bearer <token>.');
        }

        $tokenModel = new ApiToken();
        $row = $tokenModel->findUserByToken($token);

        if (!$row) {
            self::fail(401, 'Token API tidak valid, kedaluwarsa, atau sudah dicabut.');
        }

        $tokenModel->touch((int) $row['token_id']);

        $abilities = null;
        if ($row['abilities'] !== null && $row['abilities'] !== '') {
            $decoded = json_decode((string) $row['abilities'], true);
            $abilities = is_array($decoded)
                ? array_values(array_filter($decoded, 'is_string'))
                : [];
        }

        $context = [
            'token_id'     => (int) $row['token_id'],
            'token_name'   => (string) ($row['token_name'] ?? 'default'),
            'abilities'    => $abilities,
            'expires_at'   => $row['expires_at'] ?? null,
            'last_used_at' => $row['last_used_at'] ?? null,
            'user'         => [
                'id'        => (int) $row['id'],
                'username'  => (string) $row['username'],
                'full_name' => $row['full_name'] ?? null,
                'role'      => (string) $row['role'],
            ],
        ];

        $GLOBALS['api_context'] = $context;

        return $context;
    }

    public static function can(string $permission): bool
    {
        $context = $GLOBALS['api_context'] ?? null;
        if (!is_array($context) || empty($context['user']['role'])) {
            return false;
        }

        if (!Middleware::roleCan((string) $context['user']['role'], $permission)) {
            return false;
        }

        $abilities = $context['abilities'] ?? null;

        if ($abilities === null) {
            return true;
        }

        foreach ($abilities as $ability) {
            if ($ability === '*' || $ability === $permission) {
                return true;
            }
            if (str_ends_with($ability, '.*')
                && str_starts_with($permission, substr($ability, 0, -1))) {
                return true;
            }
        }

        return false;
    }

    public static function requirePermission(string $permission): void
    {
        if (!self::can($permission)) {
            self::fail(403, 'Token ini tidak memiliki izin "' . $permission . '".');
        }
    }

    public static function bearerToken(): ?string
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');

        if ($header === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strtolower((string) $name) === 'authorization') {
                    $header = (string) $value;
                    break;
                }
            }
        }

        if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    public static function fail(int $status, string $message): void
    {
        ApiResponse::error(
            $status,
            $message,
            [],
            $status === 401 ? ['WWW-Authenticate' => 'Bearer realm="inventory-api"'] : []
        );
    }
}