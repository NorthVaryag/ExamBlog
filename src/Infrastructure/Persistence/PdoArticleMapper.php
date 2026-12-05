<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Article\Article;
use App\Domain\Article\ArticleMapperInterface;
use App\Domain\Article\ArticleStatus;
use App\Domain\Category\CategoryMapperInterface;
use App\Domain\Tag\TagMapperInterface;
use DateTimeImmutable;
use PDO;
use PDOStatement;

final class PdoArticleMapper implements ArticleMapperInterface
{
    private const DATE = 'Y-m-d H:i:s';

    private const SELECT = 'SELECT a.*, u.name AS author_name
        FROM articles a
        INNER JOIN users u ON u.id = a.author_id';

    private const PUBLISHED = 'a.status = :status AND (a.published_at IS NULL OR a.published_at <= :now)';

    private const FEED_ORDER = 'COALESCE(a.published_at, a.created_at) DESC, a.id DESC';

    private const SEARCH = "(a.title LIKE :q_title ESCAPE '!' OR a.excerpt LIKE :q_excerpt ESCAPE '!' OR a.content LIKE :q_content ESCAPE '!')";

    public function __construct(
        private readonly PDO $pdo,
        private readonly CategoryMapperInterface $categories,
        private readonly TagMapperInterface $tags,
    ) {
    }

    public function findById(int $id): ?Article
    {
        return $this->fetchOne(self::SELECT . ' WHERE a.id = :id', ['id' => $id]);
    }

    public function findPublishedBySlug(string $slug): ?Article
    {
        return $this->fetchOne(
            self::SELECT . ' WHERE a.slug = :slug AND ' . self::PUBLISHED,
            ['slug' => $slug] + $this->publishedParams(),
        );
    }

    public function findPublishedPaginated(int $limit, int $offset): array
    {
        return $this->fetchArticles(
            self::SELECT . ' WHERE ' . self::PUBLISHED . ' ORDER BY ' . self::FEED_ORDER . ' LIMIT :limit OFFSET :offset',
            $this->publishedParams() + ['limit' => $limit, 'offset' => $offset],
        );
    }

    public function countPublished(): int
    {
        return $this->count(
            'SELECT COUNT(*) FROM articles a WHERE ' . self::PUBLISHED,
            $this->publishedParams(),
        );
    }

    public function findPublishedByCategory(int $categoryId, int $limit, int $offset): array
    {
        return $this->fetchArticles(
            self::SELECT . ' INNER JOIN article_category ac ON ac.article_id = a.id
             WHERE ac.category_id = :category_id AND ' . self::PUBLISHED . '
             ORDER BY ' . self::FEED_ORDER . ' LIMIT :limit OFFSET :offset',
            ['category_id' => $categoryId] + $this->publishedParams() + ['limit' => $limit, 'offset' => $offset],
        );
    }

    public function countPublishedByCategory(int $categoryId): int
    {
        return $this->count(
            'SELECT COUNT(*) FROM articles a INNER JOIN article_category ac ON ac.article_id = a.id
             WHERE ac.category_id = :category_id AND ' . self::PUBLISHED,
            ['category_id' => $categoryId] + $this->publishedParams(),
        );
    }

    public function findPublishedByTag(int $tagId, int $limit, int $offset): array
    {
        return $this->fetchArticles(
            self::SELECT . ' INNER JOIN article_tag at2 ON at2.article_id = a.id
             WHERE at2.tag_id = :tag_id AND ' . self::PUBLISHED . '
             ORDER BY ' . self::FEED_ORDER . ' LIMIT :limit OFFSET :offset',
            ['tag_id' => $tagId] + $this->publishedParams() + ['limit' => $limit, 'offset' => $offset],
        );
    }

    public function countPublishedByTag(int $tagId): int
    {
        return $this->count(
            'SELECT COUNT(*) FROM articles a INNER JOIN article_tag at2 ON at2.article_id = a.id
             WHERE at2.tag_id = :tag_id AND ' . self::PUBLISHED,
            ['tag_id' => $tagId] + $this->publishedParams(),
        );
    }

    public function searchPublished(string $query, int $limit, int $offset): array
    {
        $like = $this->like($query);

        return $this->fetchArticles(
            self::SELECT . ' WHERE ' . self::PUBLISHED . ' AND ' . self::SEARCH . "
             ORDER BY (a.title LIKE :q_rank ESCAPE '!') DESC, " . self::FEED_ORDER . ' LIMIT :limit OFFSET :offset',
            $this->publishedParams() + $this->searchParams($like) + [
                'q_rank' => $like,
                'limit' => $limit,
                'offset' => $offset,
            ],
        );
    }

    public function countSearchPublished(string $query): int
    {
        return $this->count(
            'SELECT COUNT(*) FROM articles a WHERE ' . self::PUBLISHED . ' AND ' . self::SEARCH,
            $this->publishedParams() + $this->searchParams($this->like($query)),
        );
    }

    public function findOtherPublished(int $excludeId, int $limit): array
    {
        return $this->fetchArticles(
            self::SELECT . ' WHERE ' . self::PUBLISHED . ' AND a.id <> :exclude_id
             ORDER BY ' . self::FEED_ORDER . ' LIMIT :limit',
            $this->publishedParams() + ['exclude_id' => $excludeId, 'limit' => $limit],
        );
    }

