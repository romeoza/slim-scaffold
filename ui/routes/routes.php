<?php
declare(strict_types=1);

use App\Action\Auth\LoginAction;
use App\Action\Auth\LogoutAction;
use App\Action\Home\HomeAction;
use App\Action\Post\CreatePostAction;
use App\Action\Post\DeletePostAction;
use App\Action\Post\ListPostsAction;
use App\Action\Setup\SetupAction;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {

    // ── First-run setup (disable after initial install) ───────────────────────
    $app->get('/setup',  [SetupAction::class, 'showForm'])->setName('setup');
    $app->post('/setup', [SetupAction::class, 'handle']);

    // ── Public auth routes ────────────────────────────────────────────────────
    $app->get('/auth/login',  [LoginAction::class, 'showForm'])->setName('auth.login');
    $app->post('/auth/login', [LoginAction::class, 'handleLogin']);
    $app->get('/auth/logout', LogoutAction::class)->setName('auth.logout');

    // ── Protected routes (require login) ──────────────────────────────────────
    $app->group('', function (RouteCollectorProxy $group): void {

        // Home / dashboard
        $group->get('/', HomeAction::class)->setName('home');

        // ── Demo: Posts ───────────────────────────────────────────────────────
        // Remove or replace this section once you start building your own features.
        $group->get('/posts',                     ListPostsAction::class)->setName('posts.index');
        $group->get('/posts/create',              [CreatePostAction::class, 'showForm'])->setName('posts.create');
        $group->post('/posts/create',             [CreatePostAction::class, 'handle']);
        $group->post('/posts/{id:[0-9]+}/delete', DeletePostAction::class)->setName('posts.delete');

        // Add your routes here…

    })->add(AuthMiddleware::class);
};
