<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Bulk;

use Countable;

/**
 * Bulk Operation Result Value Object
 *
 * Immutable result object for bulk operations
 */
readonly class BulkResult implements Countable
{
    /**
     * @param array<int, array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}> $results
     * @param array<int, string> $errors
     */
    public function __construct(
        public int $total,
        public int $successful,
        public int $failed,
        public array $results,
        public array $errors
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->failed === 0;
    }

    public function hasFailures(): bool
    {
        return $this->failed > 0;
    }

    public function getSuccessRate(): float
    {
        if ($this->total === 0) {
            return 0.0;
        }

        return ($this->successful / $this->total) * 100;
    }

    /**
     * @return array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}|null
     */
    public function getFirstFailure(): ?array
    {
        return array_first($this->getFailedResults());
    }

    /**
     * Get the first result in the bulk operation (PHP 8.5+)
     *
     * @return array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}|null
     */
    public function getFirstResult(): ?array
    {
        return array_first($this->results);
    }

    /**
     * Get the last result in the bulk operation (PHP 8.5+)
     *
     * @return array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}|null
     */
    public function getLastResult(): ?array
    {
        return array_last($this->results);
    }

    /**
     * Get the first error message, or null if no errors (PHP 8.5+)
     */
    public function getFirstError(): ?string
    {
        return array_first($this->errors);
    }

    /**
     * Get the last error message, or null if no errors (PHP 8.5+)
     */
    public function getLastError(): ?string
    {
        return array_last($this->errors);
    }

    #[\Override]
    public function count(): int
    {
        return max(0, $this->total);
    }

    /**
     * @return array<int, array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}>
     */
    public function getFailedResults(): array
    {
        return $this->filterResults(false);
    }

    /**
     * @return array<int, array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}>
     */
    public function getSuccessfulResults(): array
    {
        return $this->filterResults(true);
    }

    /**
     * @return array<int, array{
     *     success: bool, chat_id: mixed, message_id: mixed|null,
     *     data: array<string, mixed>|null, error: string|null
     * }>
     */
    private function filterResults(bool $success): array
    {
        return array_filter(
            $this->results,
            fn(array $result): bool => (bool) $result['success'] === $success
        );
    }

    /**
     * @param array<int, array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}> $rawResults
     */
    public static function fromRawResults(array $rawResults): self
    {
        $successful = 0;
        $failed = 0;
        $errors = [];

        foreach ($rawResults as $result) {
            if ($result['success']) {
                $successful++;
            } else {
                $failed++;
                $errors[] = $result['error'] ?? 'Unknown error';
            }
        }

        return new self(
            total: count($rawResults),
            successful: $successful,
            failed: $failed,
            results: $rawResults,
            errors: $errors
        );
    }

    public static function empty(): self
    {
        return new self(
            total: 0,
            successful: 0,
            failed: 0,
            results: [],
            errors: []
        );
    }
}
