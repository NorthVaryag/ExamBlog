<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Http\Controller\AbstractController;
use App\Http\View;
use App\Service\AuthService;
use App\Support\Config;
use App\Support\Session;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController extends AbstractController
{
    public function __construct(
        View $view,
        Config $config,
        private readonly AuthService $auth,
        private readonly Session $session,
    ) {
        parent::__construct($view, $config);
    }

    public function showLogin(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        if ($this->auth->isAuthenticated()) {
            return $this->redirect('/admin/articles');
        }

        return $this->renderLogin('', null, 200);
    }

    public function login(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $body = $this->body($request);
        $email = $this->text($body, 'email');
        $password = is_string($body['password'] ?? null) ? $body['password'] : '';

        if ($email === '' || $password === '' || !$this->auth->attempt($email, $password)) {
            return $this->renderLogin($email, 'Неверный email или пароль.', 422);
        }

        return $this->redirect('/admin/articles');
    }

    public function logout(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $this->auth->logout();
        $this->session->flash('success', 'Вы вышли из админ-панели.');

        return $this->redirect('/admin/login');
    }

    public function dashboard(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        return $this->redirect('/admin/articles');
    }

    private function renderLogin(string $email, ?string $error, int $status): ResponseInterface
    {
        return $this->view->render('admin/login.html.twig', [
            'email' => $email,
            'error' => $error,
            'meta' => ['title' => 'Вход — ' . $this->config->name, 'robots' => 'noindex, nofollow'],
        ], $status);
    }
}
