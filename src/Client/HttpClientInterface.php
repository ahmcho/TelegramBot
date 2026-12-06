<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Client;

use AhmCho\Telegram\Enums\HttpMethod;
use AhmCho\Telegram\Exception\HttpClientException;

/**
 * Transport contract. CurlHttpClient is the only shipped implementation;
 * supply your own to route requests elsewhere (tests, proxies, queues).
 */
interface HttpClientInterface
{
    /**
     * Execute an HTTP request
     *
     * @param array<string, mixed> $params Request parameters
     * @return mixed The parsed `result` field (array, int, bool, string, ...)
     * @throws HttpClientException On transport or response-format failures
     * @throws \AhmCho\Telegram\Exception\ApiException When Telegram returns ok: false
     */
    public function request(HttpMethod $method, string $url, array $params = []): mixed;

    /**
     * Execute multiple requests concurrently, returning one row per request
     *
     * @param array<array<string, mixed>> $requestsArray
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     * @return array<int, array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}>
     */
    public function requestMulti(HttpMethod $method, string $url, array $requestsArray, array $options = []): array;

    /**
     * HTTP status code of the most recent request
     */
    public function getLastHttpCode(): int;
}
