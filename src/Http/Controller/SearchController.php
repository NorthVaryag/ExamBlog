<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Domain\Article\ArticleMapperInterface;
use App\Http\View;
use App\Support\Config;
use App\Support\Exception\BadRequestException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SearchController extends AbstractController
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
        $params = $request->getQueryParams();
        $raw = $params['q'] ?? '';

        if (!is_string($raw)) {
            throw new BadRequestException('Некорректный поисковый запрос.');
        }

        $query = mb_substr(trim($raw), 0, 100);
        $meta = $this->meta('Поиск', 'Поиск по блогу', '/search', null, 'website', true);

        if ($query === '') {
            return $this->view->render('public/search.html.twig', [
                'query' => '',
                'articles' => [],
                'total' => 0,
                'pagination' => null,
                'meta' => $meta,
            ]);
        }

        $total = $this->articles->countSearchPublished($query);
        $pagination = $this->paginate($request, $total, '/search', ['q' => $query]);
        $items = $this->articles->searchPublished($query, $pagination->perPage, $pagination->offset);

        return $this->view->render('public/search.html.twig', [
            'query' => $query,
            'articles' => $items,
            'total' => $total,
            'pagination' => $pagination,
            'meta' => $meta,
        ]);
    }
}
