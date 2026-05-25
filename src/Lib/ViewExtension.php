<?php
declare(strict_types=1);

namespace App\Lib;

use Core\Utils\FlashMessage;
use Delight\Auth\Auth;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Application-level Twig functions.
 *
 * Core functions (base_url, flash) are provided by Core\Responder\TwigViewExtension.
 * Add project-specific globals and helpers here.
 */
final class ViewExtension extends AbstractExtension
{
    public function __construct(private readonly Auth $auth) {}

    /**
     * Whether the current visitor is authenticated.
     */
    public function isLoggedIn(): bool
    {
        return $this->auth->isLoggedIn();
    }

    /**
     * Return basic info about the authenticated user, or null if not logged in.
     *
     * @return array{id: int|null, email: string|null, username: string|null}|null
     */
    public function currentUser(): ?array
    {
        if (!$this->auth->isLoggedIn()) {
            return null;
        }

        return [
            'id'       => $this->auth->getUserId(),
            'email'    => $this->auth->getEmail(),
            'username' => $this->auth->getUsername(),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('is_logged_in',  [$this, 'isLoggedIn']),
            new TwigFunction('current_user',  [$this, 'currentUser']),
        ];
    }
}
