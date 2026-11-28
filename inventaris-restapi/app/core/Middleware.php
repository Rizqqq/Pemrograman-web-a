<?php

final class Middleware
{
    private const ROLE_PERMISSIONS = [
        'admin' => ['*'],
        'manager' => [
            'dashboard.view',
            'items.view',
            'items.create',
            'items.update',
            'items.delete',
            'categories.view',
            'categories.manage',
            'transactions.view',
            'transactions.create',
            'reports.view',
        ],
        'staff' => [
            'dashboard.view',
            'items.view',
            'categories.view',
            'transactions.view',
            'transactions.create',
            'reports.view',
        ],
    ];

    public static function roleCan(string $role, string $permission): bool
    {
        $perms = self::ROLE_PERMISSIONS[$role] ?? [];
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }
}