<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Bot\Traits;

use AhmCho\Telegram\Bulk\BulkResult;
use AhmCho\Telegram\Enums\ApiMethod;

/**
 * Text, location, venue, contact, poll and dice sends, plus bulk fan-out.
 *
 * Used by TelegramBot. Requires the using class to provide $apiService,
 * $bulk and escapeForMarkdownV2().
 */
trait SendsMessages
{
    /**
     * Send a text message. `text` is MarkdownV2-escaped when parse_mode is MarkdownV2.
     *
     * @param array<string, mixed> $options Other sendMessage parameters (parse_mode, reply_markup, ...)
     * @return array<string, mixed>
     */
    public function sendMessage(int|string $chatId, string $text, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendMessage,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'text' => $text]),
        );
    }

    /**
     * @param array<string, mixed> $options Other sendLocation parameters
     * @return array<string, mixed>
     */
    public function sendLocation(int|string $chatId, float $latitude, float $longitude, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendLocation,
            [...$options, 'chat_id' => $chatId, 'latitude' => $latitude, 'longitude' => $longitude],
        );
    }

    /**
     * @param array<string, mixed> $options Other sendVenue parameters
     * @return array<string, mixed>
     */
    public function sendVenue(
        int|string $chatId,
        float $latitude,
        float $longitude,
        string $title,
        string $address,
        array $options = [],
    ): array {
        return $this->apiService->call(ApiMethod::SendVenue, [
            ...$options,
            'chat_id' => $chatId,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'title' => $title,
            'address' => $address,
        ]);
    }

    /**
     * @param array<string, mixed> $options Other sendContact parameters
     * @return array<string, mixed>
     */
    public function sendContact(
        int|string $chatId,
        string $phoneNumber,
        string $firstName,
        array $options = [],
    ): array {
        return $this->apiService->call(ApiMethod::SendContact, [
            ...$options,
            'chat_id' => $chatId,
            'phone_number' => $phoneNumber,
            'first_name' => $firstName,
        ]);
    }

    /**
     * @param array<int, array<string, mixed>|string> $pollOptions Poll answers, sent as the `options` parameter
     * @param array<string, mixed> $options Other sendPoll parameters
     * @return array<string, mixed>
     */
    public function sendPoll(int|string $chatId, string $question, array $pollOptions, array $options = []): array
    {
        return $this->apiService->call(ApiMethod::SendPoll, [
            ...$options,
            'chat_id' => $chatId,
            'question' => $question,
            'options' => $pollOptions,
        ]);
    }

    /**
     * @param array<string, mixed> $options Other sendDice parameters (emoji, ...)
     * @return array<string, mixed>
     */
    public function sendDice(int|string $chatId, array $options = []): array
    {
        return $this->apiService->call(ApiMethod::SendDice, [...$options, 'chat_id' => $chatId]);
    }

    /**
     * Send many differently-shaped messages concurrently. `text` / `caption`
     * are escaped when parse_mode is MarkdownV2.
     *
     * @param array<int, array<string, mixed>> $messages Each item is a full sendMessage params array
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function sendBulk(array $messages, array $options = []): BulkResult
    {
        return $this->bulk->sendBulk(
            ApiMethod::SendMessage,
            array_map($this->escapeForMarkdownV2(...), $messages),
            $options,
        );
    }

    /**
     * Bulk send without escaping, for messages already MarkdownV2-escaped
     *
     * @param array<int, array<string, mixed>> $messages
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function sendBulkRaw(array $messages, array $options = []): BulkResult
    {
        return $this->bulk->sendBulk(ApiMethod::SendMessage, $messages, $options);
    }

    /**
     * Send the same text to many chats concurrently, escaping the text once
     *
     * @param array<int, int|string> $chatIds
     * @param array<string, mixed> $commonParams Shared sendMessage parameters (parse_mode, ...)
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function broadcast(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult
    {
        $params = $this->escapeForMarkdownV2([...$commonParams, 'text' => $text]);

        return $this->bulk->broadcast(ApiMethod::SendMessage, $chatIds, $params, $options);
    }

    /**
     * Broadcast without escaping, for text already MarkdownV2-escaped
     *
     * @param array<int, int|string> $chatIds
     * @param array<string, mixed> $commonParams
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function broadcastRaw(
        array $chatIds,
        string $text,
        array $commonParams = [],
        array $options = [],
    ): BulkResult {
        return $this->bulk->broadcast(ApiMethod::SendMessage, $chatIds, [...$commonParams, 'text' => $text], $options);
    }
}
