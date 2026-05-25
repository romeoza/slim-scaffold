<?php
declare(strict_types=1);

namespace Core\Query;

use Medoo\Medoo;

/**
 * Stateful per-query builder.
 *
 * Each call to SQLDatabase::store() returns a *new* instance of this class so
 * state (columns, where, values …) is scoped to exactly one query.  There is
 * no reset/init() trick; when the instance is discarded the state goes with it.
 */
final class QueryBuilder implements QueryBuilderInterface
{
    private array   $columns      = [];
    private array   $where        = [];
    private array   $joinDef      = [];
    private array   $insertValues = [];
    private array   $updateValues = [];
    private array   $exceptCond   = [];
    private array   $err          = [];
    private bool    $hasJoin      = false;
    private bool    $doExcept     = false;
    private bool    $doUpsert     = false;
    private string  $rawSql       = '';
    private string  $lastQuery    = '';

    public function __construct(
        private readonly Medoo  $medoo,
        private readonly string $table
    ) {}

    // ── Builder methods ───────────────────────────────────────────────────────

    public function choose(array $columns): static
    {
        $this->columns = $columns;
        return $this;
    }

    public function filter(array $where): static
    {
        $this->where = $this->castValues($where);
        return $this;
    }

    public function withJoin(array $join): static
    {
        $this->hasJoin = true;
        $this->joinDef = $join;
        return $this;
    }

    public function values(array $data): static
    {
        $this->insertValues = $this->castValues($data);
        return $this;
    }

    public function exceptIf(array $values): static
    {
        $this->doExcept   = true;
        $this->exceptCond = $this->castValues($values);
        return $this;
    }

    public function thenUpdate(array $values): static
    {
        $this->doUpsert     = true;
        $this->updateValues = $this->castValues($values);
        return $this;
    }

    public function set(array $values): static
    {
        $this->updateValues = $this->castValues($values);
        return $this;
    }

    public function identifiedBy(array $identifier): static
    {
        $this->where = $this->castValues($identifier);
        return $this;
    }

    public function raw(string $sql): static
    {
        $this->rawSql = $sql;
        return $this;
    }

    // ── Terminal methods ──────────────────────────────────────────────────────

    public function read(): array
    {
        $cols = empty($this->columns) ? '*' : $this->columns;

        try {
            if ($this->hasJoin && !empty($this->where)) {
                $data = $this->medoo->select($this->table, $this->joinDef, $cols, $this->where);
            } elseif ($this->hasJoin) {
                $data = $this->medoo->select($this->table, $this->joinDef, $cols);
            } elseif (!empty($this->where)) {
                $data = $this->medoo->select($this->table, $cols, $this->where);
            } else {
                $data = $this->medoo->select($this->table, $cols);
            }
        } catch (\PDOException $e) {
            $this->err = $e->errorInfo ?? [];
        }

        $this->logLast();
        return $data ?? [];
    }

    public function save(): bool
    {
        if (empty($this->insertValues)) {
            throw new \LogicException('QueryBuilder::save() requires a prior values() call.');
        }

        // Duplicate check — skip or upsert
        if ($this->doExcept && !empty($this->exceptCond)) {
            $exists = $this->existsCheck($this->exceptCond);

            if ($exists && !$this->doUpsert) {
                // skip insert — row already exists
                return false;
            }

            if ($exists && $this->doUpsert) {
                // upsert — update the existing row
                try {
                    $stmt = $this->medoo->update($this->table, $this->updateValues, $this->exceptCond);
                } catch (\PDOException $e) {
                    $this->err = $e->errorInfo ?? [];
                }
                $this->logLast();
                return isset($stmt) && $stmt->rowCount() > 0;
            }
        }

        // Plain insert
        try {
            $stmt = $this->medoo->insert($this->table, $this->insertValues);
        } catch (\PDOException $e) {
            $this->err = $e->errorInfo ?? [];
        }

        $this->logLast();
        return isset($stmt) && $stmt->rowCount() > 0;
    }

    public function update(): bool
    {
        if (empty($this->updateValues)) {
            throw new \LogicException('QueryBuilder::update() requires a prior set() call.');
        }
        if (empty($this->where)) {
            throw new \LogicException('QueryBuilder::update() requires a prior identifiedBy() call.');
        }

        try {
            $stmt = $this->medoo->update($this->table, $this->updateValues, $this->where);
        } catch (\PDOException $e) {
            $this->err = $e->errorInfo ?? [];
        }

        $this->logLast();
        return isset($stmt) && $stmt->rowCount() > 0;
    }

    public function delete(array $where): bool
    {
        try {
            $stmt = $this->medoo->delete($this->table, $where);
            $this->logLast();
            return isset($stmt) && $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            $this->err = $e->errorInfo ?? [];
            $this->logLast();
            return false;
        }
    }

    public function has(array $where): bool
    {
        try {
            $result = $this->medoo->has($this->table, $where);
        } catch (\PDOException $e) {
            $this->err = $e->errorInfo ?? [];
            $result    = false;
        }

        $this->logLast();
        return $result ?? false;
    }

    public function execute(): array
    {
        if (empty($this->rawSql)) {
            throw new \LogicException('QueryBuilder::execute() requires a prior raw() call.');
        }

        try {
            $data = $this->medoo->query($this->rawSql)->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            $this->err = $e->errorInfo ?? [];
        }

        $this->logLast();
        return $data ?? [];
    }

    // ── Diagnostics ───────────────────────────────────────────────────────────

    public function getQuery(): string
    {
        return $this->lastQuery;
    }

    public function getError(): string
    {
        return $this->err[2] ?? '';
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Direct existence check — bypasses the builder chain so save() can call
     * it without side effects on the current builder state.
     */
    private function existsCheck(array $where): bool
    {
        try {
            return (bool)$this->medoo->has($this->table, $where);
        } catch (\PDOException $e) {
            return false;
        }
    }

    /**
     * Capture the last executed SQL and any error from Medoo.
     * Called after every terminal operation.
     */
    private function logLast(): void
    {
        $this->lastQuery = (string)$this->medoo->last();

        if (!is_null($this->medoo->errorInfo)) {
            $this->err = $this->medoo->errorInfo;
        }

        if (defined('DEV_MODE') && DEV_MODE && !empty($this->err)) {
            throw new \RuntimeException(sprintf(
                "[QueryBuilder] SQL error: %s\nQuery: %s",
                $this->err[2] ?? 'unknown',
                $this->lastQuery
            ));
        }
    }

    /**
     * Cast float values to decimal strings so Medoo's quote() doesn't receive
     * a PHP float and throw a TypeError under PHP 8 strict typing.
     */
    private function castValues(array $data): array
    {
        return array_map(
            static fn($v) => is_float($v)
                ? rtrim(rtrim(number_format($v, 10, '.', ''), '0'), '.')
                : $v,
            $data
        );
    }
}
