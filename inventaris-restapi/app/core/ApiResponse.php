<?php
final class ApiResponse
{
    public static function json($data, int $status = 200, array $headers = []): void
    {
        $body = self::encode($data);

        if (isset($headers['ETag']) && self::etagMatches((string) $headers['ETag'])) {
            http_response_code(304);
            header('ETag: ' . $headers['ETag']);
            header('Cache-Control: private, max-age=0, must-revalidate');
            exit;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        header('Content-Length: ' . strlen($body));

        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            echo $body;
        }

        exit;
    }

    public static function payload(
        $data = null,
        int $status = 200,
        array $meta = [],
        array $links = [],
        ?string $message = null
    ): array {
        $payload = ['success' => $status < 400];

        if ($message !== null) {
            $payload['message'] = $message;
        }
        if ($data !== null) {
            $payload['data'] = $data;
        }
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }
        if ($links !== []) {
            $payload['links'] = $links;
        }
        if (defined('API_REQUEST_ID')) {
            $payload['request_id'] = API_REQUEST_ID;
        }

        return $payload;
    }

    public static function success(
        $data = null,
        int $status = 200,
        array $meta = [],
        array $links = [],
        array $headers = [],
        ?string $message = null
    ): void {
        self::json(self::payload($data, $status, $meta, $links, $message), $status, $headers);
    }

    public static function created($data, ?string $location = null, array $meta = []): void
    {
        $headers = [];
        if ($location !== null) {
            $headers['Location'] = $location;
            $headers['Content-Location'] = $location;
        }

        self::success($data, 201, $meta, [], $headers, 'Data berhasil dibuat.');
    }

    public static function noContent(array $headers = []): void
    {
        http_response_code(204);
        header('Cache-Control: no-store');
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
        exit;
    }

    public static function error(
        int $status,
        string $message,
        array $errors = [],
        array $headers = []
    ): void {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }
        if (defined('API_REQUEST_ID')) {
            $payload['request_id'] = API_REQUEST_ID;
        }

        self::json($payload, $status, $headers);
    }

    public static function badRequest(string $message = 'Permintaan tidak valid.', array $errors = []): void
    {
        self::error(400, $message, $errors);
    }

    public static function unauthorized(string $message = 'Token API tidak valid atau tidak ditemukan.'): void
    {
        self::error(401, $message, [], ['WWW-Authenticate' => 'Bearer realm="inventory-api"']);
    }

    public static function forbidden(string $message = 'Token ini tidak memiliki izin untuk aksi tersebut.'): void
    {
        self::error(403, $message);
    }

    public static function notFound(string $message = 'Data tidak ditemukan.'): void
    {
        self::error(404, $message);
    }

    public static function methodNotAllowed(string $allowed): void
    {
        self::error(
            405,
            'Metode HTTP tidak didukung untuk endpoint ini.',
            [],
            ['Allow' => $allowed]
        );
    }

    public static function conflict(string $message = 'Terjadi konflik pada data.', array $errors = []): void
    {
        self::error(409, $message, $errors);
    }

    public static function unsupportedMediaType(
        string $message = 'Gunakan Content-Type: application/json.'
    ): void {
        self::error(415, $message);
    }

    public static function validation(array $errors, string $message = 'Data tidak valid.'): void
    {
        self::error(422, $message, $errors);
    }

    public static function tooManyRequests(int $retryAfter, string $message = 'Batas permintaan terlampaui.'): void
    {
        self::error(429, $message, [], ['Retry-After' => (string) max(1, $retryAfter)]);
    }

    public static function raw(string $body, int $status = 200, array $headers = []): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store');

        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            echo $body;
        }

        exit;
    }

    public static function encode($data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            self::error(500, 'Respons gagal disusun.');
        }

        return $json;
    }

    public static function hash($data): string
    {
        return '"' . hash('sha256', self::encode($data)) . '"';
    }

    private static function etagMatches(string $etag): bool
    {
        $header = (string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
        if ($header === '') {
            return false;
        }

        foreach (explode(',', $header) as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '*') {
                return true;
            }
            if (str_starts_with($candidate, 'W/')) {
                $candidate = substr($candidate, 2);
            }
            if (hash_equals($etag, $candidate)) {
                return true;
            }
        }

        return false;
    }
}