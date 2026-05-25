<?php
declare(strict_types=1);

namespace App\Action\Home;

use Core\Responder\ViewResponse;
use Delight\Auth\Auth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HomeAction
{
    public function __construct(
        private readonly ViewResponse $res,
        private readonly Auth         $auth,
    ) {}

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        return $this->res->viewData($response, 'home/index.twig', [
            'user' => [
                'id'       => $this->auth->getUserId(),
                'email'    => $this->auth->getEmail(),
                'username' => $this->auth->getUsername(),
            ],
        ]);
    }
}
