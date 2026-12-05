<?php

declare(strict_types=1);

namespace App\Twig;

use App\Domain\Article\Article;
use App\Domain\Category\CategoryMapperInterface;
use App\Service\AuthService;
use App\Support\Config;
use App\Support\Csrf;
use App\Support\Session;
use Psr\Container\ContainerInterface;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class AppExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Csrf $csrf,
        private readonly Session $session,
        private readonly ContainerInterface $container,
    ) {
    }

    public function getGlobals(): array
    {
        return [
            'site' => [
                'name' => $this->config->name,
                'url' => $this->config->url,
            ],
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('csrf_field', $this->csrfField(...), ['is_safe' => ['html']]),
            new TwigFunction('csrf_token', $this->csrf->token(...)),
            new TwigFunction('flashes', $this->session->pullFlashes(...)),
            new TwigFunction('nav_categories', $this->navCategories(...)),
            new TwigFunction('admin_name', $this->adminName(...)),
            new TwigFunction('summary', $this->summary(...)),
            new TwigFunction('abs_url', $this->config->siteUrl(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('paragraphs', $this->paragraphs(...), ['is_safe' => ['html']]),
            new TwigFilter('highlight', $this->highlight(...), ['is_safe' => ['html']]),
        ];
    }

    public function csrfField(): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            Csrf::FIELD,
            htmlspecialchars($this->csrf->token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        );
    }

    public function navCategories(): array
    {
        try {
            return $this->container->get(CategoryMapperInterface::class)->findAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function adminName(): string
    {
        try {
            return $this->container->get(AuthService::class)->user()?->name ?? '';
        } catch (\Throwable) {
            return '';
        }
    }

    public function summary(Article $article, int $length = 240): string
    {
        $text = $article->excerpt !== null && $article->excerpt !== ''
            ? $article->excerpt
            : strip_tags((string) $article->content);

        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return mb_strimwidth($text, 0, $length, '…', 'UTF-8');
    }

    public function paragraphs(?string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));

        if ($text === '') {
            return '';
        }

        $blocks = preg_split('/\n{2,}/', $text) ?: [];

        return implode("\n", array_map(
            static fn (string $block): string => '<p>'
                . nl2br(htmlspecialchars($block, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false)
                . '</p>',
            $blocks,
        ));
    }

    public function highlight(?string $text, string $query = ''): string
    {
        $escaped = htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $query = trim($query);

        if ($query === '') {
            return $escaped;
        }

        $needle = htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return preg_replace('/' . preg_quote($needle, '/') . '/iu', '<mark>$0</mark>', $escaped) ?? $escaped;
    }
}
