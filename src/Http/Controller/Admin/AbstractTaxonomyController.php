<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Domain\Category\Category;
use App\Domain\Tag\Tag;
use App\Http\Controller\AbstractController;
use App\Http\View;
use App\Infrastructure\Slug\Slugger;
use App\Support\Config;
use App\Support\Exception\NotFoundException;
use App\Support\Session;
use DateTimeImmutable;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

abstract class AbstractTaxonomyController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        protected readonly Slugger $slugger,
        protected readonly Session $session,
    ) {
        parent::__construct($view, $config);
    }

    abstract protected function base(): string;

    abstract protected function singular(): string;

    abstract protected function plural(): string;

    abstract protected function all(): array;

    abstract protected function find(int $id): Category|Tag|null;

    abstract protected function make(
        string $name,
        string $slug,
        ?string $description,
        ?string $metaTitle,
        ?string $metaDescription,
        DateTimeImmutable $now,
    ): Category|Tag;

    abstract protected function persist(Category|Tag $entity): void;

    abstract protected function remove(Category|Tag $entity): void;

    abstract protected function slugTaken(string $slug, ?int $excludeId): bool;

    public function index(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        return $this->view->render('admin/taxonomy/index.html.twig', $this->context([
            'items' => $this->all(),
            'meta' => $this->adminMeta($this->plural()),
        ]));
    }

    public function create(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        return $this->renderForm(null, $this->emptyForm(), [], 200);
    }

    public function store(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $form = $this->formFromBody($this->body($request));
        $errors = $this->validate($form, null);

        if ($errors !== []) {
            return $this->renderForm(null, $form, $errors, 422);
        }

        $entity = $this->make(
            $form['name'],
            $this->resolveSlug($form, null),
            $this->nullable($form['description']),
            $this->nullable($form['meta_title']),
            $this->nullable($form['meta_description']),
            new DateTimeImmutable(),
        );
        $this->persist($entity);
        $this->session->flash('success', $this->singular() . ' сохранена.');

        return $this->redirect($this->base());
    }

    public function edit(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $entity = $this->findOrFail($args);

        return $this->renderForm($entity, [
            'name' => $entity->name,
            'slug' => $entity->slug,
            'description' => (string) $entity->description,
            'meta_title' => (string) $entity->metaTitle,
            'meta_description' => (string) $entity->metaDescription,
        ], [], 200);
    }

    public function update(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $entity = $this->findOrFail($args);
        $form = $this->formFromBody($this->body($request));
        $errors = $this->validate($form, $entity->id);

        if ($errors !== []) {
            return $this->renderForm($entity, $form, $errors, 422);
        }

        $entity->name = $form['name'];
        $entity->slug = $this->resolveSlug($form, $entity->id);
        $entity->description = $this->nullable($form['description']);
        $entity->metaTitle = $this->nullable($form['meta_title']);
        $entity->metaDescription = $this->nullable($form['meta_description']);
        $this->persist($entity);
        $this->session->flash('success', 'Изменения сохранены.');

        return $this->redirect($this->base());
    }

    public function destroy(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $entity = $this->findOrFail($args);
        $this->remove($entity);
        $this->session->flash('success', 'Запись удалена. Статьи сохранены.');

        return $this->redirect($this->base());
    }

    private function findOrFail(array $args): Category|Tag
    {
        $entity = $this->find((int) ($args['id'] ?? 0));

        if ($entity === null) {
            throw new NotFoundException();
        }

        return $entity;
    }

    private function renderForm(Category|Tag|null $entity, array $form, array $errors, int $status): ResponseInterface
    {
        return $this->view->render('admin/taxonomy/form.html.twig', $this->context([
            'entity' => $entity,
            'form' => $form,
            'errors' => $errors,
            'action' => $entity === null ? $this->base() : $this->base() . '/' . $entity->id,
            'meta' => $this->adminMeta($entity === null ? 'Создание' : 'Редактирование'),
        ]), $status);
    }

    private function context(array $extra): array
    {
        return $extra + [
            'base' => $this->base(),
            'singular' => $this->singular(),
            'plural' => $this->plural(),
        ];
    }

    private function emptyForm(): array
    {
        return ['name' => '', 'slug' => '', 'description' => '', 'meta_title' => '', 'meta_description' => ''];
    }

    private function formFromBody(array $body): array
    {
        return [
            'name' => $this->text($body, 'name'),
            'slug' => $this->text($body, 'slug'),
            'description' => $this->text($body, 'description'),
            'meta_title' => $this->text($body, 'meta_title'),
            'meta_description' => $this->text($body, 'meta_description'),
        ];
    }

    private function validate(array $form, ?int $excludeId): array
    {
        $errors = [];

        if ($form['name'] === '') {
            $errors['name'] = 'Введите название.';
        } elseif (mb_strlen($form['name']) > 255) {
            $errors['name'] = 'Название не должно быть длиннее 255 символов.';
        }

        if ($form['slug'] !== '') {
            $slug = $this->slugger->slugify($form['slug']);

            if ($slug === '') {
                $errors['slug'] = 'Slug может содержать только латиницу, цифры и дефисы.';
            } elseif ($this->slugTaken($slug, $excludeId)) {
                $errors['slug'] = 'Такой slug уже используется.';
            }
        } elseif ($form['name'] !== '' && $this->slugger->slugify($form['name']) === '') {
            $errors['slug'] = 'Не удалось сформировать slug из названия — укажите его вручную.';
        }

        if (mb_strlen($form['meta_title']) > 255) {
            $errors['meta_title'] = 'Не длиннее 255 символов.';
        }

        if (mb_strlen($form['meta_description']) > 512) {
            $errors['meta_description'] = 'Не длиннее 512 символов.';
        }

        return $errors;
    }

    private function resolveSlug(array $form, ?int $excludeId): string
    {
        if ($form['slug'] !== '') {
            return $this->slugger->slugify($form['slug']);
        }

        return $this->slugger->unique(
            $this->slugger->slugify($form['name']),
            fn (string $slug): bool => $this->slugTaken($slug, $excludeId),
        );
    }

    private function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    private function adminMeta(string $title): array
    {
        return ['title' => $title . ' — ' . $this->config->name, 'robots' => 'noindex, nofollow'];
    }
}
