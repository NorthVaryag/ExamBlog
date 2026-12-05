<?php

declare(strict_types=1);

namespace App\Domain\Article;

use App\Domain\Category\Category;
use App\Domain\Tag\Tag;
use DateTimeImmutable;

final class Article
{
    public function __construct(
        public ?int $id,
        public int $authorId,
        public string $title,
        public string $slug,
        public ?string $excerpt,
        public ?string $content,
        public ?string $coverPath,
        public ArticleStatus $status,
        public ?DateTimeImmutable $publishedAt,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public ?string $authorName = null,
        public array $categories = [],
        public array $tags = [],
    ) {
    }

    public function isVisible(?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable();

        return $this->status === ArticleStatus::Published
            && ($this->publishedAt === null || $this->publishedAt <= $now);
    }

    public function displayDate(): DateTimeImmutable
    {
        return $this->publishedAt ?? $this->createdAt;
    }

    public function categoryIds(): array
    {
        return array_map(static fn (Category $category): int => (int) $category->id, $this->categories);
    }

    public function tagIds(): array
    {
        return array_map(static fn (Tag $tag): int => (int) $tag->id, $this->tags);
    }
}
