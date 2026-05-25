<?php
declare(strict_types=1);

// Timezone
date_default_timezone_set('UTC');

// Error reporting
if (defined('DEV_MODE') && DEV_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

return [
    'root' => dirname(__DIR__),

    'error' => [
        'display_error_details' => defined('DEV_MODE') && DEV_MODE,
        'log_errors'            => true,
        'log_error_details'     => true,
    ],
];
