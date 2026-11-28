<?php
abstract class RestController
{
    protected ApiRequest $request;
    protected array $context = [];
    protected int $userId = 0;

    public function __construct()
    {
        $this->request = ApiRequest::instance();
    }

    protected function boot(): void
    {
        $this->context = ApiAuth::authenticate();
        $this->userId = (int) ($this->context['user']['id'] ?? 0);

        $this->context['rate_limit'] = ApiRateLimiter::enforce(
            'token:' . $this->context['token_id'],
            API_RATE_LIMIT,
            API_RATE_WINDOW
        );
    }

    protected function requirePermission(string $permission): void
    {
        if (!ApiAuth::can($permission)) {
            ApiResponse::forbidden(
                'Token ini tidak memiliki izin "' . $permission . '".'
            );
        }
    }

    protected function validate(array $rules, ?array $data = null, array $labels = []): array
    {
        $validator = (new ApiValidator($data ?? $this->request->json()))->labels($labels);
        $validated = $validator->validate($rules);

        if ($validator->fails()) {
            ApiResponse::validation($validator->errors());
        }

        return $validated;
    }

    protected function perPage(): int
    {
        $value = $this->request->queryString(
            'per_page',
            $this->request->queryString('limit', (string) API_DEFAULT_LIMIT)
        );

        $value = (int) $value;
        if ($value < 1) {
            return min(API_DEFAULT_LIMIT, API_MAX_LIMIT);
        }

        return min($value, API_MAX_LIMIT);
    }

    protected function page(): int
    {
        return max(1, $this->request->queryInt('page', 1));
    }

    protected function pagination(
        array $result,
        string $resource,
        int $page,
        int $perPage,
        array $filters = []
    ): array {
        $total = (int) ($result['total_data'] ?? 0);
        $lastPage = max(1, (int) ($result['total_pages'] ?? 1));

        $query = [];
        foreach ($filters as $key => $value) {
            if ($value !== null && $value !== '') {
                $query[$key] = $value;
            }
        }
        $query['per_page'] = $perPage;

        $url = function (int $targetPage) use ($resource, $query): string {
            $query['page'] = $targetPage;
            return $this->request->apiUrl($resource) . '?' . http_build_query($query);
        };

        $from = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
        $to = $total === 0 ? 0 : min($total, $page * $perPage);

        return [
            'meta' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'total_pages'  => $lastPage,
                'from'         => $from,
                'to'           => $to,
            ],
            'links' => [
                'self'  => $url($page),
                'first' => $url(1),
                'prev'  => $page > 1 ? $url($page - 1) : null,
                'next'  => $page < $lastPage ? $url($page + 1) : null,
                'last'  => $url($lastPage),
            ],
        ];
    }

    protected function idOr404($value, string $message = 'Data tidak ditemukan.'): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false) {
            ApiResponse::notFound($message);
        }

        return (int) $id;
    }

    protected function audit(
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $description = null
    ): void {
        try {
            (new ActivityLog())->record($this->userId, $action, $entity, $entityId, $description);
        } catch (Throwable $e) {
            Logger::error('API audit log failed', ['error' => $e->getMessage()]);
        }
    }

    protected function tokenId(): int
    {
        return (int) ($this->context['token_id'] ?? 0);
    }

    protected function tokenContext(): array
    {
        return $this->context;
    }

    protected function idempotency(): array
    {
        $key = $this->request->idempotencyKey();
        if ($key === null) {
            return ['key' => null, 'fingerprint' => null];
        }

        $fingerprint = ApiIdempotency::fingerprint(
            $this->request->method(),
            $this->request->path(),
            $this->request->json()
        );

        $cached = (new ApiIdempotency())->findResponse($this->tokenId(), $key, $fingerprint);
        if ($cached !== null) {
            ApiResponse::raw(
                $cached['body'],
                $cached['status'],
                array_merge($cached['headers'], ['Idempotency-Replayed' => 'true'])
            );
        }

        return ['key' => $key, 'fingerprint' => $fingerprint];
    }

    protected function rememberIdempotency(
        array $state,
        array $payload,
        int $status,
        array $headers = []
    ): void {
        if (($state['key'] ?? null) === null) {
            return;
        }

        (new ApiIdempotency())->remember(
            $this->tokenId(),
            (string) $state['key'],
            (string) $state['fingerprint'],
            $status,
            ApiResponse::encode($payload),
            $headers
        );
    }
}