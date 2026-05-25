<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Demo feature — posts table.
 *
 * Remove this migration once you start building your own features.
 */
final class CreatePosts extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS `posts` (
                `id`         int(10) unsigned NOT NULL AUTO_INCREMENT,
                `user_id`    int(10) unsigned NOT NULL,
                `title`      varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
                `content`    text COLLATE utf8mb4_unicode_ci NOT NULL,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `user_id` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS `posts`');
    }
}
