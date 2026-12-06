<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\EndToEnd;

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Keyboard\Button;
use AhmCho\Telegram\Keyboard\InlineKeyboardBuilder;
use AhmCho\Telegram\Keyboard\ReplyKeyboardBuilder;
use AhmCho\Telegram\Keyboard\ReplyKeyboardOptions;
use PHPUnit\Framework\TestCase;

/**
 * End-to-End Tests for Telegram Bot
 *
 * These tests require a real bot token and a chat the bot can post in.
 * They make actual API calls and send real messages to TEST_CHAT_ID.
 *
 * Run with: TELEGRAM_BOT_TOKEN=your_token TEST_CHAT_ID=123 vendor/bin/phpunit --testsuite EndToEnd
 *
 * api()->call() returns Telegram's `result` field, so these assertions check the
 * result itself, not a `{ok, result}` envelope.
 */
class TelegramBotE2eTest extends TestCase
{
    private ?string $botToken;
    private ?string $testChatId;
    private ?TelegramBot $bot;

    protected function setUp(): void
    {
        $this->botToken = getenv('TELEGRAM_BOT_TOKEN') ?: null;
        $this->testChatId = getenv('TEST_CHAT_ID') ?: null;

        if (!$this->botToken) {
            $this->markTestSkipped('TELEGRAM_BOT_TOKEN environment variable not set');
        }

        if (!$this->testChatId) {
            $this->markTestSkipped('TEST_CHAT_ID environment variable not set');
        }

        $config = new BotConfig(
            token: $this->botToken,
            throwExceptions: true
        );

        $this->bot = new TelegramBot(null, $config);
    }

    /**
     * Test basic bot connection with getMe
     */
    public function testGetMeReturnsValidBotInfo(): void
    {
        $result = $this->bot->api()->call(ApiMethod::GET_ME);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('is_bot', $result);
        $this->assertTrue($result['is_bot']);
        $this->assertArrayHasKey('username', $result);
    }

    /**
     * Test sending a text message
     */
    public function testSendMessageSucceeds(): void
    {
        $testText = 'E2E Test Message ' . time();

        $result = $this->bot->messages()->send([
            'chat_id' => $this->testChatId,
            'text' => $testText
        ]);

        $this->assertArrayHasKey('message_id', $result);
    }

    /**
     * Test sending message with MarkdownV2 formatting
     */
    public function testSendMessageWithMarkdownV2Formatting(): void
    {
        $result = $this->bot->messages()->send([
            'chat_id' => $this->testChatId,
            'text' => '*Bold* and _italic_ text',
            'parse_mode' => 'MarkdownV2'
        ]);

        $this->assertArrayHasKey('message_id', $result);
    }

    /**
     * Test sending message with HTML formatting
     */
    public function testSendMessageWithHTMLFormatting(): void
    {
        $result = $this->bot->messages()->send([
            'chat_id' => $this->testChatId,
            'text' => '<b>Bold</b> and <i>italic</i> text',
            'parse_mode' => 'HTML'
        ]);

        $this->assertArrayHasKey('message_id', $result);
    }

    /**
     * Test editing a message
     */
    public function testEditMessageSucceeds(): void
    {
        $sent = $this->bot->messages()->send([
            'chat_id' => $this->testChatId,
            'text' => 'Original message'
        ]);

        sleep(1);

        $edited = $this->bot->messages()->editText([
            'chat_id' => $this->testChatId,
            'message_id' => $sent['message_id'],
            'text' => 'Edited message'
        ]);

        $this->assertSame($sent['message_id'], $edited['message_id']);
    }

    /**
     * Test deleting a message
     */
    public function testDeleteMessageSucceeds(): void
    {
        $sent = $this->bot->messages()->send([
            'chat_id' => $this->testChatId,
            'text' => 'Message to delete'
        ]);

        sleep(1);

        $deleted = $this->bot->api()->call(ApiMethod::DELETE_MESSAGE, [
            'chat_id' => $this->testChatId,
            'message_id' => $sent['message_id']
        ]);

        $this->assertTrue($deleted);
    }

