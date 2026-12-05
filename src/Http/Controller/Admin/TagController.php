<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Domain\Category\Category;
use App\Domain\Tag\Tag;
use App\Domain\Tag\TagMapperInterface;
use App\Http\View;
use App\Infrastructure\Slug\Slugger;
use App\Support\Config;
use App\Support\Session;
use DateTimeImmutable;

final class TagController extends AbstractTaxonomyController
{
    public function __construct(
        View $view,
        Config $config,
        Slugger $slugger,
        Session $session,
        private readonly TagMapperInterface $mapper,
    ) {
        parent::__construct($view, $config, $slugger, $session);
    }

    protected function base(): string
    {
        return '/admin/tags';
    }

    protected function singular(): string
    {
        return 'Тег';
    }

    protected function plural(): string
    {
        return 'Теги';
    }

    protected function all(): array
    {
        return $this->mapper->findAll();
    }

    protected function find(int $id): Category|Tag|null
    {
        return $this->mapper->findById($id);
    }

    protected function make(
        string $name,
        string $slug,
        ?string $description,
        ?string $metaTitle,
        ?string $metaDescription,
        DateTimeImmutable $now,
    ): Category|Tag {
        return new Tag(null, $name, $slug, $description, $metaTitle, $metaDescription, $now, $now);
    }

    protected function persist(Category|Tag $entity): void
    {
        $this->mapper->save($entity);
    }

    protected function remove(Category|Tag $entity): void
    {
        $this->mapper->delete($entity);
    }

    protected function slugTaken(string $slug, ?int $excludeId): bool
    {
        return $this->mapper->slugExists($slug, $excludeId);
    }
}
