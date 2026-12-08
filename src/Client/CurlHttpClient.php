<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Client;

use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Enums\HttpMethod;
use AhmCho\Telegram\Exception\ApiException;
use AhmCho\Telegram\Exception\HttpClientException;
use AhmCho\Telegram\Exception\TelegramException;
use AhmCho\Telegram\Logging\LoggerInterface;
use AhmCho\Telegram\Logging\NullLogger;
use CurlHandle;
use CurlMultiHandle;
use Override;
use Throwable;

/**
 * cURL transport. The only shipped HttpClientInterface implementation.
 */
final class CurlHttpClient implements HttpClientInterface
{
    private int $lastHttpCode = 0;

    public function __construct(
        private readonly BotConfig $config,
        private readonly LoggerInterface $logger = new NullLogger()
    ) {
        if (!function_exists('curl_init') || !function_exists('curl_exec')) {
            throw new HttpClientException('The cURL extension is required. Enable ext-curl in php.ini.');
        }
    }

    /**
     * @param array<string, mixed> $params
     * @return mixed The parsed `result` field
     *               - array: message, chat and most other objects
     *               - int / bool / string: counts, flags, and simple confirmations
     * @throws HttpClientException On transport failures or malformed responses
     * @throws ApiException When Telegram returns ok: false
     */
    #[Override]
    public function request(HttpMethod $method, string $url, array $params = []): mixed
    {
        $ch = $this->createCurlHandle($method, $url, $params);

        $response = curl_exec($ch);
        $this->lastHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $errno = curl_errno($ch);

        if ($error !== '' || $errno !== 0) {
            $this->logAndThrow(new HttpClientException(
                "cURL error ($errno): $error",
                $this->lastHttpCode,
                is_string($response) ? $response : null
            ));
        }

        if (!is_string($response)) {
            $this->logAndThrow(new HttpClientException(
                'cURL request failed without error message',
                $this->lastHttpCode
            ));
        }

        return $this->parseResponse($response);
    }

    /**
     * @param array<array<string, mixed>> $requestsArray
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     * @return array<int, array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}>
     */
    #[Override]
    public function requestMulti(HttpMethod $method, string $url, array $requestsArray, array $options = []): array
    {
        $mh = curl_multi_init();
        $handles = [];

        $options = ['max_concurrent' => $options['max_concurrent'] ?? 30, 'delay_ms' => $options['delay_ms'] ?? 0];

        foreach ($requestsArray as $index => $params) {
            $ch = $this->createCurlHandle($method, $url, $params);
            $handles[$index] = [
                'handle' => $ch,
                'params' => $params,
            ];
            curl_multi_add_handle($mh, $ch);
        }

        $results = $this->executeMultiHandles($mh, $handles, $options);

        foreach ($handles as $handleData) {
            curl_multi_remove_handle($mh, $handleData['handle']);
        }
        curl_multi_close($mh);

        return $results;
    }

    #[Override]
    public function getLastHttpCode(): int
    {
        return $this->lastHttpCode;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function createCurlHandle(HttpMethod $method, string $url, array $params): CurlHandle
    {
        $ch = curl_init();
        if ($ch === false) {
            throw new HttpClientException('Failed to initialize cURL handle');
        }

        $verifySsl = $this->config->shouldVerifySsl();
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_POST => $method === HttpMethod::Post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->resolveTimeout($params),
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ];

        if ($this->hasFileUpload($params)) {
            $options[CURLOPT_POSTFIELDS] = $params;
        } else {
            $options[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
            $options[CURLOPT_POSTFIELDS] = json_encode($params);
        }

        // @phpstan-ignore-next-line
        curl_setopt_array($ch, $options);

        return $ch;
    }

    /**
     * Resolve the transport timeout. Telegram's long-poll `timeout` (getUpdates)
     * holds the connection open, so the transport timeout must exceed it or the
     * request aborts right when the long-poll response is due.
     *
     * @param array<string, mixed> $params
     */
    private function resolveTimeout(array $params): int
    {
        $configTimeout = $this->config->getTimeout();
        if (!isset($params['timeout']) || !is_numeric($params['timeout'])) {
            return $configTimeout;
        }

        return max($configTimeout, (int) $params['timeout'] + 10);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function hasFileUpload(array $params): bool
    {
        return array_any($params, static fn(mixed $value): bool => $value instanceof \CURLFile);
    }

    /**
     * @param array<int, array{handle: CurlHandle, params: array<string, mixed>}> $handles
     * @param array{max_concurrent: int, delay_ms: int} $options
     * @return array<int, array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}>
     */
    private function executeMultiHandles(CurlMultiHandle $mh, array $handles, array $options): array
    {
        $results = [];
        $active = null;
        $maxConcurrent = $options['max_concurrent'];
        $delayMs = $options['delay_ms'];

        // Empty input: count is 0, batchSize becomes 1, array_chunk([]) yields no batches.
        $batchSize = max(1, min($maxConcurrent, count($handles)));
        $batches = array_chunk(array_keys($handles), $batchSize);

        foreach ($batches as $batch) {
            do {
                $status = curl_multi_exec($mh, $active);
                if ($active > 0) {
                    curl_multi_select($mh);
                }
            } while ($status === CURLM_CALL_MULTI_PERFORM || $active);

            foreach ($batch as $index) {
                $handleData = $handles[$index];
                $ch = $handleData['handle'];

                $results[$index] = $this->processMultiResult(
                    curl_multi_getcontent($ch),
                    curl_error($ch),
                    curl_errno($ch),
                    $handleData['params']
                );
            }

            if ($delayMs > 0 && $batch !== array_last($batches)) {
                usleep($delayMs * 1000);
            }
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $params
     * @return array{success: bool, chat_id: mixed, message_id: mixed|null, data: array<string, mixed>|null, error: string|null}
     */
    private function processMultiResult(?string $response, string $error, int $errno, array $params): array
    {
        $chatId = $params['chat_id'] ?? 'unknown';

        if ($error !== '' || $errno !== 0) {
            return $this->multiFailureRow($chatId, "cURL error ($errno): $error");
        }

        if ($response === null) {
            return $this->multiFailureRow($chatId, 'cURL request failed without error message');
        }

        try {
            return $this->multiSuccessRow($chatId, $this->parseResponse($response));
        } catch (TelegramException $e) {
            // Catches both transport/parsing failures and ok:false API errors so one
            // bad request in a batch becomes a per-item failure instead of aborting it.
            return $this->multiFailureRow($chatId, $e->getMessage());
        }
    }

    /**
     * Parse a raw response body, validate it, and return its `result` field
     *
     * @throws HttpClientException On invalid JSON or a non-object response
     * @throws ApiException On ok: false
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

        if (!((bool) ($data['ok'] ?? false))) {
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

    /**
     * Log the exception, then throw it
     */
    private function logAndThrow(Throwable $exception): never
    {
        $this->logger->logException($exception);

        throw $exception;
    }
}
