<?php
declare(strict_types=1);

namespace Core\Domain;

use Core\Adapters\DataStore;

/**
 * Abstract base for all feature repositories.
 *
 * Concrete repositories extend this class and receive a DataStore via
 * constructor injection.  The helper methods below cover the most common
 * single-table read patterns so subclasses stay DRY; anything more complex
 * (joins, aggregates, raw SQL) should be written directly in the subclass
 * using $this->db->store(…)->…
 */
abstract class Repository
{
    protected DataStore $db;

    public function __construct(DataStore $store)
    {
        $this->db = $store;
    }

    // ── Convenience helpers (single-table reads only) ─────────────────────────

    /** SELECT * FROM $table */
    protected function fetch(string $table): array
    {
        return $this->db->store($table)->read();
    }

    /** SELECT * FROM $table WHERE $where */
    protected function fetchWhere(string $table, array $where): array
    {
        return $this->db->store($table)->filter($where)->read();
    }

    /** SELECT $columns FROM $table */
    protected function fetchColumns(string $table, array $columns): array
    {
        return $this->db->store($table)->choose($columns)->read();
    }

    /** SELECT $columns FROM $table WHERE $where */
    protected function fetchColumnsWhere(string $table, array $columns, array $where): array
    {
        return $this->db->store($table)->choose($columns)->filter($where)->read();
    }

    /**
     * Return first matching row or null if no row found.
     * Use this for single-record lookups (findById, findByEmail, …) so
     * callers can distinguish "not found" (null) from "found empty row" ([]).
     */
    protected function fetchOne(string $table, array $where): ?array
    {
        $rows = $this->db->store($table)->filter($where)->read();
        return $rows[0] ?? null;
    }
}
