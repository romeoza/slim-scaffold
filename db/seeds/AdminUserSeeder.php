<?php
declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

/**
 * Creates the initial admin account via delight-im/auth.
 *
 * Run with: vendor/bin/phinx seed:run -s AdminUserSeeder
 *
 * Alternatively, visit /setup in your browser to create the first user
 * through the web interface.
 */
class AdminUserSeeder extends AbstractSeed
{
    public function run(): void
    {
        // Bootstrap the app to get the Auth instance
        $app  = require __DIR__ . '/../../config/boot.php';
        $auth = $app->getContainer()->get(\Delight\Auth\Auth::class);

        $email    = 'admin@example.com';
        $password = 'Password@123';
        $username = 'Admin';

        try {
            // null as the fourth argument = skip email verification (immediately confirmed)
            $userId = $auth->register($email, $password, $username, null);
            echo "Admin user created (ID: {$userId})\n";
            echo "  Email:    {$email}\n";
            echo "  Password: {$password}\n";
            echo "  ** Change this password after first login! **\n";
        } catch (\Delight\Auth\UserAlreadyExistsException $e) {
            echo "Admin user already exists — skipping.\n";
        }
    }
}
