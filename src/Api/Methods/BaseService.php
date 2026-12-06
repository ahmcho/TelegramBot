<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Api\Methods;

use AhmCho\Telegram\Api\ApiService;
use AhmCho\Telegram\Enums\ApiMethod;

/**
 * Base Service
 *
 * Shared constructor and API call forwarding for every feature service.
 * Services never talk to the HTTP layer directly; they go through ApiService.
 */
abstract class BaseService
{
    public function __construct(private readonly ApiService $apiService)
    {
    }

    /**
     * @param array<string, mixed> $params
     */
    protected function call(ApiMethod $method, array $params = []): mixed
    {
        return $this->apiService->call($method, $params);
    }

    protected function apiService(): ApiService
    {
        return $this->apiService;
    }
}
