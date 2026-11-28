<?php

final class Security
{
    public static function generateToken(): string
    {
        return 'inv_' . bin2hex(random_bytes(24));
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}