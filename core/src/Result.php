<?php
declare(strict_types=1);

namespace Core;

/**
 * Lightweight Result / Either type.
 *
 * Services and repositories return a Result instead of raw booleans so callers
 * always know *why* something failed, not just *that* it failed.
 *
 * Usage:
 *
 *   // In a service:
 *   return Result::fail('Slug is already taken.');
 *   return Result::ok($product);
 *
 *   // In an Action:
 *   $result = $this->productService->create($cmd);
 *   if ($result->isFail()) {
 *       return $this->res->withViewData($response, 'product/form.twig', [
 *           'errors' => $result->errors(),
 *       ]);
 *   }
 *   $createdId = $result->value['id'];
 */
final class Result
{
    private function __construct(
        public readonly bool              $ok,
        public readonly mixed             $value = null,
        private readonly string|array     $error = '',
    ) {}

    // ── Constructors ──────────────────────────────────────────────────────────

    /**
     * Successful result, optionally carrying a value (e.g. the created entity).
     */
    public static function ok(mixed $value = null): self
    {
        return new self(true, $value);
    }

    /**
     * Failed result.
     *
     * @param string|string[] $error  A single message or a list of messages.
     */
    public static function fail(string|array $error): self
    {
        return new self(false, error: $error);
    }

    // ── Predicates ────────────────────────────────────────────────────────────

    public function isOk(): bool
    {
        return $this->ok;
    }

    public function isFail(): bool
    {
        return !$this->ok;
    }

    // ── Error accessors ───────────────────────────────────────────────────────

    /**
     * Errors as a flat string array — ready to pass to a Twig template.
     * Returns [] on success.
     */
    public function errors(): array
    {
        if ($this->ok) {
            return [];
        }
        return is_array($this->error) ? $this->error : [$this->error];
    }

    /**
     * First error as a single string (for flash messages / JSON responses).
     * Returns '' on success.
     */
    public function errorMessage(): string
    {
        if ($this->ok) {
            return '';
        }
        return is_array($this->error)
            ? implode(' ', $this->error)
            : $this->error;
    }
}
