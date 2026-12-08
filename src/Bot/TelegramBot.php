<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Bot;

use AhmCho\Telegram\Api\ApiService;
use AhmCho\Telegram\Api\Methods\InlineService;
use AhmCho\Telegram\Api\Methods\MediaService;
use AhmCho\Telegram\Bot\Traits\SendsMedia;
use AhmCho\Telegram\Bot\Traits\SendsMessages;
use AhmCho\Telegram\Bulk\BulkOperationManager;
use AhmCho\Telegram\Client\CurlHttpClient;
use AhmCho\Telegram\Client\HttpClientInterface;
use AhmCho\Telegram\Command\CommandHandler;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Config\EnvLoader;
use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Exception\ApiException;
use AhmCho\Telegram\Exception\HttpClientException;
use AhmCho\Telegram\Formatting\MarkdownV2Formatter;
use AhmCho\Telegram\Formatting\TextFormatterInterface;
use AhmCho\Telegram\Logging\LoggerFactory;
use AhmCho\Telegram\Logging\LoggerInterface;
use AhmCho\Telegram\Traits\MarkdownV2EscapeTrait;
use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * Telegram Bot facade: the one object applications construct.
 *
 * Typed methods for the common Telegram methods (sendMessage, sendPhoto,
 * editMessageText, ...) route through api()->call(). Send methods escape
 * MarkdownV2 text and captions. api() reaches every other Telegram method,
 * media() holds download URL helpers, inline() builds inline results,
 * commands() routes commands, and the webhook helpers read updates.
 */
final class TelegramBot
{
    use MarkdownV2EscapeTrait;
    use SendsMessages;
    use SendsMedia;

    private ApiService $apiService;
    private BulkOperationManager $bulk;
    private MediaService $media;
    private InlineService $inline;
    private MarkdownV2Formatter $formatter;
    private LoggerInterface $logger;
    private CommandHandler $commands;
    private string $inputSource = 'php://input';

    public function __construct(
        #[SensitiveParameter]
        ?string $token = null,
        ?BotConfig $config = null,
        ?HttpClientInterface $httpClient = null
    ) {
        if ($config === null) {
            if ($token === null) {
                $loader = new EnvLoader();
                $loader->load();
                $token = $loader->require('TELEGRAM_BOT_TOKEN');
            }

            $config = new BotConfig(token: $token);
        }

        $this->logger = LoggerFactory::createFromConfig($config);
        $this->logger->log('info', 'TelegramBot initialized', [
            'token_hash' => substr(md5($config->getToken()), 0, 8),
            'logging_enabled' => $config->isLoggingEnabled(),
            'log_level' => $config->getLogLevel(),
            'timeout' => $config->getTimeout(),
            'throw_exceptions' => $config->shouldThrowExceptions(),
        ]);

        $httpClient ??= new CurlHttpClient($config, $this->logger);
        $bulk = new BulkOperationManager($httpClient, $config, $this->logger);

        $this->apiService = new ApiService($httpClient, $config, $this->logger);
        $this->bulk = $bulk;
        $this->media = new MediaService($this->apiService);
        $this->inline = new InlineService();
        $this->formatter = new MarkdownV2Formatter();
        $this->commands = new CommandHandler($this);
    }

    public function api(): ApiService
    {
        return $this->apiService;
    }

    public function media(): MediaService
    {
        return $this->media;
    }

    public function inline(): InlineService
    {
        return $this->inline;
    }

    public function formatter(): TextFormatterInterface
    {
        return $this->formatter;
    }

    public function commands(): CommandHandler
    {
        return $this->commands;
    }

    /**
     * Edit the text of a message. `text` is MarkdownV2-escaped when parse_mode is MarkdownV2.
     *
     * @param array<string, mixed> $options Other editMessageText parameters (parse_mode, reply_markup, ...)
     * @return array<string, mixed>|bool The edited message, or true for inline messages
     */
    public function editMessageText(int|string $chatId, int $messageId, string $text, array $options = []): array|bool
    {
        return $this->apiService->call(
            ApiMethod::EditMessageText,
            $this->escapeForMarkdownV2([
                ...$options,
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'text' => $text,
            ]),
        );
    }

