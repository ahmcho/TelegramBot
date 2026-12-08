# API Reference

[← Back to CLAUDE.md](../../CLAUDE.md)

Everything goes through `TelegramBot` (`src/Bot/TelegramBot.php`), a `final class` facade. Don't instantiate services directly. Every Telegram method is reached through `api()->call(ApiMethod::X, $params)`. Services exist only for behavior beyond forwarding (escaping, fan-out, file hoisting, result building).

## TelegramBot (`src/Bot/TelegramBot.php`)

**Accessors:**

- `api()` → `ApiService`: `call(ApiMethod $method, array $params = []): mixed`
- `messages()` → `MessageService` (auto-escaping sends, edits, bulk fan-out)
- `media()` → `MediaService` (captioned media, albums, download URLs)
- `inline()` → `InlineService` (inline result builders, no HTTP)
- `commands()` → `CommandHandler`
- `formatter()` → `TextFormatterInterface` (default: `MarkdownV2Formatter`)
- `getLogger()` → `LoggerInterface`. Never null. Returns `NullLogger` when logging is disabled.

**Constructor:** `new TelegramBot(?string $token = null, ?BotConfig $config = null, ?HttpClientInterface $httpClient = null)`. The token falls back to config, then to `.env` / environment. The HTTP client defaults to `new CurlHttpClient($config, $logger)`.

**Webhook methods:**

- `getWebhookUpdates(): ?array`: parses `php://input`
- `processWebhook(callable $handler): void`: calls `$handler($update)` when an update arrived
- `setInputSource(string $source): void`: overrides `php://input` (tests)

**Retry:**

- `executeWithRetry(callable $callback, array $options = []): mixed`

Options: `max_retries` (default 3), `initial_delay_ms` (default 1000), `max_delay_ms` (default 10000), `on_retry` (callable `fn(int $attempt, Throwable $e, int $delayMs)`).

Behavior: 4xx errors other than 429 are rethrown immediately. A 429 waits for Telegram's `retry_after`. Other failures back off exponentially. The last exception is rethrown when retries are exhausted.

Compose it with a send: `$bot->executeWithRetry(fn() => $bot->messages()->send($params), $opts)`.

## MessageService (`src/Api/Methods/MessageService.php`)

Auto-escapes MarkdownV2 when `parse_mode => 'MarkdownV2'` is set.

- `send(array $params): array`: escapes `text`
- `editText(array $params): array`: escapes `text`
- `editCaption(array $params): array`: escapes `caption`
- `sendBulk(array $messages, array $options = []): BulkResult`: escapes each message
- `sendBulkRaw(array $messages, array $options = []): BulkResult`: no escaping
- `broadcast(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult`: escapes the shared text once
- `broadcastRaw(...)`: no escaping

Other message operations (`deleteMessage`, `forwardMessage`, `copyMessage`, and the raw single-message sends) go through `api()->call(ApiMethod::…)`.

## MediaService (`src/Api/Methods/MediaService.php`)

Auto-escapes `caption` for `sendPhoto`, `sendDocument`, `sendVideo`, `sendAudio`, `sendVoice`, `sendAnimation` when `parse_mode => 'MarkdownV2'`.

- `sendPhoto()`, `sendDocument()`, `sendVideo()`, `sendAudio()`, `sendVoice()`, `sendAnimation()`
- `sendMediaGroup(array $params): array`: returns one Message per item
- `getFileDownloadUrl(string $filePath): string`: built from the configured `apiUrl`

Input types: file ID (string), URL (string), `CURLFile` (local upload).

**`sendMediaGroup()` local uploads:** a `CURLFile` in an item's `media` or `thumbnail` is moved to a top-level multipart field `media_attach_N`. The item is rewritten to `attach://media_attach_N`, and the `media` array is JSON-encoded. `CurlHttpClient` then sends those fields as multipart file parts.

Telegram accepts 2 to 10 items per album.

## InlineService (`src/Api/Methods/InlineService.php`)

`final class`, no base class, no HTTP. Builders for inline query results: `createArticle()`, `createPhoto()`, `createVideo()`, `createAudio()`, `createDocument()`, `createLocation()`, `createVenue()`, `createContact()`, `createGame()`.

Answering the query is `api()->call(ApiMethod::AnswerInlineQuery, …)`.

`createGame()` builds only the inline-query result (`type: game`). It does not send a game message. Use `ApiMethod::SendGame` for that.

## CommandHandler (`src/Command/CommandHandler.php`)

Accessible via `$bot->commands()`.

