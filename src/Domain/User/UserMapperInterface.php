<?php

declare(strict_types=1);

namespace App\Domain\User;

interface UserMapperInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function save(User $user): void;
}
