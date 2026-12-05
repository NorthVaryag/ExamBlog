<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Http\View;
use App\Support\Config;
use App\Support\Exception\NotFoundException;
use App\Support\Pagination;
use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

abstract class AbstractController
{
    public function __construct(
        protected readonly View $view,
        protected readonly Config $config,
    ) {
    }

    protected function paginate(ServerRequestInterface $request, int $total, string $basePath, array $query = []): Pagination
    {
        $page = Pagination::parsePage($request->getQueryParams());
        $pagination = new Pagination($page, $this->config->perPage, $total, $basePath, $query);

        if ($page > $pagination->pages) {
            throw new NotFoundException();
        }

        return $pagination;
    }

    protected function meta(
        string $title,
        string $description = '',
        string $canonicalPath = '/',
        ?string $image = null,
        string $type = 'website',
        bool $noindex = false,
    ): array {
        $name = $this->config->name;

        return [
            'title' => $title === '' || $title === $name ? $name : $title . ' — ' . $name,
            'description' => $description !== '' ? $description : $name,
            'canonical' => $this->config->siteUrl($canonicalPath),
            'og_image' => $image !== null ? $this->config->siteUrl($image) : null,
            'og_type' => $type,
            'robots' => $noindex ? 'noindex, follow' : null,
        ];
    }

    protected function redirect(string $location, int $status = 302): ResponseInterface
    {
        return new RedirectResponse($location, $status);
    }

    protected function body(ServerRequestInterface $request): array
    {
        $body = $request->getParsedBody();

        return is_array($body) ? $body : [];
    }

    protected function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    protected function limit(string $text, int $length): string
    {
        return mb_strimwidth($text, 0, $length, '…', 'UTF-8');
    }
}
