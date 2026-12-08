[← Documentation Home](README.md)

# Error Handling

Every exception that this framework throws extends the abstract class `TelegramException` (`src/Exception/TelegramException.php`). That class extends PHP's `Exception`. The framework has three concrete exception types. The type tells you which layer failed:

```text
TelegramException (abstract)
├── ApiException           Telegram's API returned an error (400, 403, 429, ...).
├── HttpClientException    The HTTP layer failed before a parsed API response existed (DNS, timeout, dropped connection, invalid JSON).
└── BulkSendException      A bulk operation failed completely. Every request failed. Carries the full BulkResult.
```

## Catch each type

```php
use AhmCho\Telegram\Exception\ApiException;
use AhmCho\Telegram\Exception\HttpClientException;
use AhmCho\Telegram\Bulk\BulkSendException;

try {
    $result = $bot->sendMessage(
        $chatId,
        'Hello'
    );
} catch (ApiException $e) {
    // Telegram rejected the request. Find out why.
    echo $e->getErrorCode();        // ?int: Telegram's error_code, for example 400.
    echo $e->getHttpCode();         // ?int: the HTTP status code, for example 400.
    print_r($e->getResponseBody()); // array: the full decoded response body.
} catch (HttpClientException $e) {
    // The request never got a valid API response. Either the network failed, or the body was not JSON.
    echo $e->getHttpCode();         // ?int: can be null for a transport failure.
    echo $e->getResponseBody();     // ?string: the raw body, when the framework received one.
} catch (BulkSendException $e) {
    // Every recipient in the bulk operation failed.
    $result = $e->getResult();      // The full BulkResult. See docs/16-bulk-operations.md.
}
```

Put the `catch` blocks in order from most specific to least specific. To handle every error from this framework in one block, catch `\AhmCho\Telegram\Exception\TelegramException`.

## `ApiException`: Telegram rejected the request

The framework throws `ApiException` when the Telegram response has `"ok": false`. Examples are a missing chat, a blocked bot, a missing parameter, missing permissions, and a rate limit. The framework reads Telegram's error response and gives you its fields as methods. You do not have to parse a string:

```php
try {
    $bot->sendMessage(
        $blockedUserId,
        'Hi'
    );
} catch (ApiException $e) {
    if ($e->getErrorCode() === 403) {
        // The user blocked the bot. Mark the user as inactive in your database.
        markUserInactive($blockedUserId);
    } else {
        error_log("Unexpected API error {$e->getErrorCode()}: {$e->getMessage()}");
    }
}
```

## `HttpClientException`: no valid API response

The framework throws `HttpClientException` for transport failures. These failures are DNS errors, timeouts, dropped connections, and response bodies that are not valid JSON. A body that is valid JSON with `"ok": false` produces an `ApiException` instead. When you use [Retry & Resilience](17-retry-and-resilience.md), a `HttpClientException` that reaches your code has already used all of its retries. The problem persists.

## `BulkSendException`: every request in the batch failed

As described in [Bulk Operations & Broadcasting](16-bulk-operations.md), the framework throws this exception only when every request fails. A normal partial failure, such as five blocked users in 1,000, returns a `BulkResult` and does not throw. `getResult()` returns the same `BulkResult` that a successful call returns. Use it to read the error of each request.

## Turn off exceptions for bulk sends

Set `BotConfig::$throwExceptions` to `false` when you want to read return values instead of catching exceptions:

```php
$config = new BotConfig(token: $token, throwExceptions: false);
```

This setting affects only one case. `BulkOperationManager` reads it to decide whether to throw `BulkSendException` after a complete bulk failure (`src/Bulk/BulkOperationManager.php`). The setting does not change `ApiException` or `HttpClientException` for a single API call. Those exceptions always throw. A failed `sendMessage()` call has no valid `Message` to return. To handle a single call without an exception, wrap the call in your own `try`/`catch`.

## What the framework logs

When logging is enabled (see [Logging](19-logging.md)), `ApiService::call()` logs each outgoing request at `DEBUG`. It logs each exception at `ERROR`. The framework removes the `token` key from the logged parameters (`src/Api/ApiService.php`). You do not need to log API failures yourself for basic monitoring. Configure a logger and read the log file.

---

[← Previous: Retry & Resilience](17-retry-and-resilience.md) | [Documentation Home](README.md) | [Next: Logging →](19-logging.md)
