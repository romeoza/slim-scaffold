<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Creates the five tables required by delight-im/auth.
 *
 * Source: https://github.com/delight-im/PHP-Auth/tree/master/Database
 */
final class CreateAuthTables extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS `users` (
                `id`           int(10) unsigned NOT NULL AUTO_INCREMENT,
                `email`        varchar(249) COLLATE utf8mb4_unicode_ci NOT NULL,
                `password`     varchar(255) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `username`     varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `status`       tinyint(2) unsigned NOT NULL DEFAULT 0,
                `roles_mask`   int(10) unsigned NOT NULL DEFAULT 0,
                `registered`   int(10) unsigned NOT NULL,
                `last_login`   int(10) unsigned DEFAULT NULL,
                `force_logout` mediumint(7) unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $this->execute("
            CREATE TABLE IF NOT EXISTS `users_confirmations` (
                `id`       int(10) unsigned NOT NULL AUTO_INCREMENT,
                `user_id`  int(10) unsigned NOT NULL,
                `email`    varchar(249) COLLATE utf8mb4_unicode_ci NOT NULL,
                `selector` varchar(24) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `token`    varchar(255) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `expires`  int(10) unsigned NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `selector` (`selector`),
                KEY `email_expires` (`email`,`expires`),
                KEY `user_id` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $this->execute("
            CREATE TABLE IF NOT EXISTS `users_remembered` (
                `id`       bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                `user`     int(10) unsigned NOT NULL,
                `selector` varchar(24) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `token`    varchar(255) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `expires`  int(10) unsigned NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `selector` (`selector`),
                KEY `user` (`user`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $this->execute("
            CREATE TABLE IF NOT EXISTS `users_resets` (
                `id`       bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                `user`     int(10) unsigned NOT NULL,
                `selector` varchar(24) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `token`    varchar(255) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `expires`  int(10) unsigned NOT NULL,
                `type`     tinyint(1) unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `selector` (`selector`),
                KEY `user_expires` (`user`,`expires`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $this->execute("
            CREATE TABLE IF NOT EXISTS `users_throttling` (
                `bucket`        varchar(44) CHARACTER SET latin1 COLLATE latin1_general_cs NOT NULL,
                `tokens`        float unsigned NOT NULL,
                `replenished_at` int(10) unsigned NOT NULL,
                `expires_at`    int(10) unsigned NOT NULL,
                PRIMARY KEY (`bucket`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS `users_throttling`');
        $this->execute('DROP TABLE IF EXISTS `users_resets`');
        $this->execute('DROP TABLE IF EXISTS `users_remembered`');
        $this->execute('DROP TABLE IF EXISTS `users_confirmations`');
        $this->execute('DROP TABLE IF EXISTS `users`');
    }
}
