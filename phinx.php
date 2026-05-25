<?php

use Medoo\Medoo;

$app = require __DIR__ . '/config/boot.php';

$container = $app->getContainer();

$medoo = $container->get(Medoo::class);

return [
    'paths' => [
        'migrations' => '%%PHINX_CONFIG_DIR%%/db/migrations',
        'seeds'      => '%%PHINX_CONFIG_DIR%%/db/seeds',
    ],
    'environments' => [
        'default_environment' => 'app_env',
        'app_env' => [
            'name'       => DB_NAME,
            'connection' => $medoo->pdo,
        ],
    ],
];
