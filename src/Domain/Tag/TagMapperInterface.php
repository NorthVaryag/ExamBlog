<?php

declare(strict_types=1);

namespace App\Domain\Tag;

interface TagMapperInterface
{
    public function findById(int $id): ?Tag;

    public function findBySlug(string $slug): ?Tag;

    public function findAll(): array;

    public function findByArticleIds(array $articleIds): array;

    public function slugExists(string $slug, ?int $excludeId = null): bool;

    public function save(Tag $tag): void;

    public function delete(Tag $tag): void;
}