    /**
     * Test sending message with inline keyboard
     */
    public function testSendMessageWithInlineKeyboard(): void
    {
        $keyboard = InlineKeyboardBuilder::create()
            ->addRow(
                Button::callback('Button 1', 'data_1'),
                Button::callback('Button 2', 'data_2')
            )
            ->build();

        $result = $this->bot->messages()->send([
            'chat_id' => $this->testChatId,
            'text' => 'Message with inline keyboard',
            'reply_markup' => $keyboard
        ]);

        $this->assertArrayHasKey('message_id', $result);
    }

    /**
     * Test sending message with reply keyboard
     */
    public function testSendMessageWithReplyKeyboard(): void
    {
        $options = (new ReplyKeyboardOptions())->withResizeKeyboard()->withOneTimeKeyboard();
        $keyboard = ReplyKeyboardBuilder::create($options)
            ->addRow(Button::text('Option 1'), Button::text('Option 2'))
            ->build();

        $result = $this->bot->messages()->send([
            'chat_id' => $this->testChatId,
            'text' => 'Message with reply keyboard',
            'reply_markup' => $keyboard
        ]);

        $this->assertArrayHasKey('message_id', $result);
    }

    /**
     * Test getting chat information
     */
    public function testGetChatSucceeds(): void
    {
        $result = $this->bot->api()->call(ApiMethod::GET_CHAT, [
            'chat_id' => $this->testChatId
        ]);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('type', $result);
    }

    /**
     * Test error handling with invalid chat ID
     */
    public function testErrorHandlingWithInvalidChatId(): void
    {
        $this->expectException(\AhmCho\Telegram\Exception\ApiException::class);

        $this->bot->messages()->send([
            'chat_id' => 'invalid_chat_id',
            'text' => 'Test'
        ]);
    }

    /**
     * Test command handler routing a real update to a registered command
     */
    public function testCommandHandlerRegistration(): void
    {
        $executed = false;
        $chatId = (int) $this->testChatId;

        $this->bot->commands()
            ->register('test', function () use (&$executed, $chatId) {
                $executed = true;
                $this->bot->messages()->send([
                    'chat_id' => $chatId,
                    'text' => 'Test command executed'
                ]);
            });

        $handled = $this->bot->commands()->handleUpdate([
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'chat' => ['id' => $chatId],
                'text' => '/test',
            ],
        ]);

        $this->assertTrue($handled);
        $this->assertTrue($executed);
    }

    /**
     * Test that executeWithRetry does not retry a non-429 API error
     */
    public function testRetryWithInvalidChatId(): void
    {
        $this->expectException(\AhmCho\Telegram\Exception\ApiException::class);

        $this->bot->executeWithRetry(
            fn() => $this->bot->messages()->send([
                'chat_id' => 999999999,
                'text' => 'Test'
            ]),
            ['max_retries' => 1]
        );
    }

    /**
     * Test getUpdates (long polling)
     */
    public function testGetUpdatesReturnsArray(): void
    {
        $result = $this->bot->api()->call(ApiMethod::GET_UPDATES, ['timeout' => 1]);

        $this->assertIsArray($result);
    }

    /**
     * Test webhook info
     */
    public function testGetWebhookInfoSucceeds(): void
    {
        $result = $this->bot->api()->call(ApiMethod::GET_WEBHOOK_INFO);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('url', $result);
    }

    /**
     * Test service accessors return correct types
     */
    public function testServiceAccessorsReturnCorrectTypes(): void
    {
        $this->assertInstanceOf(\AhmCho\Telegram\Api\Methods\MessageService::class, $this->bot->messages());
        $this->assertInstanceOf(\AhmCho\Telegram\Api\Methods\MediaService::class, $this->bot->media());
        $this->assertInstanceOf(\AhmCho\Telegram\Api\ApiService::class, $this->bot->api());
        $this->assertInstanceOf(\AhmCho\Telegram\Api\Methods\InlineService::class, $this->bot->inline());
        $this->assertInstanceOf(\AhmCho\Telegram\Command\CommandHandler::class, $this->bot->commands());
    }

    /**
     * Test getWebhookUpdates with no data
     */
    public function testGetWebhookUpdatesWithNoDataReturnsNull(): void
    {
        $this->assertNull($this->bot->getWebhookUpdates());
    }
}
