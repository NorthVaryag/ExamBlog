<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\View;
use App\Support\Csrf;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Csrf $csrf,
        private readonly View $view,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $handler->handle($request);
        }

        $body = $request->getParsedBody();
        $token = is_array($body) ? ($body[Csrf::FIELD] ?? null) : null;

        if ($token === null) {
            $header = $request->getHeaderLine('X-CSRF-Token');
            $token = $header !== '' ? $header : null;
        }

        if (!$this->csrf->isValid(is_string($token) ? $token : null)) {
            return $this->view->render('public/error.html.twig', [
                'meta' => ['title' => '403', 'robots' => 'noindex'],
                'code' => 403,
                'title' => 'Доступ запрещён',
                'message' => 'Недействительный CSRF-токен. Обновите страницу и повторите действие.',
                'debug' => null,
            ], 403);
        }

        return $handler->handle($request);
    }
}
