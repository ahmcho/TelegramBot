[← Documentation Home](README.md)

# Testing

You can test a bot built on this framework without calls to Telegram's real API. The constructor of `TelegramBot` accepts any `HttpClientInterface`. See [HTTP Clients](20-http-clients.md). The test suite includes a fake client, `MockHttpClient` (`tests/Helpers/MockHttpClient.php`).

## Set up a test

```php
use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Tests\Helpers\MockHttpClient;

final class MyBotTest extends TestCase
{
    private MockHttpClient $mockClient;
    private TelegramBot $bot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockClient = new MockHttpClient();
        $config = new BotConfig(token: 'test_token', loggingEnabled: false);
        $this->bot = new TelegramBot(null, $config, $this->mockClient);
    }
}
```

Always pass a `MockHttpClient` to the constructor. Do not rely on the default `CurlHttpClient`. Without the mock, a test sends real requests to `api.telegram.org` with a fake token. Those tests fail in ways that you cannot predict. Set `loggingEnabled: false` so that the tests do not write a log file. See [Logging](19-logging.md).

The examples below are test methods. Add them to `MyBotTest` from the setup example. They use `$this->mockClient` and `$this->bot` from `setUp()`.

## Script responses

```php
final class MyBotTest extends TestCase
{
    // Add this method to the MyBotTest class from the setup example.
    public function test_sends_welcome_message(): void
    {
        $this->mockClient->setResponse([
            'message_id' => 42,
            'chat' => ['id' => 123],
            'text' => 'Welcome!',
        ]);

        $result = $this->bot->sendMessage(
            123,
            'Welcome!'
        );

        $this->assertSame(42, $result['message_id']);
    }
}
```

`MockHttpClient` returns queued responses in the order that you add them. Call `setResponse()` once for each call that the code under test makes. Each call to `request()` takes the next queued response.

For methods that return a scalar value, use these helpers:

```php
$this->mockClient->setBoolResponse(true);   // For methods such as deleteMessage and setWebhook.
$this->mockClient->setIntResponse(42);      // For methods such as getChatMemberCount.
$this->mockClient->setStringResponse('x');  // For methods that return a plain string.
```

### Simulate a failure

```php
use AhmCho\Telegram\Exception\ApiException;

$this->mockClient->setException(
    new ApiException('Bad Request: chat not found', errorCode: 400, httpCode: 400)
);

$this->expectException(ApiException::class);
$this->bot->sendMessage(
    999999,
    'x'
);
```

The mock accepts any `\Exception`. To test retry or error handling against a transport failure, pass an `HttpClientException` instead of an `ApiException`. See [Error Handling](18-error-handling.md) for the difference.

## Assert on outgoing requests

Besides the return value, you can check each request that the bot sent:

```php
final class MyBotTest extends TestCase
{
    // Add this method to the MyBotTest class from the setup example.
    public function test_broadcast_sends_to_every_chat_id(): void
    {
        $this->mockClient->setResponse(['message_id' => 1]);
        $this->mockClient->setResponse(['message_id' => 2]);

        $this->bot->broadcast([111, 222], 'Announcement');

        $this->assertSame(2, $this->mockClient->getRequestCount());

        $lastRequest = $this->mockClient->getLastRequest();
        $this->assertSame(222, $lastRequest['params']['chat_id']);
        $this->assertSame('Announcement', $lastRequest['params']['text']);

        // Check every request that was sent.
        foreach ($this->mockClient->getRequests() as $request) {
            $this->assertStringContainsString('sendMessage', $request['url']);
        }
    }
}
```

`getLastRequest()` returns `['method' => HttpMethod, 'url' => string, 'params' => array]`. It returns `null` when no request was sent. `clearRequests()` empties the request log. It does not remove the queued responses. Use it to start a new check partway through a test.

## Test webhook handling

`TelegramBot::setInputSource()` replaces `php://input`. The real `php://input` can be read only inside an HTTP request. Write the fake update to a temp file, then pass the file path:

```php
final class MyBotTest extends TestCase
{
    // Add this method to the MyBotTest class from the setup example.
    public function test_processes_incoming_webhook_update(): void
    {
        $fakeUpdate = json_encode([
            'update_id' => 1,
            'message' => ['chat' => ['id' => 123], 'text' => '/start'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'update');
        file_put_contents($path, $fakeUpdate);
        $this->bot->setInputSource($path);

        $handled = false;
        $this->bot->processWebhook(function (array $update) use (&$handled) {
            $handled = true;
        });

        $this->assertTrue($handled);
        unlink($path);
    }
}
```

The bundled tests use `tests/Helpers/WebhookStreamWrapper.php`. It registers a custom stream scheme, so each test gets its own input stream. Use the same pattern in your own tests. Do not use `php://memory` for this. It is one buffer that all tests in the process share, so one test can leak data into the next.

## Test command routing

`CommandHandler::handleUpdate()` takes a plain update array. You can test command routing without a webhook:

```php
final class MyBotTest extends TestCase
{
    // Add this method to the MyBotTest class from the setup example.
    public function test_start_command_sends_welcome(): void
    {
        $this->bot->commands()->register('start', function ($bot, $chatId, $args) {
            $bot->sendMessage(
                $chatId,
                'Welcome!'
            );
        });

        $this->mockClient->setResponse(['message_id' => 1]);

        $handled = $this->bot->commands()->handleUpdate([
            'message' => ['chat' => ['id' => 123], 'text' => '/start'],
        ]);

        $this->assertTrue($handled);
        $this->assertSame('Welcome!', $this->mockClient->getLastRequest()['params']['text']);
    }
}
```

## Run the framework's own test suite

If you contribute to this framework, run these commands from the repository root:

```bash
vendor/bin/phpunit                    # All tests.
vendor/bin/phpunit tests/Unit/Api/    # One suite.
vendor/bin/phpstan analyse            # Static analysis at level 8 with strict rules.
vendor/bin/rector process --dry-run   # Preview the suggested refactorings.
```

The tests are in three folders. `tests/Unit/` holds the unit tests, which use mocked HTTP and make up most of the suite. `tests/Integration/` holds the integration tests. `tests/EndToEnd/` needs a real token and chat in the environment. It skips when they are missing. Shared fixtures are in `tests/Helpers/`: `MockHttpClient`, `MockTelegramResponse`, `TestDataFactory`, and `WebhookStreamWrapper`.

---

[← Previous: HTTP Clients](20-http-clients.md) | [Documentation Home](README.md) | [Next: Cookbook →](22-cookbook.md)
