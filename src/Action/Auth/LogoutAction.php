<?php
declare(strict_types=1);

namespace App\Action\Auth;

use Delight\Auth\Auth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class LogoutAction
{
    public function __construct(private readonly Auth $auth) {}

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        $this->auth->logout();
        return $response->withHeader('Location', BASE_URL . '/auth/login')->withStatus(302);
    }
}
