<?php
declare(strict_types=1);

namespace App\Support;

use JsonException;
use RuntimeException;
use InvalidArgumentException;

/**
 * Represents an HTTP response returned by ApiClient.
 *
 * JSON is decoded on demand, allowing callers to inspect the raw
 * response body even when the API does not return valid JSON.
 *
 * @package App\Support
 */
final class ApiResponse
{
    /**
     * @param array<string, array<int, string>> $headers
     */
    public function __construct(
        private int $status,
        private array $headers,
        private string $body,
        private string $effectiveUrl = '',
        private float $totalTime = 0.0
    ) {
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * Return all response headers.
     *
     * Header names are lowercase and values are arrays because
     * an HTTP response may contain multiple values for one header.
     *
     * @return array<string, array<int, string>>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * Retrieve one response header.
     */
    public function header(string $name, ?string $default = null): ?string
    {
        $values = $this->headers[strtolower($name)] ?? [];

        return $values === [] ? $default : $values[0];
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * Decode the response body as JSON.
     *
     * @throws JsonException
     */
    public function json(): mixed
    {
        if ($this->body === '') {
            return null;
        }

        return json_decode(
            $this->body,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /**
     * Decode JSON and return an array, or an empty array for non-array JSON.
     *
     * @return array<string|int, mixed>
     */
    public function toArray(): array
    {
        $decoded = $this->json();

        return is_array($decoded) ? $decoded : [];
    }

    public function effectiveUrl(): string
    {
        return $this->effectiveUrl;
    }

    public function totalTime(): float
    {
        return $this->totalTime;
    }

    public function ok(): bool
    {
        return $this->status === 200;
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function redirection(): bool
    {
        return $this->status >= 300 && $this->status < 400;
    }

    public function clientError(): bool
    {
        return $this->status >= 400 && $this->status < 500;
    }

    public function serverError(): bool
    {
        return $this->status >= 500 && $this->status < 600;
    }

    public function failed(): bool
    {
        return $this->clientError() || $this->serverError();
    }

    /**
     * Throw an exception when the response is not successful.
     *
     * @throws RuntimeException
     */
    public function throw(): static
    {
        if ($this->failed()) {
            throw new RuntimeException(
                sprintf(
                    'API returned HTTP %d: %s',
                    $this->status,
                    $this->body
                )
            );
        }

        return $this;
    }
}