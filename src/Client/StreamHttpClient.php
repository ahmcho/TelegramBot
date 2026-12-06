<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Client;

use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Exception\HttpClientException;
use AhmCho\Telegram\Enums\HttpMethod;
use AhmCho\Telegram\Logging\LoggerInterface;
use AhmCho\Telegram\Logging\Traits\LoggerHelperTrait;
use AhmCho\Telegram\Client\Traits\ResponseParserTrait;
use AhmCho\Telegram\Client\Traits\MultipartRequestTrait;
use AhmCho\Telegram\Client\Traits\TimeoutResolverTrait;
use Override;
use Throwable;

final class StreamHttpClient implements HttpClientInterface
{
    use LoggerHelperTrait;
    use ResponseParserTrait;
    use MultipartRequestTrait;
    use TimeoutResolverTrait;

    public private(set) int $lastHttpCode = 0;

    private bool $parallelWarningLogged = false;

    public function __construct(
        private readonly BotConfig $config,
        private readonly ?LoggerInterface $logger = null
    ) {}

    /**
     * Execute an HTTP request
     *
     * @param HttpMethod $method The HTTP method
     * @param string $url The URL to request
     * @param array<string, mixed> $params Request parameters
     * @return mixed The parsed response (can be array, int, bool, string, etc.)
     *               - array: Most API responses (message objects, chat objects, etc.)
     *               - int: getChatMemberCount, etc.
     *               - bool: deleteMessage, setWebhook, sendChatAction, etc.
     * @throws HttpClientException On HTTP errors
     */
    #[Override]
    public function request(HttpMethod $method, string $url, array $params = []): mixed
    {
        if (!extension_loaded('openssl')) {
            $this->logAndThrow(new HttpClientException(
                'OpenSSL extension is not enabled. Please enable extension=openssl in your php.ini file.'
            ));
        }

        if ($this->hasFileUpload($params)) {
            $multipart = $this->buildMultipartBody($params);
            $header = "Content-Type: multipart/form-data; boundary={$multipart['boundary']}";
            $content = $multipart['body'];
        } else {
            $header = 'Content-Type: application/json';
            $content = json_encode($params);
        }

        $options = [
            'http' => [
                'method' => $method->value,
                'header' => $header,
                'content' => $content,
                'timeout' => $this->resolveTimeout($params),
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => $this->config->shouldVerifySsl(),
                'verify_peer_name' => $this->config->shouldVerifySsl(),
            ],
        ];

        $context = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            $error = error_get_last();
            $errorMessage = $error['message'] ?? 'Unknown error';
            $this->logAndThrow(new HttpClientException("HTTP request failed: $errorMessage"));
        }

        // Parse HTTP status code
        if (function_exists('http_get_last_response_headers')) {
            $headers = http_get_last_response_headers() ?? [];
        } else {
            // Must stay a null-coalesce read (not a bare fetch): PHP 8.4+ deprecates
            // any direct read of $http_response_header at compile time, even when
            // this branch is unreachable. The ?? form is exempt from that check.
            // PHPStan assumes the variable is always set here, which doesn't hold
            // for PHP <8.4 or custom stream wrappers that skip populating it.
            // @phpstan-ignore nullCoalesce.variable
            $headers = $http_response_header ?? [];
        }

        foreach ($headers as $headerLine) {
            if (preg_match('/^HTTP\/\d\.\d\s+(\d+)/', $headerLine, $matches) === 1) {
                $this->lastHttpCode = (int) $matches[1];
                break;
            }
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
        if (!$this->parallelWarningLogged) {
            $this->logIfEnabled(
                'warning',
                'StreamHttpClient does not support parallel requests; falling back to serial execution. Use CurlHttpClient for better performance.'
            );
            $this->parallelWarningLogged = true;
        }

        $delayMs = (int) ($options['delay_ms'] ?? 0);
        $results = [];
        $lastKey = array_key_last($requestsArray);

        foreach ($requestsArray as $index => $params) {
            $chatId = $params['chat_id'] ?? 'unknown';

            try {
                $results[$index] = $this->multiSuccessRow($chatId, $this->request($method, $url, $params));
            } catch (Throwable $e) {
                $results[$index] = $this->multiFailureRow($chatId, $e->getMessage());
            }

            if ($delayMs > 0 && $index !== $lastKey) {
                usleep($delayMs * 1000);
            }
        }

        return $results;
    }

    #[Override]
    public function getLastHttpCode(): int
    {
        return $this->lastHttpCode;
    }

    #[Override]
    public static function isAvailable(): bool
    {
        return extension_loaded('openssl') &&
            in_array('https', stream_get_wrappers(), true);
    }
}
