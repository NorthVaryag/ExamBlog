<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Tag\Tag;
use App\Domain\Tag\TagMapperInterface;
use DateTimeImmutable;

final class PdoTagMapper extends AbstractPdoTaxonomyMapper implements TagMapperInterface
{
    protected const TABLE = 'tags';
    protected const PIVOT_TABLE = 'article_tag';
    protected const PIVOT_COLUMN = 'tag_id';

    public function findById(int $id): ?Tag
    {
        $entity = $this->fetchById($id);

        return $entity instanceof Tag ? $entity : null;
    }

    public function findBySlug(string $slug): ?Tag
    {
        $entity = $this->fetchBySlug($slug);

        return $entity instanceof Tag ? $entity : null;
    }

    public function save(Tag $tag): void
    {
        $this->persist($tag);
    }

    public function delete(Tag $tag): void
    {
        $this->remove($tag);
    }

    protected function hydrate(array $row): Tag
    {
        return new Tag(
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
