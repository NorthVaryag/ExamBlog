<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Article\Article;
use App\Domain\Article\ArticleMapperInterface;
use App\Domain\Article\ArticleStatus;
use App\Domain\Category\CategoryMapperInterface;
use App\Domain\Tag\Tag;
use App\Domain\Tag\TagMapperInterface;
use App\Http\Request\ArticleInput;
use App\Infrastructure\Persistence\Transaction;
use App\Infrastructure\Slug\Slugger;
use App\Infrastructure\Upload\UploadService;
use DateTimeImmutable;
use Psr\Http\Message\UploadedFileInterface;
use Throwable;

final class ArticleService
{
    public function __construct(
        private readonly ArticleMapperInterface $articles,
        private readonly CategoryMapperInterface $categories,
        private readonly TagMapperInterface $tags,
        private readonly UploadService $uploads,
        private readonly Slugger $slugger,
        private readonly Transaction $transaction,
    ) {
    }

    public function validate(ArticleInput $input, ?UploadedFileInterface $cover, ?int $excludeId): array
    {
        $errors = [];

        if ($input->title === '') {
            $errors['title'] = 'Введите заголовок.';
        } elseif (mb_strlen($input->title) > 255) {
            $errors['title'] = 'Заголовок не должен быть длиннее 255 символов.';
        }

        if ($input->slug !== '') {
            $slug = $this->slugger->slugify($input->slug);

            if ($slug === '') {
                $errors['slug'] = 'Slug может содержать только латиницу, цифры и дефисы.';
            } elseif ($this->articles->slugExists($slug, $excludeId)) {
                $errors['slug'] = 'Такой slug уже используется.';
            }
        }

        if ($input->status === null) {
            $errors['status'] = 'Выберите статус.';
        }

        if ($input->publishedAtRaw !== '' && $input->publishedAt === null) {
            $errors['published_at'] = 'Некорректная дата публикации.';
        }

        if ($cover !== null) {
            $message = $this->uploads->validate($cover);

            if ($message !== null) {
                $errors['cover'] = $message;
            }
        }

        return $errors;
    }

    public function create(ArticleInput $input, ?UploadedFileInterface $cover, int $authorId): Article
    {
        $now = new DateTimeImmutable();
        $status = $input->status ?? ArticleStatus::Draft;
        $coverPath = $cover !== null ? $this->uploads->store($cover) : null;

        $article = new Article(
            id: null,
            authorId: $authorId,
            title: $input->title,
            slug: $this->resolveSlug($input, null),
            excerpt: $this->nullable($input->excerpt),
            content: $this->nullable($input->content),
            coverPath: $coverPath,
            status: $status,
            publishedAt: $input->publishedAt ?? ($status === ArticleStatus::Published ? $now : null),
            createdAt: $now,
            updatedAt: $now,
        );

        try {
            $this->transaction->run(function () use ($article, $input): void {
                $this->persist($article, $input);
            });
        } catch (Throwable $exception) {
            $this->uploads->delete($coverPath);

            throw $exception;
        }

        return $article;
    }

    public function update(Article $article, ArticleInput $input, ?UploadedFileInterface $cover): Article
    {
        $now = new DateTimeImmutable();
        $status = $input->status ?? $article->status;
        $oldCover = $article->coverPath;
        $newCover = $cover !== null ? $this->uploads->store($cover) : null;

        $article->title = $input->title;
        $article->slug = $this->resolveSlug($input, $article->id);
        $article->excerpt = $this->nullable($input->excerpt);
        $article->content = $this->nullable($input->content);
        $article->status = $status;
        $article->publishedAt = $input->publishedAt ?? ($status === ArticleStatus::Published ? $now : null);

        if ($newCover !== null) {
            $article->coverPath = $newCover;
        } elseif ($input->removeCover) {
            $article->coverPath = null;
        }

        try {
            $this->transaction->run(function () use ($article, $input): void {
                $this->persist($article, $input);
            });
        } catch (Throwable $exception) {
            $this->uploads->delete($newCover);

            throw $exception;
        }

        if ($oldCover !== null && $oldCover !== $article->coverPath) {
            $this->uploads->delete($oldCover);
        }

        return $article;
    }

    public function delete(Article $article): void
    {
        $this->transaction->run(function () use ($article): void {
            $this->articles->delete($article);
        });

        $this->uploads->delete($article->coverPath);
    }

    private function persist(Article $article, ArticleInput $input): void
    {
        $this->articles->save($article);

        $categoryIds = array_values(array_intersect(
            $input->categoryIds,
            array_map(static fn ($category): int => (int) $category->id, $this->categories->findAll()),
        ));

        $tagIds = array_values(array_intersect(
            $input->tagIds,
            array_map(static fn (Tag $tag): int => (int) $tag->id, $this->tags->findAll()),
        ));

        foreach ($input->newTagNames() as $name) {
            $tagIds[] = $this->resolveTag($name);
        }

        $this->articles->syncCategories((int) $article->id, $categoryIds);
        $this->articles->syncTags((int) $article->id, array_values(array_unique($tagIds)));
    }

    private function resolveTag(string $name): int
    {
        $slug = $this->slugger->slugify($name);

        if ($slug === '') {
            $slug = 'tag';
        }

        $existing = $this->tags->findBySlug($slug);

        if ($existing !== null) {
            return (int) $existing->id;
        }

        $now = new DateTimeImmutable();
        $tag = new Tag(null, $name, $slug, null, null, null, $now, $now);
        $this->tags->save($tag);

        return (int) $tag->id;
    }

    private function resolveSlug(ArticleInput $input, ?int $excludeId): string
    {
        if ($input->slug !== '') {
            return $this->slugger->slugify($input->slug);
        }

        $base = $this->slugger->slugify($input->title);

        if ($base === '') {
            $base = 'post';
        }

        return $this->slugger->unique(
            $base,
            fn (string $slug): bool => $this->articles->slugExists($slug, $excludeId),
        );
    }

    private function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
