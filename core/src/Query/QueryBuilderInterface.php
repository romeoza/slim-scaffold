<?php
declare(strict_types=1);

namespace Core\Query;

/**
 * Contract for the per-query fluent builder returned by DataStore::store().
 *
 * Every call to DataStore::store() produces a fresh QueryBuilder instance so
 * state from one query can never leak into the next.
 */
interface QueryBuilderInterface
{
    /** SELECT columns to return (defaults to * when omitted). */
    public function choose(array $columns): static;

    /** WHERE clause — key/value pairs or Medoo condition syntax. */
    public function filter(array $where): static;

    /** JOIN clause in Medoo array format. */
    public function withJoin(array $join): static;

    /** Row data for INSERT. */
    public function values(array $data): static;

    /** Skip insert when these key/value pairs already exist. */
    public function exceptIf(array $values): static;

    /** Combined with exceptIf(): UPDATE instead of skip when duplicate found. */
    public function thenUpdate(array $values): static;

    /** Column/value pairs for UPDATE. */
    public function set(array $values): static;

    /** WHERE clause used by update() — identifies the row(s) to change. */
    public function identifiedBy(array $identifier): static;

    /** Override with a raw SQL string; call execute() to run it. */
    public function raw(string $sql): static;

    // ── Terminals ────────────────────────────────────────────────────────────

    /** Execute SELECT and return all matching rows. */
    public function read(): array;

    /** Execute INSERT (with optional duplicate / upsert logic). */
    public function save(): bool;

    /** Execute UPDATE. Requires prior set() and identifiedBy() calls. */
    public function update(): bool;

    /** Execute DELETE for the given WHERE clause. */
    public function delete(array $where): bool;

    /** Return true if any row matches the given WHERE clause. */
    public function has(array $where): bool;

    /** Execute the raw SQL set via raw() and return all rows. */
    public function execute(): array;

    // ── Diagnostics ───────────────────────────────────────────────────────────

    /** Last SQL string executed (populated after any terminal call). */
    public function getQuery(): string;

    /** Last PDO error message, or empty string on success. */
    public function getError(): string;
}
