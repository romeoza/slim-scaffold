<?php
declare(strict_types=1);

namespace Core\Backend;

use Core\Adapters\DataStore;
use Core\Query\QueryBuilder;
use Core\Query\QueryBuilderInterface;
use Medoo\Medoo;

/**
 * Concrete DataStore adapter backed by Medoo / MySQL.
 *
 * This class is intentionally minimal: its only job is to act as a factory
 * that creates a fresh, isolated QueryBuilder for each query.  All stateful
 * chaining (filter, choose, values, …) happens inside QueryBuilder so there
 * is no shared mutable state that could leak between calls.
 *
 * To swap storage engines, implement DataStore and rebind in ioc.php.
 */
final class SQLDatabase implements DataStore
{
    public function __construct(private readonly Medoo $medoo) {}

    /**
     * Return a new QueryBuilder scoped to the given table.
     * Every call produces an independent instance — no reset needed.
     */
    public function store(string $table): QueryBuilderInterface
    {
        return new QueryBuilder($this->medoo, $table);
    }
}
