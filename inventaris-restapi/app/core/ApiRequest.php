<?php
final class ApiRequest
{
    private string $method;
    private string $path;
    private array $query;
    private array $headers;
    private string $rawBody;
    private ?array $decodedJson = null;
    private string $requestId;
    private static ?self $instance = null;

    public function __construct(
        string $method,
        string $path,
        array $query = [],
        array $headers = [],
        string $rawBody = ''
    ) {
        $this->method = strtoupper($method);
        $this->path = '/' . ltrim($path, '/');
        $this->query = $query;

        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = (string) $value;
        }
        $this->headers = $normalized;
        $this->rawBody = $rawBody;
        $this->requestId = defined('API_REQUEST_ID')
            ? API_REQUEST_ID
            : bin2hex(random_bytes(8));
    }

    public static function capture(): self
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $route = trim((string) ($_GET['url'] ?? ''), '/');
        $path = '/' . ltrim(substr($route, 3), '/');

        $query = $_GET;
        unset($query['url']);

        $headers = function_exists('getallheaders') ? getallheaders() : [];
        if (!is_array($headers)) {
            $headers = [];
        }

        $rawBody = (string) file_get_contents('php://input');

        self::$instance = new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            $path,
            $query,
            $headers,
            $rawBody
        );

        return self::$instance;
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = self::capture();
        }
        return self::$instance;
    }

    public static function setInstance(?self $request): void
    {
        self::$instance = $request;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    public function queryString(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    public function queryInt(string $key, int $default = 0): int
    {
        $value = filter_var($this->queryString($key, (string) $default), FILTER_VALIDATE_INT);
        return $value === false ? $default : (int) $value;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $header = (string) $this->header('authorization', '');
        if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    public function idempotencyKey(): ?string
    {
        $value = $this->header('idempotency-key');
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if ($value === '' || strlen($value) > 100 || !preg_match('/^[A-Za-z0-9._:-]+$/', $value)) {
            ApiResponse::badRequest('Header Idempotency-Key tidak valid (maks. 100 karakter, alfanumerik).');
        }

        return $value;
    }

    public function json(): array
    {
        if ($this->decodedJson !== null) {
            return $this->decodedJson;
        }

        if ($this->rawBody === '') {
            return $this->decodedJson = [];
        }

        $contentType = strtolower((string) $this->header('content-type', ''));
        if (!str_contains($contentType, 'application/json')
            && !str_contains($contentType, '+json')) {
            ApiResponse::unsupportedMediaType();
        }

        try {
            $decoded = json_decode($this->rawBody, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            ApiResponse::badRequest('Body JSON tidak valid: ' . $e->getMessage());
        }

        if (!is_array($decoded)) {
            ApiResponse::badRequest('Body JSON harus berupa objek.');
        }

        return $this->decodedJson = $decoded;
    }

    public function input(string $key, $default = null)
    {
        $data = $this->json();
        return array_key_exists($key, $data) ? $data[$key] : $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->json());
    }

    public function validateBodySize(): void
    {
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($length > API_MAX_BODY_BYTES) {
            ApiResponse::error(
                413,
                'Body permintaan terlalu besar. Maksimum ' . (API_MAX_BODY_BYTES / 1024 / 1024) . ' MB.'
            );
        }
    }

    public function enforceJsonContentType(): void
    {
        if (!in_array($this->method, ['POST', 'PUT', 'PATCH'], true)) {
            return;
        }

        if ($this->rawBody === '' || (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) === 0) {
            return;
        }

        $contentType = strtolower((string) $this->header('content-type', ''));
        if (!str_contains($contentType, 'application/json')
            && !str_contains($contentType, '+json')) {
            ApiResponse::unsupportedMediaType();
        }
    }

    public function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public function baseUrl(): string
    {
        return rtrim(BASEURL, '/');
    }

    public function apiUrl(string $path = ''): string
    {
        return $this->baseUrl() . '/api/v1/' . ltrim($path, '/');
    }

    public function requestId(): string
    {
        return $this->requestId;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }
}