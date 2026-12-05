<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Domain\Article\ArticleMapperInterface;
use App\Domain\Tag\TagMapperInterface;
use App\Http\View;
use App\Support\Config;
use App\Support\Exception\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class TagController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        private readonly ArticleMapperInterface $articles,
        private readonly TagMapperInterface $tags,
    ) {
        parent::__construct($view, $config);
    }

    public function show(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $tag = $this->tags->findBySlug((string) ($args['slug'] ?? ''));

        if ($tag === null) {
            throw new NotFoundException();
        }

        $basePath = '/tag/' . $tag->slug;
        $pagination = $this->paginate($request, $this->articles->countPublishedByTag((int) $tag->id), $basePath);
        $items = $this->articles->findPublishedByTag((int) $tag->id, $pagination->perPage, $pagination->offset);

        return $this->view->render('public/tag.html.twig', [
            'tag' => $tag,
            'articles' => $items,
            'pagination' => $pagination,
            'meta' => $this->meta(
                $tag->metaTitle ?: $tag->name,
                $tag->metaDescription ?: (string) $tag->description,
                $pagination->url($pagination->page),
            ),
        ]);
    }
}
