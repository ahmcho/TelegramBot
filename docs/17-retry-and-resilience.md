[← Documentation Home](README.md)

# Retry & Resilience

An HTTP integration has two common failure types:

- A network failure, such as a dropped connection, a DNS error, or a timeout.
- A rate limit. Telegram asks the bot to slow down.

`TelegramBot` has a retry layer (`src/Bot/TelegramBot.php`) for both types. The layer uses exponential backoff.

## The generic retry wrapper

```php
$result = $bot->executeWithRetry(
    callback: fn() => $bot->sendMessage(
        $chatId,
        'Hello'
    ),
    options: [
        'max_retries' => 3,         // Default.
        'initial_delay_ms' => 1000, // Default.
        'max_delay_ms' => 10000,    // Default.
        'on_retry' => function (int $attempt, \Throwable $e, int $delayMs) {
            error_log("Retry attempt {$attempt} after {$e->getMessage()}, waiting {$delayMs}ms");
        },
    ]
);
```

`executeWithRetry(callable $callback, array $options = []): mixed` accepts any callable. You can retry any operation that can fail temporarily, not only message sends.

## Retry behavior

- **`ApiException`** (Telegram returned an error response):
  - An HTTP 4xx error other than 429 is not retried. These errors mean that the request itself is wrong, such as a bad chat ID or a missing field. The same request fails again.
  - An HTTP 429 (rate limited) is retried. The delay comes from Telegram's `retry_after` value in `$response['parameters']['retry_after']`. The framework waits the time that Telegram gives, not the generic backoff.
  - An HTTP 5xx error is retried with exponential backoff.
- **`HttpClientException`** (transport failure, such as a timeout, a DNS error, or a dropped connection) is always retried with exponential backoff. `HttpClientException` is never thrown for a parsed Telegram error response. See [Error Handling](18-error-handling.md). So every `HttpClientException` in this layer is a transport failure, and the layer retries all of them.
- **Backoff:** the first delay is `initial_delay_ms`. The delay doubles after each attempt. It never exceeds `max_delay_ms`. With the defaults (1000 ms, 10000 ms, and 3 retries), the delays are about 1 s, 2 s, and 4 s.
- **Final failure:** after `max_retries` attempts, the layer throws the last exception to your code. It never hides a failure that continues.

## Retry a message or a bulk send

Wrap the send in a closure:

```php
$bot->executeWithRetry(fn() => $bot->sendMessage($chatId, $text, ['parse_mode' => 'MarkdownV2']), $options);

$bot->executeWithRetry(
    fn() => $bot->sendBulk($messages, $bulkOptions),
    $retryOptions
);
```

When a bulk send fails completely, the retry layer runs the whole bulk operation again. It does not retry only the failed recipients. A bulk send with partial failures returns normally, so the retry layer does not run. See [Bulk Operations & Broadcasting](16-bulk-operations.md).

## When to avoid retries

Do not retry every operation. Consider these cases:

- **Operations that are not idempotent.** A `sendMessage()` call that times out can still have reached Telegram. If you retry it, the user can receive the message twice. For most bots, this is an acceptable risk. For a message where a duplicate causes harm, such as a one-time payment confirmation, add your own check. For example, record the sent state before you send, and skip the send when the state exists.
- **User-facing latency.** Three retries with backoff can add several seconds before the caller gets the result. When a user waits for a response in a synchronous handler, fail fast and let the user try again.

## Example: retry the reply to a webhook update

```php
$bot->processWebhook(function (array $update) use ($bot) {
    if (!isset($update['message']['text'])) {
        return;
    }

    $chatId = $update['message']['chat']['id'];

    $bot->executeWithRetry(fn() => $bot->sendMessage(
        $chatId,
        'Processing your request...'
    ), [
        'max_retries' => 2,
        'initial_delay_ms' => 500,
    ]);
});
```

---

[← Previous: Bulk Operations & Broadcasting](16-bulk-operations.md) | [Documentation Home](README.md) | [Next: Error Handling →](18-error-handling.md)
