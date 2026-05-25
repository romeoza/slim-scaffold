<?php
declare(strict_types=1);

namespace App\Repository;

use Core\Domain\Repository;

/**
 * Demo repository — demonstrates the Repository + QueryBuilder pattern.
 *
 * Replace or remove this once you start building your own features.
 */
final class PostRepository extends Repository
{
    private const TABLE = 'posts';

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        return $this->db->store(self::TABLE)
            ->choose(['id', 'title', 'content', 'created_at'])
            ->read();
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(self::TABLE, ['id' => $id]);
    }

    public function create(string $title, string $content, int $userId): bool
    {
        return $this->db->store(self::TABLE)
            ->values([
                'user_id'    => $userId,
                'title'      => $title,
                'content'    => $content,
                'created_at' => date('Y-m-d H:i:s'),
            ])
            ->save();
    }

    public function delete(int $id): bool
    {
        return $this->db->store(self::TABLE)->delete(['id' => $id]);
    }
}
