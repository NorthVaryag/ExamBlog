<?php

declare(strict_types=1);

use App\Domain\Article\ArticleMapperInterface;
use App\Domain\Category\CategoryMapperInterface;
use App\Domain\Tag\TagMapperInterface;
use App\Domain\User\UserMapperInterface;
use App\Infrastructure\Persistence\PdoArticleMapper;
use App\Infrastructure\Persistence\PdoCategoryMapper;
use App\Infrastructure\Persistence\PdoTagMapper;
use App\Infrastructure\Persistence\PdoUserMapper;
use App\Support\Config;
use App\Twig\AppExtension;
use Dotenv\Dotenv;
use League\Container\Container;
use League\Container\ReflectionContainer;
use League\Route\Router;
use League\Route\Strategy\ApplicationStrategy;
use Psr\Container\ContainerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$root = dirname(__DIR__);

$dotenv = Dotenv::createImmutable($root);
$dotenv->safeLoad();
$dotenv->required(['APP_URL', 'DB_DRIVER', 'DB_HOST', 'DB_NAME', 'DB_USER'])->notEmpty();
$dotenv->required('DB_PASS');

$config = Config::fromArray(require __DIR__ . '/app.php');

date_default_timezone_set($config->timezone);
mb_internal_encoding('UTF-8');

if ($config->debug) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

$container = new Container();
$container->delegate(new ReflectionContainer(true));

$container->addShared(ContainerInterface::class, $container);
$container->addShared(Config::class, $config);

$container->addShared(PDO::class, static function (Config $config): PDO {
    $dsn = sprintf(
        '%s:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config->dbDriver,
        $config->dbHost,
        $config->dbPort,
        $config->dbName,
    );

    return new PDO($dsn, $config->dbUser, $config->dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
})->addArgument(Config::class);

$container->addShared(UserMapperInterface::class, PdoUserMapper::class)
    ->addArgument(PDO::class);

$container->addShared(CategoryMapperInterface::class, PdoCategoryMapper::class)
    ->addArgument(PDO::class);

$container->addShared(TagMapperInterface::class, PdoTagMapper::class)
    ->addArgument(PDO::class);

$container->addShared(ArticleMapperInterface::class, PdoArticleMapper::class)
    ->addArguments([PDO::class, CategoryMapperInterface::class, TagMapperInterface::class]);

$container->addShared(Environment::class, static function (Config $config, AppExtension $extension): Environment {
    $twig = new Environment(new FilesystemLoader($config->templatesPath), [
        'cache' => $config->isProduction() ? $config->cachePath . '/twig' : false,
        'debug' => $config->debug,
        'auto_reload' => $config->debug,
        'autoescape' => 'html',
        'strict_variables' => false,
    ]);

    $twig->addExtension($extension);

    return $twig;
})->addArguments([Config::class, AppExtension::class]);

$container->addShared(Router::class, static function (ContainerInterface $container): Router {
    $strategy = new ApplicationStrategy();
    $strategy->setContainer($container);

    $router = new Router();
    $router->setStrategy($strategy);

    (require __DIR__ . '/routes.php')($router, $container);

    return $router;
})->addArgument(ContainerInterface::class);

return $container;
