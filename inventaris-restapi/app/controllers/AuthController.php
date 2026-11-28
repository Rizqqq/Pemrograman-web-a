<?php
class AuthController extends RestController
{
    public function me(array $params = []): void
    {
        $this->boot();
        $context = $this->tokenContext();

        ApiResponse::success([
            'user'  => $context['user'],
            'token' => [
                'id'           => $context['token_id'],
                'name'         => $context['token_name'],
                'abilities'    => $context['abilities'],
                'expires_at'   => $context['expires_at'],
                'last_used_at' => $context['last_used_at'],
            ],
        ], 200, [], [
            'self'  => $this->request->apiUrl('me'),
            'items' => $this->request->apiUrl('items'),
        ]);
    }

    public function tokensIndex(array $params = []): void
    {
        $this->boot();
        $this->requirePermission('tokens.manage');

        $userId = $this->request->queryInt('user_id', $this->userId);
        $user = (new User())->find($userId);

        if (!$user) {
            ApiResponse::notFound('Pengguna tidak ditemukan.');
        }

        $tokens = (new ApiToken())->listForUser($userId);

        foreach ($tokens as &$token) {
            $decoded = $token['abilities'] !== null
                ? json_decode((string) $token['abilities'], true)
                : null;
            $token['abilities'] = is_array($decoded) ? $decoded : null;
            unset($token['token_hash']);
        }
        unset($token);

        ApiResponse::success($tokens, 200, [
            'total'   => count($tokens),
            'user_id' => $userId,
        ], [
            'self' => $this->request->apiUrl('tokens?user_id=' . $userId),
            'user' => $this->request->apiUrl('users/' . $userId),
        ]);
    }

    public function tokensStore(array $params = []): void
    {
        $this->boot();
        $this->requirePermission('tokens.manage');

        $input = $this->request->json();
        $data = $this->validate([
            'user_id'         => 'nullable|integer|exists:users,id',
            'name'            => 'required|string|max:100',
            'expires_in_days' => 'nullable|integer|between:1,365',
            'abilities'       => 'nullable|array',
        ]);

        $userId = (int) ($data['user_id'] ?? $this->userId);
        $abilities = null;

        if (isset($data['abilities']) && is_array($data['abilities'])) {
            $abilities = [];
            foreach ($data['abilities'] as $ability) {
                if (!is_string($ability)
                    || !preg_match('/^(\*|[a-z]+(\.[a-z]+)*)$/', $ability)) {
                    ApiResponse::validation([
                        'abilities' => 'Setiap ability harus berupa string seperti items.view atau *.',
                    ]);
                }
                $abilities[] = $ability;
            }
        }

        $user = (new User())->find($userId);
        if (!$user) {
            ApiResponse::validation(['user_id' => 'Pengguna tidak ditemukan.']);
        }

        $tokenModel = new ApiToken();
        $plain = $tokenModel->issue(
            $userId,
            (string) $data['name'],
            $abilities,
            isset($data['expires_in_days']) ? (int) $data['expires_in_days'] : null
        );
        $tokenId = $tokenModel->lastId();
        $token = $tokenModel->findForUser($tokenId, $userId);

        $this->audit('api.token.create', 'api_token', $tokenId, 'Token "' . $data['name'] . '" dibuat');

        ApiResponse::success([
            'token'  => $plain,
            'record' => [
                'id'         => $tokenId,
                'user_id'    => $userId,
                'name'       => $data['name'],
                'abilities'  => $abilities,
                'expires_at' => $token['expires_at'] ?? null,
                'created_at' => $token['created_at'] ?? null,
            ],
            'warning' => 'Simpan token sekarang. Nilai asli tidak dapat ditampilkan lagi.',
        ], 201, [], [
            'self' => $this->request->apiUrl('tokens'),
            'user' => $this->request->apiUrl('users/' . $userId),
        ], [], 'Token berhasil dibuat.');
    }

    public function tokensDestroy(array $params = []): void
    {
        $this->boot();
        $this->requirePermission('tokens.manage');

        $id = $this->idOr404($params['id'] ?? null, 'Token tidak ditemukan.');
        $tokenModel = new ApiToken();
        $token = $tokenModel->findForUser($id);

        if (!$token) {
            ApiResponse::notFound('Token tidak ditemukan.');
        }

        if (!empty($token['revoked_at'])) {
            ApiResponse::conflict('Token sudah dicabut sebelumnya.');
        }

        $tokenModel->revoke($id);
        $this->audit('api.token.revoke', 'api_token', $id, 'Token dicabut');

        ApiResponse::noContent();
    }
}