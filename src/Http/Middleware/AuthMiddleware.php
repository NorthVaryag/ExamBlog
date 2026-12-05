<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Service\AuthService;
use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->auth->isAuthenticated()) {
            return new RedirectResponse('/admin/login', 302);
        }

        return $handler->handle($request)->withHeader('Cache-Control', 'no-store');
    }
}
