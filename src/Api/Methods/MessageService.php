<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Api\Methods;

use AhmCho\Telegram\Api\ApiService;
use AhmCho\Telegram\Bulk\BulkOperationManager;
use AhmCho\Telegram\Bulk\BulkResult;
use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Traits\MarkdownV2EscapeTrait;

/**
 * Message sending with MarkdownV2 auto-escaping and bulk fan-out.
 *
 * Every method here escapes `text` / `caption` when parse_mode is MarkdownV2.
 * For already-escaped text, or any other method (delete, forward, ...), call
 * $bot->api()->call() directly.
 */
final class MessageService extends BaseService
{
    use MarkdownV2EscapeTrait;

    public function __construct(
        ApiService $apiService,
        private readonly BulkOperationManager $bulk
    ) {
        parent::__construct($apiService);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function send(array $params): array
    {
        return $this->call(ApiMethod::SEND_MESSAGE, $this->escapeForMarkdownV2($params));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function editText(array $params): array
    {
        return $this->call(ApiMethod::EDIT_MESSAGE_TEXT, $this->escapeForMarkdownV2($params));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function editCaption(array $params): array
    {
        return $this->call(ApiMethod::EDIT_MESSAGE_CAPTION, $this->escapeForMarkdownV2($params));
    }

    /**
     * Send many differently-shaped messages concurrently
     *
     * @param array<int, array<string, mixed>> $messagesArray
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function sendBulk(array $messagesArray, array $options = []): BulkResult
    {
        return $this->bulk->sendBulk(
            ApiMethod::SEND_MESSAGE,
            array_map($this->escapeForMarkdownV2(...), $messagesArray),
            $options
        );
    }

    /**
     * Bulk send without escaping, for messages already MarkdownV2-escaped.
     * Fan-out has no api() equivalent, so it lives here.
     *
     * @param array<int, array<string, mixed>> $messagesArray
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function sendBulkRaw(array $messagesArray, array $options = []): BulkResult
    {
        return $this->bulk->sendBulk(ApiMethod::SEND_MESSAGE, $messagesArray, $options);
    }

    /**
     * Send the same message to many chats concurrently, escaping the text once
     *
     * @param array<int, int|string> $chatIds
     * @param array<string, mixed> $commonParams
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function broadcast(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult
    {
        $params = $this->escapeForMarkdownV2([...$commonParams, 'text' => $text]);

        return $this->bulk->broadcast(ApiMethod::SEND_MESSAGE, $chatIds, $params, $options);
    }

    /**
     * Broadcast without escaping, for text already MarkdownV2-escaped
     *
     * @param array<int, int|string> $chatIds
     * @param array<string, mixed> $commonParams
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function broadcastRaw(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult
    {
        return $this->bulk->broadcast(ApiMethod::SEND_MESSAGE, $chatIds, [...$commonParams, 'text' => $text], $options);
    }
}
