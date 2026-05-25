<?php
declare(strict_types=1);

namespace App\Action\Auth;

use Core\Responder\ViewResponse;
use Delight\Auth\Auth;
use Delight\Auth\InvalidEmailException;
use Delight\Auth\InvalidPasswordException;
use Delight\Auth\TooManyRequestsException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class LoginAction
{
    public function __construct(
        private readonly ViewResponse $res,
        private readonly Auth         $auth,
    ) {}

    public function showForm(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        if ($this->auth->isLoggedIn()) {
            return $response->withHeader('Location', BASE_URL . '/')->withStatus(302);
        }

        return $this->res->view($response, 'auth/login.twig');
    }

    public function handleLogin(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        $body  = (array)$request->getParsedBody();
        $email = trim($body['email'] ?? '');
        $pass  = $body['password'] ?? '';

        try {
            $this->auth->login($email, $pass);
            return $response->withHeader('Location', BASE_URL . '/')->withStatus(302);
        } catch (InvalidEmailException | InvalidPasswordException) {
            return $this->res->viewData($response, 'auth/login.twig', [
                'error' => 'Invalid email or password.',
                'email' => $email,
            ]);
        } catch (TooManyRequestsException) {
            return $this->res->viewData($response, 'auth/login.twig', [
                'error' => 'Too many login attempts. Please try again later.',
                'email' => $email,
            ]);
        }
    }
}
