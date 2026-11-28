<?php
class MetaController extends RestController
{
    public function index(array $params = []): void
    {
        ApiResponse::success([
            'name'          => APP_NAME,
            'version'       => API_VERSION,
            'environment'   => APP_ENV,
            'documentation' => public_url('api-docs.html'),
            'openapi'       => public_url('openapi.json'),
            'endpoints'     => [
                ['method' => 'GET',    'path' => '/api/v1/health',                  'auth' => false, 'permission' => null],
                ['method' => 'GET',    'path' => '/api/v1/me',                      'auth' => true,  'permission' => null],
                ['method' => 'GET',    'path' => '/api/v1/tokens',                  'auth' => true,  'permission' => 'tokens.manage'],
                ['method' => 'POST',   'path' => '/api/v1/tokens',                  'auth' => true,  'permission' => 'tokens.manage'],
                ['method' => 'DELETE', 'path' => '/api/v1/tokens/{id}',             'auth' => true,  'permission' => 'tokens.manage'],
                ['method' => 'GET',    'path' => '/api/v1/items',                   'auth' => true,  'permission' => 'items.view'],
                ['method' => 'POST',   'path' => '/api/v1/items',                   'auth' => true,  'permission' => 'items.create'],
                ['method' => 'GET',    'path' => '/api/v1/items/{id}',              'auth' => true,  'permission' => 'items.view'],
                ['method' => 'PUT',    'path' => '/api/v1/items/{id}',              'auth' => true,  'permission' => 'items.update'],
                ['method' => 'PATCH',  'path' => '/api/v1/items/{id}',              'auth' => true,  'permission' => 'items.update'],
                ['method' => 'DELETE', 'path' => '/api/v1/items/{id}',              'auth' => true,  'permission' => 'items.delete'],
                ['method' => 'POST',   'path' => '/api/v1/items/{id}/restore',      'auth' => true,  'permission' => 'items.restore'],
                ['method' => 'GET',    'path' => '/api/v1/items/{id}/transactions', 'auth' => true,  'permission' => 'items.view'],
                ['method' => 'GET',    'path' => '/api/v1/categories',              'auth' => true,  'permission' => 'categories.view'],
                ['method' => 'POST',   'path' => '/api/v1/categories',              'auth' => true,  'permission' => 'categories.manage'],
                ['method' => 'GET',    'path' => '/api/v1/categories/{id}',         'auth' => true,  'permission' => 'categories.view'],
                ['method' => 'PUT',    'path' => '/api/v1/categories/{id}',         'auth' => true,  'permission' => 'categories.manage'],
                ['method' => 'PATCH',  'path' => '/api/v1/categories/{id}',         'auth' => true,  'permission' => 'categories.manage'],
                ['method' => 'DELETE', 'path' => '/api/v1/categories/{id}',         'auth' => true,  'permission' => 'categories.manage'],
                ['method' => 'POST',   'path' => '/api/v1/categories/{id}/restore', 'auth' => true,  'permission' => 'categories.restore'],
                ['method' => 'GET',    'path' => '/api/v1/transactions',            'auth' => true,  'permission' => 'transactions.view'],
                ['method' => 'POST',   'path' => '/api/v1/transactions',            'auth' => true,  'permission' => 'transactions.create'],
                ['method' => 'GET',    'path' => '/api/v1/transactions/{id}',       'auth' => true,  'permission' => 'transactions.view'],
                ['method' => 'GET',    'path' => '/api/v1/dashboard',               'auth' => true,  'permission' => 'dashboard.view'],
                ['method' => 'GET',    'path' => '/api/v1/reports/low-stock',       'auth' => true,  'permission' => 'reports.view'],
                ['method' => 'GET',    'path' => '/api/v1/reports/stock',           'auth' => true,  'permission' => 'reports.view'],
                ['method' => 'GET',    'path' => '/api/v1/reports/transactions',    'auth' => true,  'permission' => 'reports.view'],
                ['method' => 'GET',    'path' => '/api/v1/logs',                    'auth' => true,  'permission' => 'logs.view'],
                ['method' => 'GET',    'path' => '/api/v1/request-logs',            'auth' => true,  'permission' => 'logs.view'],
                ['method' => 'GET',    'path' => '/api/v1/users',                   'auth' => true,  'permission' => 'users.view'],
                ['method' => 'GET',    'path' => '/api/v1/users/{id}',              'auth' => true,  'permission' => 'users.view'],
            ],
        ], 200, [], [
            'self'    => $this->request->apiUrl(),
            'health'  => $this->request->apiUrl('health'),
            'docs'    => public_url('api-docs.html'),
            'openapi' => public_url('openapi.json'),
        ], [], 'REST API inventaris siap digunakan.');
    }

    public function health(array $params = []): void
    {
        $database = 'up';
        $status = 200;

        try {
            Database::getInstance()->pdo()->query('SELECT 1');
        } catch (Throwable $e) {
            $database = 'down';
            $status = 503;
            Logger::error('Health check database failed', ['error' => $e->getMessage()]);
        }

        $storageWritable = is_writable(API_RATE_LIMIT_DIR) || is_writable(dirname(API_RATE_LIMIT_DIR));

        if (!$storageWritable) {
            $status = 503;
        }

        ApiResponse::success([
            'status'           => $status === 200 ? 'ok' : 'degraded',
            'version'          => API_VERSION,
            'environment'      => APP_ENV,
            'database'         => $database,
            'storage_writable' => $storageWritable,
            'time'             => date('c'),
        ], $status);
    }
}