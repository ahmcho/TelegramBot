<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Bulk;

use AhmCho\Telegram\Client\HttpClientInterface;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Enums\HttpMethod;
use AhmCho\Telegram\Logging\LoggerInterface;
use AhmCho\Telegram\Logging\NullLogger;

final readonly class BulkOperationManager
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private BotConfig $config,
        private LoggerInterface $logger = new NullLogger()
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $requestsArray
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function sendBulk(ApiMethod $method, array $requestsArray, array $options = []): BulkResult
    {
        if ($requestsArray === []) {
            return BulkResult::empty();
        }

        // Log bulk operation start
        $this->logger->log('info', 'Starting bulk operation', [
            'method' => $method->value,
            'request_count' => count($requestsArray),
            'options' => $options
        ]);

        $url = $this->config->getFullApiUrl() . $method->value;
        $rawResults = $this->httpClient->requestMulti(
            HttpMethod::Post,
            $url,
            $requestsArray,
            $options
        );

        $result = BulkResult::fromRawResults($rawResults);

        // Log individual failures
        foreach ($result->getFailedResults() as $r) {
            $this->logger->log('warning', 'Bulk operation individual failure', [
                'chat_id' => $r['chat_id'],
                'error' => $r['error']
            ]);
        }

        // Log bulk operation completion with statistics
        $this->logger->log('info', 'Bulk operation completed', [
            'method' => $method->value,
            'total' => $result->total,
            'successful' => $result->successful,
            'failed' => $result->failed,
            'success_rate' => $result->total > 0 ? round(($result->successful / $result->total) * 100, 2) . '%' : 'N/A'
        ]);

        // Only throw on total failure — partial failure is normal for bulk (e.g. some users blocked the bot)
        if ($this->config->shouldThrowExceptions() && $result->successful === 0) {
            $exception = new BulkSendException(
                "Bulk operation failed completely: all {$result->total} requests failed",
                $result
            );
            $this->logger->logException($exception);
            throw $exception;
        }

        return $result;
    }

    /**
     * @param array<int, int|string> $chatIds
     * @param array<string, mixed> $commonParams
     * @param array{max_concurrent?: int, delay_ms?: int} $options
     */
    public function broadcast(ApiMethod $method, array $chatIds, array $commonParams, array $options = []): BulkResult
    {
        if ($chatIds === []) {
            return BulkResult::empty();
        }

        // Log broadcast start
        $this->logger->log('info', 'Starting broadcast', [
            'method' => $method->value,
            'recipient_count' => count($chatIds),
            'options' => $options
        ]);

        $requestsArray = array_map(
            fn($chatId): array => [...$commonParams, 'chat_id' => $chatId],
            $chatIds
        );

        return $this->sendBulk($method, $requestsArray, $options);
    }
}
