<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Api;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Api\ApiService;
use AhmCho\Telegram\Api\Methods\MessageService;
use AhmCho\Telegram\Bulk\BulkOperationManager;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Tests\Helpers\MockHttpClient;
use AhmCho\Telegram\Tests\Helpers\MockTelegramResponse;

/**
 * Message Service Tests
 *
 * Tests send() method, MarkdownV2 auto-escaping, batch operations,
 * and edit methods.
 */
final class MessageServiceTest extends TestCase
{
    private BotConfig $config;
    private MockHttpClient $mockClient;
    private ApiService $apiService;
    private MessageService $messageService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->config = new BotConfig('test_token');
        $this->mockClient = new MockHttpClient();
        $bulkManager = new BulkOperationManager($this->mockClient, $this->config);
        $this->apiService = new ApiService($this->mockClient, $this->config);
        $this->messageService = new MessageService($this->apiService, $bulkManager);
    }

    public function test_send_makes_api_call(): void
    {
        $this->mockClient->setResponse([
            'message_id' => 1,
            'from' => ['id' => 123456789, 'is_bot' => true, 'first_name' => 'TestBot'],
            'chat' => ['id' => 123456789],
            'date' => time(),
            'text' => 'Hello'
        ]);

        $result = $this->messageService->send(['chat_id' => 123456789, 'text' => 'Hello']);

        $this->assertSame(1, $result['message_id']);
        $this->assertSame(123456789, $result['chat']['id']);
        $this->assertSame('Hello', $result['text']);
    }

    public function test_send_with_markdown_v2_auto_escapes(): void
    {
        $this->mockClient->setResponse([
            'message_id' => 1,
            'from' => ['id' => 123456789, 'is_bot' => true, 'first_name' => 'TestBot'],
            'chat' => ['id' => 123456789],
            'date' => time(),
            'text' => 'Hello_world'
        ]);

        $result = $this->messageService->send([
            'chat_id' => 123456789,
            'text' => 'Hello_world',
            'parse_mode' => 'MarkdownV2'
        ]);

        $request = $this->mockClient->getLastRequest();
        $this->assertSame('Hello\_world', $request['params']['text']);
    }

    public function test_send_without_parse_mode_does_not_escape(): void
    {
        $this->mockClient->setResponse([
            'message_id' => 1,
            'from' => ['id' => 123456789, 'is_bot' => true, 'first_name' => 'TestBot'],
            'chat' => ['id' => 123456789],
            'date' => time(),
            'text' => 'Hello_world'
        ]);

        $result = $this->messageService->send([
            'chat_id' => 123456789,
            'text' => 'Hello_world'
        ]);

        $request = $this->mockClient->getLastRequest();
        $this->assertSame('Hello_world', $request['params']['text']);
    }

    public function test_send_with_html_parse_mode_does_not_escape(): void
    {
        $this->mockClient->setResponse([
            'message_id' => 1,
            'from' => ['id' => 123456789, 'is_bot' => true, 'first_name' => 'TestBot'],
            'chat' => ['id' => 123456789],
            'date' => time(),
            'text' => 'Hello_world'
        ]);

        $this->messageService->send([
            'chat_id' => 123456789,
            'text' => 'Hello_world',
            'parse_mode' => 'HTML'
        ]);

        $request = $this->mockClient->getLastRequest();
        $this->assertSame('Hello_world', $request['params']['text']);
    }

    public function test_send_with_backslash_escapes_correctly(): void
    {
        $this->mockClient->setResponse([
            'message_id' => 1,
            'from' => ['id' => 123456789, 'is_bot' => true, 'first_name' => 'TestBot'],
            'chat' => ['id' => 123456789],
            'date' => time(),
            'text' => 'C:\\Users\\name'
        ]);

        $this->messageService->send([
            'chat_id' => 123456789,
            'text' => 'C:\\Users\\name',
            'parse_mode' => 'MarkdownV2'
        ]);

        $request = $this->mockClient->getLastRequest();
        // Backslash should be escaped
        $this->assertSame('C:\\\\Users\\\\name', $request['params']['text']);
    }

    public function test_editText_makes_api_call(): void
    {
        $this->mockClient->setResponse([]);

        $result = $this->messageService->editText([
            'chat_id' => 123456789,
            'message_id' => 1,
            'text' => 'Updated'
        ]);

        $this->assertSame([], $result);
    }

    public function test_editCaption_makes_api_call(): void
    {
        $this->mockClient->setResponse([]);

        $result = $this->messageService->editCaption([
            'chat_id' => 123456789,
            'message_id' => 1,
            'caption' => 'New caption'
        ]);

        $this->assertSame([], $result);
    }


    public function test_broadcastRaw_does_not_escape_text(): void
    {
        $this->mockClient->setResponse(['message_id' => 1]);

        $this->messageService->broadcastRaw([1, 2], 'a\_b *bold*', ['parse_mode' => 'MarkdownV2']);

        $requests = $this->mockClient->getRequests();
        $this->assertCount(2, $requests);
        $this->assertSame('a\_b *bold*', $requests[0]['params']['text']);
    }

    public function test_broadcast_escapes_text_once(): void
    {
        $this->mockClient->setResponse(['message_id' => 1]);

        $this->messageService->broadcast([1, 2], 'a_b', ['parse_mode' => 'MarkdownV2']);

        $requests = $this->mockClient->getRequests();
        $this->assertCount(2, $requests);
        $this->assertSame('a\_b', $requests[1]['params']['text']);
    }

    public function test_sendBulkRaw_does_not_escape_text(): void
    {
        $this->mockClient->setResponse(['message_id' => 1]);

        $this->messageService->sendBulkRaw([
            ['chat_id' => 1, 'text' => 'x\_y', 'parse_mode' => 'MarkdownV2'],
        ]);

        $requests = $this->mockClient->getRequests();
        $this->assertSame('x\_y', $requests[0]['params']['text']);
    }
}
