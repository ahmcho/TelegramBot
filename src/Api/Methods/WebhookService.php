<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Api\Methods;

use AhmCho\Telegram\Enums\ApiMethod;

/**
 * Webhook Service
 *
 * Handles all webhook-related Telegram API operations
 */
class WebhookService extends BaseService
{
    /**
     * @param array<string, mixed> $params
     */
    public function set(array $params): mixed
    {
        return $this->call(ApiMethod::SET_WEBHOOK, $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function getInfo(): array
    {
        return $this->call(ApiMethod::GET_WEBHOOK_INFO);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function delete(array $params = []): mixed
    {
        return $this->call(ApiMethod::DELETE_WEBHOOK, $params);
    }
}
