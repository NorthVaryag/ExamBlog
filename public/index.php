<?php

declare(strict_types=1);

use App\Http\ErrorHandler;
use App\Http\SecurityHeaders;
use App\Support\Session;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use League\Route\Router;

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

$container = require $root . '/config/container.php';

$container->get(Session::class)->start();

$request = ServerRequestFactory::fromGlobals();

try {
    $response = $container->get(Router::class)->dispatch($request);
} catch (Throwable $exception) {
    $response = $container->get(ErrorHandler::class)->handle($exception, $request);
}

(new SapiEmitter())->emit(SecurityHeaders::apply($response));
