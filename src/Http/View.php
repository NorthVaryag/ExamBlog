<?php

declare(strict_types=1);

namespace App\Http;

use Laminas\Diactoros\Response\HtmlResponse;
use Psr\Http\Message\ResponseInterface;
use Twig\Environment;

final class View
{
    public function __construct(private readonly Environment $twig)
    {
    }

    public function render(string $template, array $context = [], int $status = 200): ResponseInterface
    {
        return new HtmlResponse($this->twig->render($template, $context), $status);
    }
}
