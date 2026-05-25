<?php
declare(strict_types=1);

use App\Lib\Helper;
use Slim\App;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/const.php';

// Load .env into PHP constants (BASE_URL, DB_NAME, DEV_MODE, etc.)
Helper::configDef(__DIR__ . '/../.env');

// Start session
session_start();

// Build PHP-DI container
$cBuilder = new \DI\ContainerBuilder();
$cBuilder->addDefinitions(__DIR__ . '/ioc.php');
$c = $cBuilder->build();

// Create Slim app
$app = $c->get(App::class);

// Set base path so Slim routes match the /public/ subdirectory URL
if (php_sapi_name() !== 'cli' && isset($_SERVER['SCRIPT_NAME'])) {
    $app->setBasePath(
        rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/')
    );
}

// Register routes
(require __DIR__ . '/../ui/routes/routes.php')($app);

// Register middleware
(require __DIR__ . '/middleware.php')($app);

// Tracy debugbar / error handler
if (DEV_MODE) {
    \Tracy\Debugger::enable(\Tracy\Debugger::DEVELOPMENT);
    \Tracy\Debugger::$strictMode = E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED;
} else {
    \Tracy\Debugger::enable(\Tracy\Debugger::PRODUCTION, __DIR__ . '/../logs/error');
}

return $app;
