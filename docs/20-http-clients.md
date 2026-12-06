[← Documentation Home](README.md)

# HTTP Clients

Every request this framework makes, whether from `api()->call()`, a bulk
operation, or the retry layer, goes through an object that implements
`HttpClientInterface` (`src/Client/HttpClientInterface.php`).

The framework ships one implementation, `CurlHttpClient`
(`src/Client/CurlHttpClient.php`). It needs the `curl` extension. If the
extension is missing, the constructor throws `HttpClientException`.

## The interface

```php
interface HttpClientInterface
{
    public function request(HttpMethod $method, string $url, array $params = []): mixed;
    public function requestMulti(HttpMethod $method, string $url, array $requestsArray, array $options = []): array;
    public function getLastHttpCode(): int;
}
```

- `request()` sends one request and returns the decoded `result` field.
  It throws `ApiException` when Telegram answers `ok: false`, and
  `HttpClientException` for transport failures or malformed JSON.
- `requestMulti()` sends many requests concurrently and returns one row per
  request, with `success`, `chat_id`, `message_id`, `data`, and `error`. One
  failing item never aborts the batch.
- `getLastHttpCode()` returns the HTTP status of the most recent request.

## What `CurlHttpClient` does

- **Concurrency.** `requestMulti()` uses `curl_multi_*` and runs up to
  `max_concurrent` requests at a time (default 30). `delay_ms` pauses between
  batches. See [Bulk Operations & Broadcasting](16-bulk-operations.md).
- **Timeouts.** The transport timeout is `BotConfig::getTimeout()`. For
  requests with a long-poll `timeout` parameter (`getUpdates`), the transport
  timeout is raised to that value plus 10 seconds, so the connection is not
  cut off while Telegram holds it open.
- **Encoding.** Requests are JSON by default. If any top-level parameter is a
  `CURLFile`, the request switches to multipart form data and the file is
  uploaded.
- **SSL.** Peer and host verification follow `BotConfig::shouldVerifySsl()`,
  which defaults to `true`. See [Configuration](03-configuration.md).

## File uploads and nested files

`hasFileUpload()` checks only **top-level** parameter values. A `CURLFile`
nested inside `params['media'][0]['media']` is not detected. That is why
`MediaService::sendMediaGroup()` moves each nested `CURLFile` to a top-level
`media_attach_N` field and rewrites the item to `attach://media_attach_N`
before the request is built (see [Media & Files](09-media-and-files.md)).

If you call `api()->call()` with nested files, do the same: move each
`CURLFile` to a top-level field before the call.

## Writing your own client

Implement `HttpClientInterface` and pass the client to the constructor. This
is the seam [Testing](21-testing.md) uses for `MockHttpClient`, and it is also
where you add a proxy, request logging, or transport-level behaviour:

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

Every service, the bulk manager, and the retry layer call through whatever
client you provide. Nothing special-cases `CurlHttpClient`.

Application-level retry (for rate limits and 5xx responses) is separate from
transport behaviour. See [Retry & Resilience](17-retry-and-resilience.md).

---

[← Previous: Logging](19-logging.md) | [Documentation Home](README.md) | [Next: Testing →](21-testing.md)
