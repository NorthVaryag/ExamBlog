<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Domain\Article\ArticleMapperInterface;
use App\Domain\Category\CategoryMapperInterface;
use App\Http\View;
use App\Support\Config;
use App\Support\Exception\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CategoryController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        private readonly ArticleMapperInterface $articles,
        private readonly CategoryMapperInterface $categorys,
    ) {
        parent::__construct($view, $config);
    }

    public function show(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $category = $this->categorys->findBySlug((string) ($args['slug'] ?? ''));

        if ($category === null) {
            throw new NotFoundException();
        }

        $basePath = '/category/' . $category->slug;
        $pagination = $this->paginate($request, $this->articles->countPublishedByCategory((int) $category->id), $basePath);
        $items = $this->articles->findPublishedByCategory((int) $category->id, $pagination->perPage, $pagination->offset);

        return $this->view->render('public/category.html.twig', [
            'category' => $category,
            'articles' => $items,
            'pagination' => $pagination,
            'meta' => $this->meta(
                $category->metaTitle ?: $category->name,
                $category->metaDescription ?: (string) $category->description,
                $pagination->url($pagination->page),
            ),
        ]);
    }
}
