<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Domain\Article\ArticleMapperInterface;
use App\Http\View;
use App\Support\Config;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HomeController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        private readonly ArticleMapperInterface $articles,
    ) {
        parent::__construct($view, $config);
    }

    public function index(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $pagination = $this->paginate($request, $this->articles->countPublished(), '/');
        $items = $this->articles->findPublishedPaginated($pagination->perPage, $pagination->offset);

        return $this->view->render('public/home.html.twig', [
            'articles' => $items,
            'pagination' => $pagination,
            'meta' => $this->meta('', 'Последние статьи блога ' . $this->config->name, $pagination->url($pagination->page)),
        ]);
    }
}
