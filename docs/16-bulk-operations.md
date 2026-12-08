[← Documentation Home](README.md)

# Bulk Operations & Broadcasting

Sending one message at a time is slow for large lists. At 100 ms per request, 10,000 recipients take over 16 minutes. `BulkOperationManager` (`src/Bulk/BulkOperationManager.php`) sends requests in parallel with `curl_multi_exec`, through `CurlHttpClient`. See [HTTP Clients](20-http-clients.md).

You do not call `BulkOperationManager` directly. Use the facade methods `sendBulk()` and `broadcast()`. See [Sending Messages](06-sending-messages.md).

## `sendBulk()`: different content for each recipient

```php
$result = $bot->sendBulk([
    ['chat_id' => 111, 'text' => 'Hi Alice, your order shipped!'],
    ['chat_id' => 222, 'text' => 'Hi Bob, your order shipped!'],
    ['chat_id' => 333, 'text' => 'Hi Carol, your order shipped!'],
]);
```

Each element is a complete parameter array, the same as the arguments of `sendMessage()`. Each message can have its own `chat_id`, `text`, `parse_mode`, or other field.

## `broadcast()`: the same content for many chats

```php
$result = $bot->broadcast(
    chatIds: [111, 222, 333],
    text: 'Scheduled maintenance tonight at 10pm UTC.',
    commonParams: ['parse_mode' => 'MarkdownV2'], // Optional. Added to every message.
);
```

`broadcast()` adds each `chat_id` to `$commonParams` and calls the same send path as `sendBulk()` (`src/Bulk/BulkOperationManager.php`). It is a convenience method. It does not use a different code path.

## `BulkResult`: the return value

Both methods return a `BulkResult` (`src/Bulk/BulkResult.php`). It is an immutable object that implements `Countable`:

```text
$result->total;              // int: the number of requests sent.
$result->successful;         // int
$result->failed;             // int
$result->results;            // array<int, array{success, chat_id, message_id, data, error}>: one entry per request.
$result->errors;             // array<string>: the error messages of the failed requests.

$result->isSuccess(): bool;         // True when failed === 0.
$result->hasFailures(): bool;       // True when failed > 0.
$result->getSuccessRate(): float;   // A percentage. Returns 0.0 when total === 0.
$result->getFailedResults(): array;
$result->getSuccessfulResults(): array;
count($result);                     // The same value as $result->total.
```

```php
$result = $bot->broadcast($allUserIds, 'New feature announcement!');

echo "{$result->successful}/{$result->total} delivered ({$result->getSuccessRate()}%)\n";

foreach ($result->getFailedResults() as $failure) {
    error_log("Failed to reach chat {$failure['chat_id']}: {$failure['error']}");
}
```

## Partial failure and total failure

Some recipients fail in a normal broadcast. For example, five of 1,000 users blocked the bot. Those five requests fail, and the other 995 succeed. The method returns a `BulkResult` where `failed` is 5. It does not throw, even when `throwExceptions` is `true`, which is the default.

The method throws only when every request fails (`$result->successful === 0`). That result means a larger problem exists, such as a wrong token, no network, or a wrong API URL:

```php
use AhmCho\Telegram\Bulk\BulkSendException;

try {
    $result = $bot->broadcast($chatIds, 'Announcement');
} catch (BulkSendException $e) {
    // Every request failed. This is not a set of users who blocked the bot.
    $result = $e->getResult(); // The full BulkResult is still available.
    error_log("Broadcast failed completely: {$e->getMessage()}");
}
```

To never throw from a bulk method, set `throwExceptions` to `false` in your `BotConfig` (see [Configuration](03-configuration.md)). Partial failures never throw, so this setting only changes the case where every request fails.

## Tune concurrency

```php
$result = $bot->broadcast(
    $chatIds,
    'Announcement',
    commonParams: [],
    options: [
        'max_concurrent' => 50, // Default: 30.
        'delay_ms' => 20,       // Default: 0. A pause between batches. Use it to stay under rate limits.
    ]
);
```

`sendBulk()` accepts the same `options` array. Telegram also applies its own rate limits to each bot and to each chat. Tuning does not remove those limits. When you combine bulk sending with the retry layer, a 429 response is retried automatically. See [Retry & Resilience](17-retry-and-resilience.md).

## Bulk-capable methods

`ApiMethod::isBulkCapable(): bool` (`src/Enums/ApiMethod.php`) marks the Telegram methods that suit bulk sending. The marked methods are `SendMessage`, `SendPhoto`, `SendDocument`, `SendVideo`, `SendAudio`, `SendVoice`, `SendAnimation`, and `CopyMessage`.

Only `SendMessage` has a bulk method on `TelegramBot` (`sendBulk()` and `broadcast()`). The flag on the other methods is metadata for future use. It does not mean that a bulk method exists.

To send photos or documents in bulk now, construct the manager yourself: `new BulkOperationManager($httpClient, $config, $logger)`. Pass the same `HttpClientInterface` that you passed to `TelegramBot`, or pass a new `CurlHttpClient($config)`. The facade does not expose the manager. `TelegramBot::sendBulk()` uses this same class internally.

---

[← Previous: Games & Payments](15-games-and-payments.md) | [Documentation Home](README.md) | [Next: Retry & Resilience →](17-retry-and-resilience.md)
