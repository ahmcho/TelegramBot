<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Api;

use AhmCho\Telegram\Client\HttpClientInterface;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Enums\HttpMethod;
use AhmCho\Telegram\Logging\LoggerInterface;
use AhmCho\Telegram\Logging\NullLogger;
use Throwable;

/**
 * The single route every Telegram API call takes. Services and user code both
 * end here: `$bot->api()->call(ApiMethod::X, $params)`.
 */
final readonly class ApiService
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private BotConfig $config,
        private LoggerInterface $logger = new NullLogger()
    ) {
    }

    /**
     * @param array<string, mixed> $params
     * @return mixed The `result` field of the response (array, int, bool, string, ...)
     */
    public function call(ApiMethod $method, array $params = []): mixed
    {
        $url = $this->config->getFullApiUrl() . $method->value;

        $this->logger->log('debug', 'API call', [
            'method' => $method->value,
            'params' => array_diff_key($params, ['token' => null]),
        ]);

        try {
            return $this->httpClient->request(HttpMethod::Post, $url, $params);
        } catch (Throwable $e) {
            $this->logger->logException($e, [
                'method' => $method->value,
                'params' => array_diff_key($params, ['token' => null]),
            ]);

            throw $e;
        }
    }

    public function getConfig(): BotConfig
    {
        return $this->config;
    }
}
