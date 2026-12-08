[← Documentation Home](README.md)

# HTTP Clients

Every request that the framework sends goes through an object that implements `HttpClientInterface` (`src/Client/HttpClientInterface.php`). This applies to `api()->call()`, bulk operations, and the retry layer.

The framework includes one implementation, `CurlHttpClient` (`src/Client/CurlHttpClient.php`). It requires the `curl` extension. Without it, the constructor throws `HttpClientException`.

## The interface

```php
interface HttpClientInterface
{
    public function request(HttpMethod $method, string $url, array $params = []): mixed;
    public function requestMulti(HttpMethod $method, string $url, array $requestsArray, array $options = []): array;
    public function getLastHttpCode(): int;
}
```

- `request()` sends one request and returns the decoded `result` field. It throws `ApiException` when Telegram returns `ok: false`. It throws `HttpClientException` for transport failures and for malformed JSON.
- `requestMulti()` sends many requests at the same time. It returns one row for each request, with the keys `success`, `chat_id`, `message_id`, `data`, and `error`. One failed item does not stop the batch.
- `getLastHttpCode()` returns the HTTP status of the most recent request.

## What `CurlHttpClient` does

- **Concurrency.** `requestMulti()` uses `curl_multi_*`. It runs up to `max_concurrent` requests at a time. The default is 30. `delay_ms` sets a pause between batches. See [Bulk Operations & Broadcasting](16-bulk-operations.md).
- **Timeouts.** The transport timeout is `BotConfig::getTimeout()`. A request that has a long-poll `timeout` parameter, such as `getUpdates`, gets a longer transport timeout. The new timeout is that value plus 10 seconds. This keeps the connection open while Telegram holds the request.
- **Encoding.** The framework sends JSON by default. When a top-level parameter is a `CURLFile`, the framework sends multipart form data and uploads the file.
- **SSL.** Peer and host verification follow `BotConfig::shouldVerifySsl()`. The default is `true`. See [Configuration](03-configuration.md).

## File uploads and nested files

`hasFileUpload()` checks only the top-level parameter values. It does not find a `CURLFile` nested in `params['media'][0]['media']`. For this reason, `sendMediaGroup()` moves each nested `CURLFile` to a top-level `media_attach_N` field. It also changes the item to `attach://media_attach_N` before it builds the request. See [Media & Files](09-media-and-files.md).

When you call `api()->call()` with a nested file, do the same thing yourself. Move each `CURLFile` to a top-level field before the call.

## Write your own client

Implement `HttpClientInterface` and pass your client to the constructor. [Testing](21-testing.md) uses this method to inject `MockHttpClient`. You can use it too, for example to add a proxy, request logging, or other transport behavior:

```php
use AhmCho\Telegram\Client\CurlHttpClient;
use AhmCho\Telegram\Client\HttpClientInterface;
use AhmCho\Telegram\Enums\HttpMethod;

final class LoggingProxyHttpClient implements HttpClientInterface
{
    public function __construct(private readonly HttpClientInterface $inner) {}

    public function request(HttpMethod $method, string $url, array $params = []): mixed
    {
        error_log("Calling {$url}");
        return $this->inner->request($method, $url, $params);
    }

    public function requestMulti(HttpMethod $method, string $url, array $requestsArray, array $options = []): array
    {
        return $this->inner->requestMulti($method, $url, $requestsArray, $options);
    }

    public function getLastHttpCode(): int
    {
        return $this->inner->getLastHttpCode();
    }
}

$bot = new TelegramBot(null, $config, new LoggingProxyHttpClient(new CurlHttpClient($config)));
```

The services, the bulk manager, and the retry layer all call the client that you provide. No code checks for `CurlHttpClient` by name.

The retry layer for rate limits and 5xx responses is separate from the transport. See [Retry & Resilience](17-retry-and-resilience.md).

---

[← Previous: Logging](19-logging.md) | [Documentation Home](README.md) | [Next: Testing →](21-testing.md)
