<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Domain\Article\ArticleMapperInterface;
use App\Http\View;
use App\Support\Config;
use App\Support\Exception\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ArticleController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        private readonly ArticleMapperInterface $articles,
    ) {
        parent::__construct($view, $config);
    }

    public function show(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $article = $this->articles->findPublishedBySlug((string) ($args['slug'] ?? ''));

        if ($article === null) {
            throw new NotFoundException();
        }

        $description = $article->excerpt !== null && $article->excerpt !== ''
            ? $article->excerpt
            : strip_tags((string) $article->content);
        $description = $this->limit(trim(preg_replace('/\s+/u', ' ', $description) ?? ''), 200);

        return $this->view->render('public/article.html.twig', [
            'article' => $article,
            'related' => $this->articles->findOtherPublished((int) $article->id, 3),
            'meta' => $this->meta(
                $article->title,
                $description,
                '/post/' . $article->slug,
                $article->coverPath,
                'article',
            ),
        ]);
    }
}
