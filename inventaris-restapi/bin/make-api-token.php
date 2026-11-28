<?php

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/core/Security.php';
require_once __DIR__ . '/../app/models/User.php';
require_once __DIR__ . '/../app/models/ApiToken.php';

$args = array_slice($argv, 1);
$positional = [];
$expires = null;
$abilities = null;

foreach ($args as $arg) {
    if (str_starts_with($arg, '--expires=')) {
        $expires = (int) substr($arg, 10);
    } elseif (str_starts_with($arg, '--abilities=')) {
        $raw = substr($arg, 12);
        $abilities = $raw === '' ? [] : array_values(array_filter(array_map('trim', explode(',', $raw))));
    } else {
        $positional[] = $arg;
    }
}

$target = $positional[0] ?? '';
$name = $positional[1] ?? 'default';

if ($target === '') {
    fwrite(STDERR, "Pemakaian: php bin/make-api-token.php <username|role> [nama] [--expires=30] [--abilities=a,b]\n");
    exit(1);
}

$user = (new User())->findByUsernameOrRole($target);
if (!$user) {
    fwrite(STDERR, "User aktif '{$target}' tidak ditemukan di tabel users.\n");
    exit(1);
}

$plain = (new ApiToken())->issue((int) $user['id'], $name, $abilities, $expires);

echo "Token berhasil dibuat untuk {$user['username']} (role: {$user['role']}):\n";
echo $plain . "\n";