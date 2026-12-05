<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Domain\Article\Article;
use App\Domain\Article\ArticleMapperInterface;
use App\Domain\Article\ArticleStatus;
use App\Domain\Category\CategoryMapperInterface;
use App\Domain\Tag\TagMapperInterface;
use App\Http\Controller\AbstractController;
use App\Http\Request\ArticleInput;
use App\Http\View;
use App\Service\ArticleService;
use App\Service\AuthService;
use App\Support\Config;
use App\Support\Exception\NotFoundException;
use App\Support\Session;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

final class ArticleController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        private readonly ArticleMapperInterface $articles,
        private readonly CategoryMapperInterface $categories,
        private readonly TagMapperInterface $tags,
        private readonly ArticleService $service,
        private readonly AuthService $auth,
        private readonly Session $session,
    ) {
        parent::__construct($view, $config);
    }

    public function index(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $params = $request->getQueryParams();
        $status = ArticleStatus::tryFrom(is_string($params['status'] ?? null) ? $params['status'] : '');
        $search = mb_substr(trim(is_string($params['q'] ?? null) ? $params['q'] : ''), 0, 100);

        $query = array_filter(
            ['status' => $status?->value, 'q' => $search],
            static fn (?string $value): bool => $value !== null && $value !== '',
        );

        $total = $this->articles->countForAdmin($status, $search);
        $pagination = $this->paginate($request, $total, '/admin/articles', $query);

        return $this->view->render('admin/articles/index.html.twig', [
            'articles' => $this->articles->findForAdmin($status, $search, $pagination->perPage, $pagination->offset),
            'pagination' => $pagination,
            'statuses' => $this->statuses(),
            'filter' => ['status' => $status?->value ?? '', 'q' => $search],
            'total' => $total,
            'meta' => $this->adminMeta('Статьи'),
        ]);
    }

    public function create(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        return $this->renderForm(null, $this->emptyForm(), [], 200);
    }

    public function store(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $input = ArticleInput::fromBody($this->body($request));
        $cover = $this->coverFile($request);
        $errors = $this->service->validate($input, $cover, null);

        if ($errors !== []) {
            return $this->renderForm(null, $input->toForm(), $errors, 422);
        }

        $article = $this->service->create($input, $cover, $this->auth->userId());
        $this->session->flash('success', 'Статья создана.');

        return $this->redirect('/admin/articles/' . $article->id . '/edit');
    }

    public function edit(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $article = $this->findOrFail($args);

        return $this->renderForm($article, $this->formFromArticle($article), [], 200);
    }

    public function update(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $article = $this->findOrFail($args);
        $input = ArticleInput::fromBody($this->body($request));
        $cover = $this->coverFile($request);
        $errors = $this->service->validate($input, $cover, $article->id);

        if ($errors !== []) {
            return $this->renderForm($article, $input->toForm(), $errors, 422);
        }

        $this->service->update($article, $input, $cover);
        $this->session->flash('success', 'Статья сохранена.');

        return $this->redirect('/admin/articles/' . $article->id . '/edit');
    }

    public function destroy(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $article = $this->findOrFail($args);
        $this->service->delete($article);
        $this->session->flash('success', 'Статья удалена.');

        return $this->redirect('/admin/articles');
    }

    private function findOrFail(array $args): Article
    {
        $article = $this->articles->findById((int) ($args['id'] ?? 0));

        if ($article === null) {
            throw new NotFoundException();
        }

        return $article;
    }

    private function coverFile(ServerRequestInterface $request): ?UploadedFileInterface
    {
        $file = $request->getUploadedFiles()['cover'] ?? null;

        if (!$file instanceof UploadedFileInterface || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }

    private function renderForm(?Article $article, array $form, array $errors, int $status): ResponseInterface
    {
        return $this->view->render('admin/articles/form.html.twig', [
            'article' => $article,
            'form' => $form,
            'errors' => $errors,
            'action' => $article === null ? '/admin/articles' : '/admin/articles/' . $article->id,
            'categories' => $this->categories->findAll(),
            'tags' => $this->tags->findAll(),
            'statuses' => $this->statuses(),
            'meta' => $this->adminMeta($article === null ? 'Новая статья' : 'Редактирование статьи'),
        ], $status);
    }

    private function statuses(): array
    {
        return array_map(
            static fn (ArticleStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            ArticleStatus::cases(),
        );
    }

    private function emptyForm(): array
    {
        return [
            'title' => '',
            'slug' => '',
            'excerpt' => '',
            'content' => '',
            'status' => ArticleStatus::Draft->value,
            'published_at' => '',
            'category_ids' => [],
            'tag_ids' => [],
            'new_tags' => '',
            'remove_cover' => false,
        ];
    }

    private function formFromArticle(Article $article): array
    {
        return [
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => (string) $article->excerpt,
            'content' => (string) $article->content,
            'status' => $article->status->value,
            'published_at' => $article->publishedAt?->format('Y-m-d\TH:i') ?? '',
            'category_ids' => $article->categoryIds(),
            'tag_ids' => $article->tagIds(),
            'new_tags' => '',
            'remove_cover' => false,
        ];
    }

    private function adminMeta(string $title): array
    {
        return ['title' => $title . ' — ' . $this->config->name, 'robots' => 'noindex, nofollow'];
    }
}
