<?php

declare(strict_types=1);

namespace App\Support;

final class Csrf
{
    public const FIELD = '_csrf';

    private const KEY = '_csrf_token';

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::KEY, $token);
        }

        return $token;
    }

    public function isValid(?string $provided): bool
    {
        return is_string($provided) && $provided !== '' && hash_equals($this->token(), $provided);
    }
}
