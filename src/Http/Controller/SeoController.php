<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Domain\Article\ArticleMapperInterface;
use App\Domain\Category\CategoryMapperInterface;
use App\Domain\Tag\TagMapperInterface;
use App\Http\View;
use App\Support\Config;
use DateTimeInterface;
use Laminas\Diactoros\Response\TextResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SeoController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        private readonly ArticleMapperInterface $articles,
        private readonly CategoryMapperInterface $categories,
        private readonly TagMapperInterface $tags,
    ) {
        parent::__construct($view, $config);
    }

    public function robots(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $body = "User-agent: *\nDisallow: /admin\nSitemap: " . $this->config->siteUrl('/sitemap.xml') . "\n";

        return new TextResponse($body, 200);
    }

    public function sitemap(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $entries = [['/', null]];

        foreach ($this->articles->findAllPublishedForSitemap() as $article) {
            $entries[] = ['/post/' . $article->slug, $article->updatedAt];
        }

        foreach ($this->categories->findAll() as $category) {
            $entries[] = ['/category/' . $category->slug, $category->updatedAt];
        }

        foreach ($this->tags->findAll() as $tag) {
            $entries[] = ['/tag/' . $tag->slug, $tag->updatedAt];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($entries as [$path, $date]) {
            $xml .= '  <url><loc>' . htmlspecialchars($this->config->siteUrl($path), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';

            if ($date instanceof DateTimeInterface) {
                $xml .= '<lastmod>' . $date->format('c') . '</lastmod>';
            }

            $xml .= "</url>\n";
        }

        $xml .= '</urlset>' . "\n";

        return new TextResponse($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
