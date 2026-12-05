<?php

declare(strict_types=1);

namespace App\Http\Request;

use App\Domain\Article\ArticleStatus;
use DateTimeImmutable;

final class ArticleInput
{
    public function __construct(
        public readonly string $title,
        public readonly string $slug,
        public readonly string $excerpt,
        public readonly string $content,
        public readonly ?ArticleStatus $status,
        public readonly string $statusRaw,
        public readonly string $publishedAtRaw,
        public readonly ?DateTimeImmutable $publishedAt,
        public readonly array $categoryIds,
        public readonly array $tagIds,
        public readonly string $newTags,
        public readonly bool $removeCover,
    ) {
    }

    public static function fromBody(array $body): self
    {
        $statusRaw = self::string($body, 'status');
        $publishedAtRaw = self::string($body, 'published_at');

        return new self(
            title: self::string($body, 'title'),
            slug: self::string($body, 'slug'),
            excerpt: self::string($body, 'excerpt'),
            content: trim((string) (is_string($body['content'] ?? null) ? $body['content'] : '')),
            status: ArticleStatus::tryFrom($statusRaw),
            statusRaw: $statusRaw,
            publishedAtRaw: $publishedAtRaw,
            publishedAt: $publishedAtRaw !== '' ? self::parseDate($publishedAtRaw) : null,
            categoryIds: self::ids($body['category_ids'] ?? []),
            tagIds: self::ids($body['tag_ids'] ?? []),
            newTags: self::string($body, 'new_tags'),
            removeCover: isset($body['remove_cover']) && $body['remove_cover'] !== '',
        );
    }

    public function newTagNames(): array
    {
        $names = array_map(
            static fn (string $name): string => mb_substr(trim($name), 0, 100),
            explode(',', $this->newTags),
        );

        return array_values(array_unique(array_filter($names, static fn (string $name): bool => $name !== '')));
    }

    public function toForm(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'status' => $this->statusRaw,
            'published_at' => $this->publishedAtRaw,
            'category_ids' => $this->categoryIds,
            'tag_ids' => $this->tagIds,
            'new_tags' => $this->newTags,
            'remove_cover' => $this->removeCover,
        ];
    }

    private static function string(array $body, string $key): string
    {
        $value = $body[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private static function ids(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $ids = array_map(
            static fn (mixed $item): int => is_scalar($item) ? (int) $item : 0,
            $value,
        );

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    private static function parseDate(string $raw): ?DateTimeImmutable
    {
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $raw);
            $errors = DateTimeImmutable::getLastErrors();

            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date;
            }
        }

        return null;
    }
}
