<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\Config;
use App\Support\Logger;
use Laminas\Diactoros\Response\HtmlResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class ErrorHandler
{
    public function __construct(
        private readonly View $view,
        private readonly Config $config,
        private readonly Logger $logger,
    ) {
    }

    public function handle(Throwable $exception, ServerRequestInterface $request): ResponseInterface
    {
        $status = method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 500;

        if ($status < 400 || $status > 599) {
            $status = 500;
        }

        if ($status >= 500) {
            $this->logger->error($exception::class . ': ' . $exception->getMessage(), [
                'uri' => (string) $request->getUri(),
                'file' => $exception->getFile() . ':' . $exception->getLine(),
            ]);
        }

        $meta = [
            'title' => $status . ' — ' . $this->config->name,
            'description' => $this->config->name,
            'robots' => 'noindex',
        ];

        try {
            if ($status === 404) {
                return $this->view->render('public/404.html.twig', ['meta' => $meta], 404);
            }

            return $this->view->render('public/error.html.twig', [
                'meta' => $meta,
                'code' => $status,
                'title' => $this->title($status),
                'message' => $status < 500 ? $exception->getMessage() : '',
                'debug' => $this->config->debug ? (string) $exception : null,
            ], $status);
        } catch (Throwable) {
            return new HtmlResponse('<h1>' . $status . '</h1><p>' . $this->title($status) . '</p>', $status);
        }
    }

    private function title(int $status): string
    {
        return match ($status) {
            400 => 'Некорректный запрос',
            403 => 'Доступ запрещён',
            404 => 'Страница не найдена',
            405 => 'Метод не разрешён',
            default => 'Внутренняя ошибка сервера',
        };
    }
}
