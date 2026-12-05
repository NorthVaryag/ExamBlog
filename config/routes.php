<?php

declare(strict_types=1);

use App\Http\Controller\Admin\ArticleController as AdminArticleController;
use App\Http\Controller\Admin\AuthController;
use App\Http\Controller\Admin\CategoryController as AdminCategoryController;
use App\Http\Controller\Admin\TagController as AdminTagController;
use App\Http\Controller\ArticleController;
use App\Http\Controller\CategoryController;
use App\Http\Controller\HomeController;
use App\Http\Controller\SearchController;
use App\Http\Controller\SeoController;
use App\Http\Controller\TagController;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\CsrfMiddleware;
use League\Route\RouteGroup;
use League\Route\Router;
use Psr\Container\ContainerInterface;

return static function (Router $router, ContainerInterface $container): void {
    $router->map('GET', '/', [HomeController::class, 'index']);
    $router->map('GET', '/post/{slug:slug}', [ArticleController::class, 'show']);
    $router->map('GET', '/category/{slug:slug}', [CategoryController::class, 'show']);
    $router->map('GET', '/tag/{slug:slug}', [TagController::class, 'show']);
    $router->map('GET', '/search', [SearchController::class, 'index']);
    $router->map('GET', '/sitemap.xml', [SeoController::class, 'sitemap']);
    $router->map('GET', '/robots.txt', [SeoController::class, 'robots']);

    $csrf = $container->get(CsrfMiddleware::class);
    $auth = $container->get(AuthMiddleware::class);

    $router->group('/admin', static function (RouteGroup $group): void {
        $group->map('GET', '/login', [AuthController::class, 'showLogin']);
        $group->map('POST', '/login', [AuthController::class, 'login']);
    })->middleware($csrf);

    $router->group('/admin', static function (RouteGroup $group): void {
        $group->map('GET', '/', [AuthController::class, 'dashboard']);
        $group->map('POST', '/logout', [AuthController::class, 'logout']);

        $group->map('GET', '/articles', [AdminArticleController::class, 'index']);
        $group->map('GET', '/articles/create', [AdminArticleController::class, 'create']);
        $group->map('POST', '/articles', [AdminArticleController::class, 'store']);
        $group->map('GET', '/articles/{id:number}/edit', [AdminArticleController::class, 'edit']);
        $group->map('POST', '/articles/{id:number}', [AdminArticleController::class, 'update']);
        $group->map('POST', '/articles/{id:number}/delete', [AdminArticleController::class, 'destroy']);

        $group->map('GET', '/categories', [AdminCategoryController::class, 'index']);
        $group->map('GET', '/categories/create', [AdminCategoryController::class, 'create']);
        $group->map('POST', '/categories', [AdminCategoryController::class, 'store']);
        $group->map('GET', '/categories/{id:number}/edit', [AdminCategoryController::class, 'edit']);
        $group->map('POST', '/categories/{id:number}', [AdminCategoryController::class, 'update']);
        $group->map('POST', '/categories/{id:number}/delete', [AdminCategoryController::class, 'destroy']);

        $group->map('GET', '/tags', [AdminTagController::class, 'index']);
        $group->map('GET', '/tags/create', [AdminTagController::class, 'create']);
        $group->map('POST', '/tags', [AdminTagController::class, 'store']);
        $group->map('GET', '/tags/{id:number}/edit', [AdminTagController::class, 'edit']);
        $group->map('POST', '/tags/{id:number}', [AdminTagController::class, 'update']);
        $group->map('POST', '/tags/{id:number}/delete', [AdminTagController::class, 'destroy']);
    })->middleware($csrf)->middleware($auth);
};
