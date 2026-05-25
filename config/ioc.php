<?php
declare(strict_types=1);

use App\Lib\ViewExtension;
use App\Middleware\AuthMiddleware;
use Core\Adapters\DataStore;
use Core\Backend\SQLDatabase;
use Core\Event\EventDispatcher;
use Core\Event\ListenerProvider;
use Delight\Auth\Auth;
use Medoo\Medoo;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Slim\App;
use Slim\Middleware\ErrorMiddleware;
use Slim\Views\Twig;

return [

    // ── Slim app ──────────────────────────────────────────────────────────────

    App::class => function (ContainerInterface $c) {
        \Slim\Factory\AppFactory::setContainer($c);
        return \Slim\Factory\AppFactory::create();
    },

    ResponseFactoryInterface::class => function (ContainerInterface $c) {
        return $c->get(App::class)->getResponseFactory();
    },

    // ── View layer ────────────────────────────────────────────────────────────

    Twig::class => function (ContainerInterface $c) {
        $twig = Twig::create(__DIR__ . '/../ui', ['debug' => DEV_MODE]);
        $twig->addExtension(new \Core\Responder\TwigViewExtension());
        $twig->addExtension($c->get(ViewExtension::class));
        if (DEV_MODE) {
            $twig->addExtension(new \Twig\Extension\DebugExtension());
        }
        return $twig;
    },

    // ── Database ──────────────────────────────────────────────────────────────

    Medoo::class => function () {
        return new Medoo([
            'database_type' => DB_DRIVER,
            'database_name' => DB_NAME,
            'server'        => DB_HOST,
            'username'      => DB_USER,
            'password'      => DB_PASS,
            'charset'       => 'utf8mb4',
        ]);
    },

    DataStore::class => function (ContainerInterface $c) {
        return new SQLDatabase($c->get(Medoo::class));
    },

    // ── Authentication (delight-im/auth) ──────────────────────────────────────

    Auth::class => function (ContainerInterface $c) {
        return new Auth($c->get(Medoo::class)->pdo);
    },

    // ── Event system (PSR-14) ─────────────────────────────────────────────────
    //
    // Register listeners here as your project grows:
    //   $provider->listen(MyEvent::class, new MyListener(...));

    ListenerProvider::class => function (ContainerInterface $c) {
        $provider = new ListenerProvider();
        // Add your listeners here
        return $provider;
    },

    EventDispatcher::class => function (ContainerInterface $c) {
        return new EventDispatcher($c->get(ListenerProvider::class));
    },

    // ── Middleware ────────────────────────────────────────────────────────────

    AuthMiddleware::class => function (ContainerInterface $c) {
        return new AuthMiddleware($c->get(Auth::class));
    },

    ErrorMiddleware::class => function (ContainerInterface $c) {
        $app      = $c->get(App::class);
        $settings = $c->get('settings')['error'];

        return new ErrorMiddleware(
            $app->getCallableResolver(),
            $app->getResponseFactory(),
            (bool)$settings['display_error_details'],
            (bool)$settings['log_errors'],
            (bool)$settings['log_error_details']
        );
    },

    // ── Misc ──────────────────────────────────────────────────────────────────

    'settings' => fn() => require __DIR__ . '/settings.php',
];
