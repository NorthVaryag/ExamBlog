<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Category\Category;
use App\Domain\Tag\Tag;
use DateTimeImmutable;
use PDO;

abstract class AbstractPdoTaxonomyMapper
{
    protected const TABLE = '';
    protected const PIVOT_TABLE = '';
    protected const PIVOT_COLUMN = '';
    protected const DATE = 'Y-m-d H:i:s';

    public function __construct(protected readonly PDO $pdo)
    {
    }

    abstract protected function hydrate(array $row): Category|Tag;

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM ' . static::TABLE . ' ORDER BY name ASC');

        return array_map($this->hydrate(...), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByArticleIds(array $articleIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $articleIds)));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            'SELECT p.article_id AS pivot_article_id, t.*
             FROM ' . static::PIVOT_TABLE . ' p
             INNER JOIN ' . static::TABLE . ' t ON t.id = p.' . static::PIVOT_COLUMN . '
             WHERE p.article_id IN (' . $placeholders . ')
             ORDER BY t.name ASC'
        );
        $stmt->execute($ids);

        $result = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result[(int) $row['pivot_article_id']][] = $this->hydrate($row);
        }

        return $result;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM ' . static::TABLE . ' WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    protected function fetchById(int $id): Category|Tag|null
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ' . static::TABLE . ' WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    protected function fetchBySlug(string $slug): Category|Tag|null
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ' . static::TABLE . ' WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    protected function persist(Category|Tag $entity): void
    {
        $now = new DateTimeImmutable();
        $entity->updatedAt = $now;

        $params = [
            'name' => $entity->name,
            'slug' => $entity->slug,
            'description' => $entity->description,
            'meta_title' => $entity->metaTitle,
            'meta_description' => $entity->metaDescription,
            'updated_at' => $now->format(self::DATE),
        ];

        if ($entity->id === null) {
            $params['created_at'] = $entity->createdAt->format(self::DATE);

            $stmt = $this->pdo->prepare(
                'INSERT INTO ' . static::TABLE . '
                 (name, slug, description, meta_title, meta_description, created_at, updated_at)
                 VALUES (:name, :slug, :description, :meta_title, :meta_description, :created_at, :updated_at)'
            );
            $stmt->execute($params);
            $entity->id = (int) $this->pdo->lastInsertId();

            return;
        }

        $params['id'] = $entity->id;

        $stmt = $this->pdo->prepare(
            'UPDATE ' . static::TABLE . '
             SET name = :name, slug = :slug, description = :description,
                 meta_title = :meta_title, meta_description = :meta_description, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute($params);
    }

    protected function remove(Category|Tag $entity): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM ' . static::TABLE . ' WHERE id = :id');
        $stmt->execute(['id' => $entity->id]);
    }

    protected function nullable(mixed $value): ?string
    {
        return $value !== null ? (string) $value : null;
    }
}
