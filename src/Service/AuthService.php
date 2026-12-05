<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\User\User;
use App\Domain\User\UserMapperInterface;
use App\Support\Config;
use App\Support\Session;

final class AuthService
{
    private const USER_KEY = 'auth_user_id';
    private const ACTIVITY_KEY = 'auth_last_activity';

    private ?User $user = null;

    public function __construct(
        private readonly UserMapperInterface $users,
        private readonly Session $session,
        private readonly Config $config,
    ) {
    }

    public function attempt(string $email, string $password): bool
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));
        $hash = $user?->passwordHash ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash);

        if ($user === null || !$valid) {
            return false;
        }

        $this->session->regenerate();
        $this->session->remove('_csrf_token');
        $this->session->set(self::USER_KEY, $user->id);
        $this->session->set(self::ACTIVITY_KEY, time());
        $this->user = $user;

        return true;
    }

    public function isAuthenticated(): bool
    {
        $id = $this->session->get(self::USER_KEY);
        $last = (int) $this->session->get(self::ACTIVITY_KEY, 0);

        if (!is_int($id) || $id <= 0) {
            return false;
        }

        if (time() - $last > $this->config->sessionLifetime) {
            $this->clear();

            return false;
        }

        if ($this->user() === null) {
            $this->clear();

            return false;
        }

        $this->session->set(self::ACTIVITY_KEY, time());

        return true;
    }

    public function user(): ?User
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $id = $this->session->get(self::USER_KEY);

        if (!is_int($id) || $id <= 0) {
            return null;
        }

        return $this->user = $this->users->findById($id);
    }

    public function userId(): int
    {
        return (int) $this->session->get(self::USER_KEY, 0);
    }

    public function logout(): void
    {
        $this->clear();
        $this->session->destroy();
        $this->session->start();
    }

    private function clear(): void
    {
        $this->user = null;
        $this->session->remove(self::USER_KEY);
        $this->session->remove(self::ACTIVITY_KEY);
    }
}
