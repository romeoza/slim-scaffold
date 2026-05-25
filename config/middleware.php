<?php
declare(strict_types=1);

use Slim\Views\Twig;

return function (\Slim\App $app): void {
    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();
    $app->add(\Slim\Views\TwigMiddleware::createFromContainer($app, Twig::class));
};
