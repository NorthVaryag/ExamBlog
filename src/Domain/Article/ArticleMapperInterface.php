<?php

declare(strict_types=1);

namespace App\Domain\Article;

interface ArticleMapperInterface
{
    public function findById(int $id): ?Article;

    public function findPublishedBySlug(string $slug): ?Article;

    public function findPublishedPaginated(int $limit, int $offset): array;

    public function countPublished(): int;

    public function findPublishedByCategory(int $categoryId, int $limit, int $offset): array;

    public function countPublishedByCategory(int $categoryId): int;

    public function findPublishedByTag(int $tagId, int $limit, int $offset): array;

    public function countPublishedByTag(int $tagId): int;

    public function searchPublished(string $query, int $limit, int $offset): array;

    public function countSearchPublished(string $query): int;

    public function findOtherPublished(int $excludeId, int $limit): array;

    public function findAllPublishedForSitemap(): array;

    public function findForAdmin(?ArticleStatus $status, string $query, int $limit, int $offset): array;

    public function countForAdmin(?ArticleStatus $status, string $query): int;

    public function slugExists(string $slug, ?int $excludeId = null): bool;

    public function save(Article $article): void;

    public function delete(Article $article): void;

    public function syncCategories(int $articleId, array $categoryIds): void;

    public function syncTags(int $articleId, array $tagIds): void;
}
