<?php
declare(strict_types=1);

namespace App\Action\Setup;

use Core\Responder\ViewResponse;
use Delight\Auth\Auth;
use Delight\Auth\UserAlreadyExistsException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * First-run setup wizard.
 *
 * Creates the initial admin account via delight-im/auth.
 * Disable or remove this route after the first user is created.
 */
final class SetupAction
{
    public function __construct(
        private readonly ViewResponse $res,
        private readonly Auth         $auth,
    ) {}

    public function showForm(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        return $this->res->view($response, 'setup/index.twig');
    }

    public function handle(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        $body  = (array)$request->getParsedBody();
        $email = trim($body['email'] ?? '');
        $pass  = $body['password'] ?? '';
        $name  = trim($body['name'] ?? 'Admin');

        if (empty($email) || empty($pass)) {
            return $this->res->viewData($response, 'setup/index.twig', [
                'error' => 'Email and password are required.',
            ]);
        }

        try {
            // null = skip email verification; user is immediately confirmed
            $this->auth->register($email, $pass, $name, null);

            return $this->res->redirect($response, BASE_URL . '/auth/login', [
                'success' => "Admin account created. You can now log in with {$email}.",
            ]);
        } catch (UserAlreadyExistsException) {
            return $this->res->viewData($response, 'setup/index.twig', [
                'error' => 'That email address is already registered.',
            ]);
        } catch (\Throwable $e) {
            return $this->res->viewData($response, 'setup/index.twig', [
                'error' => 'Setup failed: ' . $e->getMessage(),
            ]);
        }
    }
}
