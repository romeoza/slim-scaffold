<?php
declare(strict_types=1);

namespace App\Middleware;

use Delight\Auth\Auth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

/**
 * Redirect unauthenticated visitors to the login page.
 *
 * Apply to any route group that requires a logged-in user:
 *
 *   $app->group('', function (RouteCollectorProxy $group) {
 *       $group->get('/dashboard', DashboardAction::class);
 *   })->add(AuthMiddleware::class);
 */
final class AuthMiddleware
{
    public function __construct(private readonly Auth $auth) {}

    public function __invoke(
        ServerRequestInterface  $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        if (!$this->auth->isLoggedIn()) {
            return (new Response())
                ->withHeader('Location', BASE_URL . '/auth/login')
                ->withStatus(302);
        }

        return $handler->handle($request);
    }
}