- `register(string $command, callable $callback, string $description = ''): self`
- `registerCommands(array $commands): self`: accepts `['cmd' => callable]` or `['cmd' => ['callback' => callable, 'description' => string]]`
- `setDefault(callable $callback): self`: handles unknown commands. Signature: `function(TelegramBot $bot, int $chatId, string $command, array $args): void`
- `addMiddleware(string $name, callable $middleware): self`: runs before commands. Signature: `function(TelegramBot $bot, int $chatId, string $command, array $args): bool`. Return `false` to halt.
- `handleUpdate(array $update): bool`
- `generateHelp(): string`
- `sendHelp(int $chatId): void`
- `getRegisteredCommands(): array`
- `hasCommand(string $command): bool`
- `unregister(string $command): bool`
- `clear(): void`: clears commands, descriptions, and middleware

Command callback signature: `function(TelegramBot $bot, int $chatId, array $args): void`

Commands are normalized (lowercased, leading `/` stripped) on register and on lookup.

See [webhooks-and-bulk.md](webhooks-and-bulk.md) for a full example.

## ApiService (`src/Api/ApiService.php`)

`final readonly class`. Constructor: `(HttpClientInterface $client, BotConfig $config, LoggerInterface $logger = new NullLogger())`.

- `call(ApiMethod $method, array $params = []): mixed`: returns Telegram's `result`. Logs the request at debug (without `token`) and logs exceptions at error before rethrowing.
- `getConfig(): BotConfig`

## Bulk Operations (`src/Bulk/`)

`BulkOperationManager` (`final readonly`, created by `TelegramBot` and used by `MessageService`) sends requests in parallel through `HttpClientInterface::requestMulti()`. `CurlHttpClient` implements that with `curl_multi`. Usage examples are in [webhooks-and-bulk.md](webhooks-and-bulk.md).

**Options** (second argument of `sendBulk` and `broadcast`):

- `max_concurrent`: default 30
- `delay_ms`: default 0

**`BulkResult`** is a `readonly class` implementing `Countable`:

```php
$result->total;             // int
$result->successful;        // int
$result->failed;            // int
$result->results;           // array of per-request results
$result->errors;            // array of raw error values
$result->isSuccess();       // bool: failed === 0
$result->hasFailures();     // bool
$result->getSuccessRate();  // float, percent
$result->getFailedResults();
$result->getSuccessfulResults();
$result->getFirstError(); $result->getLastError();
count($result);             // Countable

BulkResult::fromRawResults(array $rawResults): self
BulkResult::empty(): self
```

`BulkSendException` (carries the `BulkResult`) is thrown only when **every** request failed (`successful === 0`) and `throwExceptions` is on. Partial failure returns the result normally.

## Configuration (`src/Config/`)

**BotConfig**: immutable, with builder-style mutators. Defaults:

```php
$config = new BotConfig(
    token: '123:ABC',
    apiUrl: 'https://api.telegram.org/',
    timeout: 30,
    throwExceptions: true,
    verifySsl: true,
    loggingEnabled: true,
    logFilePath: 'bot.log',
    logLevel: 'INFO',
    logMaxBytes: 0,
    logTimezone: 'UTC'
);

// Mutators return new instances:
$config->withVerifySsl(false)
       ->withTimeout(60)
       ->withThrowExceptions(false)
       ->withLoggingEnabled(false)
       ->withLogFilePath('logs/bot.log')
       ->withLogLevel('DEBUG');
```

**EnvLoader** (`src/Config/EnvLoader.php`): loads `.env` from several candidate paths. Supports quoted and unquoted values and skips comments. No dotenv shim exists. Call `EnvLoader` directly.

## Logging (`src/Logging/`)

The contract is `LoggerInterface` with two methods: `log(LogLevel|string $level, string|\Stringable $message, array $context = []): void` and `logException(Throwable $e, array $context = []): void`. It is not PSR-3. Wrap a PSR-3 logger in a two-method adapter.

- `LoggerFactory::createFromConfig(BotConfig): LoggerInterface`: `NullLogger` when logging is disabled
- `LoggerFactory::create(array $config = []): LoggerInterface`: keys `log_file_path`, `log_max_bytes`, `log_level`, `log_timezone`
- `Logger`: writes through `FileLogHandler`, which uses `flock(LOCK_EX)` and rotates by size
- `NullLogger`: `final`, no-op
- `LogLevel` enum: Debug, Info, Notice, Warning, Error, Critical, Alert, Emergency (string values DEBUG through EMERGENCY)

Framework code calls `$this->logger->log(...)` directly. No null checks are needed. Logger exceptions propagate.

## Exception Handling

```
TelegramException (abstract)
├── ApiException          - Telegram returned ok: false (carries http code, error code, response body)
├── HttpClientException   - transport errors (network, DNS, timeout, missing curl)
└── BulkSendException     - every request in a bulk send failed (carries BulkResult)
```

```php
try {
    $bot->messages()->send(['chat_id' => $chatId, 'text' => 'Hello']);
} catch (ApiException $e) {
    // $e->getHttpCode(), $e->getErrorCode(), $e->getResponseBody()
} catch (HttpClientException $e) {
    // network, DNS, timeout
} catch (BulkSendException $e) {
    $result = $e->getResult();
}
```
