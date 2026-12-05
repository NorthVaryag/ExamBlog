<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Domain\Category\Category;
use App\Domain\Tag\Tag;
use App\Domain\Category\CategoryMapperInterface;
use App\Http\View;
use App\Infrastructure\Slug\Slugger;
use App\Support\Config;
use App\Support\Session;
use DateTimeImmutable;

final class CategoryController extends AbstractTaxonomyController
{
    public function __construct(
        View $view,
        Config $config,
        Slugger $slugger,
        Session $session,
        private readonly CategoryMapperInterface $mapper,
    ) {
        parent::__construct($view, $config, $slugger, $session);
    }

    protected function base(): string
    {
        return '/admin/categories';
    }

    protected function singular(): string
    {
        return 'Категория';
    }

    protected function plural(): string
    {
        return 'Категории';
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
        return new Category(null, $name, $slug, $description, $metaTitle, $metaDescription, $now, $now);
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
