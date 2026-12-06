<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Client\Traits;

use AhmCho\Telegram\Exception\ApiException;
use AhmCho\Telegram\Exception\HttpClientException;

/**
 * Response Parser Trait
 *
 * Provides common response parsing logic for HTTP clients, plus the
 * per-item result rows used by requestMulti() implementations.
 */
trait ResponseParserTrait
{
    /**
     * Parse and validate HTTP response
     *
     * @param string $response Raw response body
     * @return mixed Parsed response data
     * @throws HttpClientException On transport failures: invalid JSON, non-object response
     * @throws ApiException On Telegram API errors: ok === false
     */
    private function parseResponse(string $response): mixed
    {
        if (!json_validate($response)) {
            $this->logAndThrow(new HttpClientException(
                'Invalid JSON response: ' . json_last_error_msg(),
                $this->lastHttpCode,
                $response
            ));
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            $this->logAndThrow(new HttpClientException(
                'Invalid response structure: expected JSON object',
                $this->lastHttpCode,
                $response
            ));
        }

        if (!((bool)($data['ok'] ?? false))) {
            $this->logAndThrow(new ApiException(
                $data['description'] ?? 'Unknown Telegram API error',
                $data['error_code'] ?? null,
                $this->lastHttpCode,
                $data
            ));
        }

        return $data['result'] ?? [];
    }

    /**
     * @return array{success: true, chat_id: mixed, message_id: mixed|null, data: mixed, error: null}
     */
    private function multiSuccessRow(mixed $chatId, mixed $data): array
    {
        return [
            'success' => true,
            'chat_id' => $chatId,
            'message_id' => is_array($data) ? ($data['message_id'] ?? null) : null,
            'data' => $data,
            'error' => null,
        ];
    }

    /**
     * @return array{success: false, chat_id: mixed, message_id: null, data: null, error: string}
     */
    private function multiFailureRow(mixed $chatId, string $error): array
    {
        return [
            'success' => false,
            'chat_id' => $chatId,
            'message_id' => null,
            'data' => null,
            'error' => $error,
        ];
    }
}
