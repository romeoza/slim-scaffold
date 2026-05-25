<?php
declare(strict_types=1);

namespace Core\Adapters;

use Core\Query\QueryBuilderInterface;

/**
 * Port for all database access.
 *
 * Repositories depend on this interface — not on Medoo, SQLDatabase, or any
 * other concrete class.  Swap the bound implementation in ioc.php to change
 * the underlying storage technology without touching a single repository.
 *
 * Usage:
 *   $this->db->store('products')->filter(['is_active' => 1])->read();
 *   $this->db->store('')->raw('SELECT …')->execute();
 */
interface DataStore
{
    /**
     * Begin building a query against the given table.
     * Returns a fresh, isolated QueryBuilder for every call so state from
     * one query never bleeds into the next.
     *
     * Pass an empty string when using raw() + execute() without a table name.
     */
    public function store(string $table): QueryBuilderInterface;
}
