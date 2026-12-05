<?php

declare(strict_types=1);

namespace App\Domain\Category;

interface CategoryMapperInterface
{
    public function findById(int $id): ?Category;

    public function findBySlug(string $slug): ?Category;

    public function findAll(): array;

    public function findByArticleIds(array $articleIds): array;

    public function slugExists(string $slug, ?int $excludeId = null): bool;

    public function save(Category $category): void;

    public function delete(Category $category): void;
}
