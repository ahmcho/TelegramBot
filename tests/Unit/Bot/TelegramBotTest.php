<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Bot;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Tests\Helpers\MockHttpClient;
use AhmCho\Telegram\Tests\Helpers\TestDataFactory;
use AhmCho\Telegram\Tests\Helpers\WebhookStreamWrapper;
use AhmCho\Telegram\Enums\ApiMethod;

/**
 * Telegram Bot Tests
 *
 * Tests construction, service accessors, convenience methods,
 * and webhook handling.
 */
final class TelegramBotTest extends TestCase
{
    private string|false|null $envToken = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Save original env value
        $this->envToken = getenv('TELEGRAM_BOT_TOKEN');

        // Set test token
        putenv('TELEGRAM_BOT_TOKEN=test_token_123456');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // Restore original env value
        if ($this->envToken === false) {
            putenv('TELEGRAM_BOT_TOKEN');
        } else {
            putenv('TELEGRAM_BOT_TOKEN=' . $this->envToken);
        }

        // Clean up webhook stream wrapper
        WebhookStreamWrapper::unregister();
    }

    public function test_construction_with_token(): void
    {
        $bot = new TelegramBot('custom_token');

        $this->assertInstanceOf(TelegramBot::class, $bot);
    }

    public function test_construction_with_config(): void
    {
        $config = new BotConfig('test_token');
        $bot = new TelegramBot(null, $config);

        $this->assertInstanceOf(TelegramBot::class, $bot);
    }

    public function test_construction_with_http_client(): void
    {
        $config = new BotConfig('test_token');
        $mockClient = new MockHttpClient();
        $bot = new TelegramBot(null, $config, $mockClient);

        $this->assertInstanceOf(TelegramBot::class, $bot);
    }

    public function test_messages_accessor_returns_service(): void
    {
        $bot = new TelegramBot('test_token');

        $this->assertInstanceOf(\AhmCho\Telegram\Api\Methods\MessageService::class, $bot->messages());
    }

    public function test_media_accessor_returns_service(): void
    {
        $bot = new TelegramBot('test_token');

        $this->assertInstanceOf(\AhmCho\Telegram\Api\Methods\MediaService::class, $bot->media());
    }

    public function test_formatter_accessor_returns_formatter(): void
    {
        $bot = new TelegramBot('test_token');

        $this->assertInstanceOf(\AhmCho\Telegram\Formatting\MarkdownV2Formatter::class, $bot->formatter());
    }

    public function test_api_accessor_returns_service(): void
    {
        $bot = new TelegramBot('test_token');

        $this->assertInstanceOf(\AhmCho\Telegram\Api\ApiService::class, $bot->api());
    }

    public function test_getWebhookUpdates_with_valid_json(): void
    {
        WebhookStreamWrapper::register();

        $testUpdate = [
            'update_id' => 1,
            'message' => [
                'message_id' => 123,
                'chat' => ['id' => 456789, 'type' => 'private'],
                'from' => ['id' => 456789, 'first_name' => 'Test'],
                'text' => 'Hello'
            ]
        ];

        WebhookStreamWrapper::setData(json_encode($testUpdate));

        $bot = new TelegramBot('test_token');
        $bot->setInputSource('webhook-test://input');
        $result = $bot->getWebhookUpdates();

        $this->assertSame($testUpdate, $result);
        $this->assertSame(1, $result['update_id']);
        $this->assertSame('Hello', $result['message']['text']);

        WebhookStreamWrapper::clear();
    }

    public function test_processWebhook_calls_handler_with_update(): void
    {
        WebhookStreamWrapper::register();

        $testUpdate = [
            'update_id' => 1,
            'message' => [
                'message_id' => 123,
                'chat' => ['id' => 456789, 'type' => 'private'],
                'from' => ['id' => 456789, 'first_name' => 'Test'],
                'text' => 'Test message'
            ]
        ];

        WebhookStreamWrapper::setData(json_encode($testUpdate));

        $bot = new TelegramBot('test_token');
        $bot->setInputSource('webhook-test://input');

        $handlerCalled = false;
        $receivedUpdate = null;

        $handler = function ($update) use (&$handlerCalled, &$receivedUpdate) {
            $handlerCalled = true;
            $receivedUpdate = $update;
        };

        $bot->processWebhook($handler);

        $this->assertTrue($handlerCalled);
        $this->assertSame($testUpdate, $receivedUpdate);
        $this->assertSame('Test message', $receivedUpdate['message']['text']);

        WebhookStreamWrapper::clear();
    }

    public function test_getLogger_returns_logger_instance(): void
    {
        $config = new BotConfig(
            token: 'test_token',
            loggingEnabled: true
        );

        $mockClient = new MockHttpClient();
        $bot = new TelegramBot(null, $config, $mockClient);

        $logger = $bot->getLogger();
        $this->assertIsObject($logger);
    }


    /**
     * Regression: setChatMenuButton answers with `result: true`. A typed
     * `: array` return on its wrapper threw a TypeError on every success.
     */
    public function test_setChatMenuButton_true_result_is_returned_without_type_error(): void
    {
        $mock = new MockHttpClient();
        $mock->setBoolResponse(true);
        $bot = new TelegramBot(null, new BotConfig(token: 'test_token', loggingEnabled: false), $mock);

        $result = $bot->api()->call(ApiMethod::SET_CHAT_MENU_BUTTON, [
            'chat_id' => 1,
            'menu_button' => ['type' => 'default'],
        ]);

        $this->assertTrue($result);
    }

    public function test_removed_service_accessors_are_gone(): void
    {
        foreach (['chats', 'webhooks', 'polls', 'topics', 'inviteLinks', 'games', 'payments', 'sendMessage', 'getMe', 'getUpdates'] as $method) {
            $this->assertFalse(method_exists(TelegramBot::class, $method), "$method() should be removed");
        }
    }

    public function test_getLogger_is_never_null_when_logging_is_disabled(): void
    {
        $bot = new TelegramBot(null, new BotConfig(token: 'test_token', loggingEnabled: false), new MockHttpClient());

        $this->assertInstanceOf(\AhmCho\Telegram\Logging\NullLogger::class, $bot->getLogger());
    }
}
