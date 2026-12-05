<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Category\Category;
use App\Domain\Category\CategoryMapperInterface;
use DateTimeImmutable;

final class PdoCategoryMapper extends AbstractPdoTaxonomyMapper implements CategoryMapperInterface
{
    protected const TABLE = 'categories';
    protected const PIVOT_TABLE = 'article_category';
    protected const PIVOT_COLUMN = 'category_id';

    public function findById(int $id): ?Category
    {
        $entity = $this->fetchById($id);

        return $entity instanceof Category ? $entity : null;
    }

    public function findBySlug(string $slug): ?Category
    {
        $entity = $this->fetchBySlug($slug);

        return $entity instanceof Category ? $entity : null;
    }

    public function save(Category $category): void
    {
        $this->persist($category);
    }

    public function delete(Category $category): void
    {
        $this->remove($category);
    }

    protected function hydrate(array $row): Category
    {
        return new Category(
            id: (int) $row['id'],
            name: (string) $row['name'],
            slug: (string) $row['slug'],
            description: $this->nullable($row['description']),
            metaTitle: $this->nullable($row['meta_title']),
            metaDescription: $this->nullable($row['meta_description']),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