    public function findAllPublishedForSitemap(): array
    {
        $rows = $this->select(
            self::SELECT . ' WHERE ' . self::PUBLISHED . ' ORDER BY ' . self::FEED_ORDER,
            $this->publishedParams(),
        );

        return array_map($this->hydrate(...), $rows);
    }

    public function findForAdmin(?ArticleStatus $status, string $query, int $limit, int $offset): array
    {
        [$where, $params] = $this->adminFilter($status, $query);

        return $this->fetchArticles(
            self::SELECT . ' WHERE ' . $where . ' ORDER BY a.updated_at DESC, a.id DESC LIMIT :limit OFFSET :offset',
            $params + ['limit' => $limit, 'offset' => $offset],
        );
    }

    public function countForAdmin(?ArticleStatus $status, string $query): int
    {
        [$where, $params] = $this->adminFilter($status, $query);

        return $this->count('SELECT COUNT(*) FROM articles a WHERE ' . $where, $params);
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM articles WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public function save(Article $article): void
    {
        $now = new DateTimeImmutable();
        $article->updatedAt = $now;

        $params = [
            'author_id' => $article->authorId,
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => $article->excerpt,
            'content' => $article->content,
            'cover_path' => $article->coverPath,
            'status' => $article->status->value,
            'published_at' => $article->publishedAt?->format(self::DATE),
            'updated_at' => $now->format(self::DATE),
        ];

        if ($article->id === null) {
            $params['created_at'] = $article->createdAt->format(self::DATE);

            $stmt = $this->pdo->prepare(
                'INSERT INTO articles
                 (author_id, title, slug, excerpt, content, cover_path, status, published_at, created_at, updated_at)
                 VALUES
                 (:author_id, :title, :slug, :excerpt, :content, :cover_path, :status, :published_at, :created_at, :updated_at)'
            );
            $stmt->execute($params);
            $article->id = (int) $this->pdo->lastInsertId();

            return;
        }

        $params['id'] = $article->id;

        $stmt = $this->pdo->prepare(
            'UPDATE articles
             SET author_id = :author_id, title = :title, slug = :slug, excerpt = :excerpt, content = :content,
                 cover_path = :cover_path, status = :status, published_at = :published_at, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute($params);
    }

    public function delete(Article $article): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM articles WHERE id = :id');
        $stmt->execute(['id' => $article->id]);
    }

    public function syncCategories(int $articleId, array $categoryIds): void
    {
        $this->syncPivot('article_category', 'category_id', $articleId, $categoryIds);
    }

    public function syncTags(int $articleId, array $tagIds): void
    {
        $this->syncPivot('article_tag', 'tag_id', $articleId, $tagIds);
    }

    private function syncPivot(string $table, string $column, int $articleId, array $ids): void
    {
        $delete = $this->pdo->prepare('DELETE FROM ' . $table . ' WHERE article_id = :article_id');
        $delete->execute(['article_id' => $articleId]);

        $insert = $this->pdo->prepare(
            'INSERT INTO ' . $table . ' (article_id, ' . $column . ') VALUES (:article_id, :related_id)'
        );

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $insert->execute(['article_id' => $articleId, 'related_id' => $id]);
        }
    }

    private function publishedParams(): array
    {
        return [
            'status' => ArticleStatus::Published->value,
            'now' => (new DateTimeImmutable())->format(self::DATE),
        ];
    }

    private function adminFilter(?ArticleStatus $status, string $query): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($status !== null) {
            $where[] = 'a.status = :status';
            $params['status'] = $status->value;
        }

        if ($query !== '') {
            $where[] = "a.title LIKE :q ESCAPE '!'";
            $params['q'] = $this->like($query);
        }

        return [implode(' AND ', $where), $params];
    }

    private function like(string $query): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query) . '%';
    }

    private function searchParams(string $like): array
    {
        return ['q_title' => $like, 'q_excerpt' => $like, 'q_content' => $like];
    }

    private function bind(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    private function select(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function count(string $sql, array $params): int
    {
        $stmt = $this->pdo->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    private function fetchArticles(string $sql, array $params): array
    {
        $articles = array_map($this->hydrate(...), $this->select($sql, $params));

        return $this->withRelations($articles);
    }

    private function fetchOne(string $sql, array $params): ?Article
    {
        $articles = $this->fetchArticles($sql . ' LIMIT 1', $params);

        return $articles[0] ?? null;
    }

    private function withRelations(array $articles): array
    {
        if ($articles === []) {
            return [];
        }

        $ids = array_map(static fn (Article $article): int => (int) $article->id, $articles);
        $categories = $this->categories->findByArticleIds($ids);
        $tags = $this->tags->findByArticleIds($ids);

        foreach ($articles as $article) {
            $article->categories = $categories[$article->id] ?? [];
            $article->tags = $tags[$article->id] ?? [];
        }

        return $articles;
    }

    private function hydrate(array $row): Article
    {
        return new Article(
            id: (int) $row['id'],
            authorId: (int) $row['author_id'],
            title: (string) $row['title'],
            slug: (string) $row['slug'],
            excerpt: $row['excerpt'] !== null ? (string) $row['excerpt'] : null,
            content: $row['content'] !== null ? (string) $row['content'] : null,
            coverPath: $row['cover_path'] !== null ? (string) $row['cover_path'] : null,
            status: ArticleStatus::from((string) $row['status']),
            publishedAt: $row['published_at'] ? new DateTimeImmutable((string) $row['published_at']) : null,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
            authorName: isset($row['author_name']) ? (string) $row['author_name'] : null,
        );
    }
}