    /**
     * Edit the caption of a message. `caption` in $options is MarkdownV2-escaped when parse_mode is MarkdownV2.
     *
     * @param array<string, mixed> $options Other editMessageCaption parameters (caption, parse_mode, reply_markup, ...)
     * @return array<string, mixed>|bool The edited message, or true for inline messages
     */
    public function editMessageCaption(int|string $chatId, int $messageId, array $options = []): array|bool
    {
        return $this->apiService->call(
            ApiMethod::EditMessageCaption,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'message_id' => $messageId]),
        );
    }

    public function deleteMessage(int|string $chatId, int $messageId): bool
    {
        return $this->apiService->call(ApiMethod::DeleteMessage, ['chat_id' => $chatId, 'message_id' => $messageId]);
    }

    /**
     * @param array<string, mixed> $options Other forwardMessage parameters (disable_notification, ...)
     * @return array<string, mixed>
     */
    public function forwardMessage(
        int|string $chatId,
        int|string $fromChatId,
        int $messageId,
        array $options = [],
    ): array {
        return $this->apiService->call(ApiMethod::ForwardMessage, [
            ...$options,
            'chat_id' => $chatId,
            'from_chat_id' => $fromChatId,
            'message_id' => $messageId,
        ]);
    }

    /**
     * Copy a message without the "Forwarded from" header. Returns a MessageId object.
     *
     * @param array<string, mixed> $options Other copyMessage parameters (caption, parse_mode, ...)
     * @return array<string, mixed>
     */
    public function copyMessage(int|string $chatId, int|string $fromChatId, int $messageId, array $options = []): array
    {
        return $this->apiService->call(ApiMethod::CopyMessage, [
            ...$options,
            'chat_id' => $chatId,
            'from_chat_id' => $fromChatId,
            'message_id' => $messageId,
        ]);
    }

    /**
     * @param array<string, mixed> $options Other answerCallbackQuery parameters (text, show_alert, ...)
     */
    public function answerCallbackQuery(string $callbackQueryId, array $options = []): bool
    {
        return $this->apiService->call(
            ApiMethod::AnswerCallbackQuery,
            [...$options, 'callback_query_id' => $callbackQueryId],
        );
    }

    /**
     * @return array<string, mixed> The bot's User object
     */
    public function getMe(): array
    {
        return $this->apiService->call(ApiMethod::GetMe);
    }

    /**
     * @return array<string, mixed> The File object; pass its file_path to media()->getFileDownloadUrl()
     */
    public function getFile(string $fileId): array
    {
        return $this->apiService->call(ApiMethod::GetFile, ['file_id' => $fileId]);
    }

    /**
     * Never null: a NullLogger is used when logging is disabled
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Parse the incoming webhook update from the request body, or null if the
     * body is not valid JSON
     *
     * @return array<string, mixed>|null
     */
    public function getWebhookUpdates(): ?array
    {
        $input = file_get_contents($this->inputSource);
        if ($input === false || !json_validate($input)) {
            return null;
        }

        return json_decode($input, true);
    }

    /**
     * @param callable(array<string, mixed>): void $handler
     */
    public function processWebhook(callable $handler): void
    {
        $update = $this->getWebhookUpdates();
        if ($update !== null) {
            $handler($update);
        }
    }

    /**
     * Override the webhook body source (php://input by default), for tests
     */
    public function setInputSource(string $source): void
    {
        $this->inputSource = $source;
    }

    /**
     * Run a callable, retrying transient failures with exponential backoff.
     *
     * Retries network failures and 5xx/429 API errors. Other 4xx errors are
     * rethrown immediately. A 429 waits for Telegram's retry_after.
     *
     * Options:
     *   - max_retries: int (default 3)
     *   - initial_delay_ms: int (default 1000)
     *   - max_delay_ms: int (default 10000)
     *   - on_retry: callable(int $attempt, Throwable $e, int $delayMs): void
     *
     * Example:
     *   $bot->executeWithRetry(fn() => $bot->sendMessage($chatId, $text));
     *
     * @param callable(): mixed $callback
     * @param array<string, mixed> $options
     * @throws Throwable The last error once retries are exhausted
     */
    public function executeWithRetry(callable $callback, array $options = []): mixed
    {
        $maxRetries = $options['max_retries'] ?? 3;
        $delayMs = $options['initial_delay_ms'] ?? 1000;
        $maxDelayMs = $options['max_delay_ms'] ?? 10000;
        $onRetry = $options['on_retry'] ?? null;

        $lastException = null;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            try {
                $result = $callback();

                if ($attempt > 0) {
                    $this->logger->log('info', 'Operation succeeded after retry', ['attempt' => $attempt + 1]);
                }

                return $result;
            } catch (ApiException | HttpClientException $e) {
                $lastException = $e;

                if ($e instanceof ApiException) {
                    $this->logger->log('warning', 'API request failed', [
                        'attempt' => $attempt + 1,
                        'error' => $e->getMessage(),
                        'http_code' => $e->getHttpCode(),
                    ]);

                    $code = $e->getHttpCode();
                    if ($code >= 400 && $code < 500 && $code !== 429) {
                        throw $e;
                    }
                } else {
                    $this->logger->log('warning', 'HTTP transport failure, will retry', [
                        'attempt' => $attempt + 1,
                        'error' => $e->getMessage(),
                    ]);
                }

                if ($attempt === $maxRetries) {
                    break;
                }

                if ($e instanceof ApiException && $e->getHttpCode() === 429) {
                    $retryAfter = (int) ($e->getResponseBody()['parameters']['retry_after'] ?? 1);
                    $delayMs = $retryAfter * 1000;

                    $this->logger->log('info', 'Rate limit detected, waiting', ['retry_after_seconds' => $retryAfter]);
                }

                if ($onRetry !== null) {
                    $onRetry($attempt + 1, $e, $delayMs);
                }

                usleep($delayMs * 1000);
                $delayMs = min($delayMs * 2, $maxDelayMs);
            }
        }

        $this->logger->log('error', 'Operation failed after all retries', [
            'max_retries' => $maxRetries,
            'final_error' => $lastException?->getMessage(),
        ]);

        throw $lastException ?? new RuntimeException('Retry loop exited without capturing an exception');
    }
}
