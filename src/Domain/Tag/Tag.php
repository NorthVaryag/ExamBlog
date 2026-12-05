<?php

declare(strict_types=1);

namespace App\Domain\Tag;

use DateTimeImmutable;

final class Tag
{
    public function __construct(
        public ?int $id,
        public string $name,
        public string $slug,
        public ?string $description,
        public ?string $metaTitle,
        public ?string $metaDescription,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {
    }
}
