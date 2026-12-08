<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Command;

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Bulk\BulkOperationManager;
use AhmCho\Telegram\Command\CommandHandler;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Tests\Helpers\MockHttpClient;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for CommandHandler
 */
class CommandHandlerTest extends TestCase
{
    private CommandHandler $commandHandler;
    private TelegramBot $mockBot;

    protected function setUp(): void
    {
        $this->mockBot = $this->createMockBot();
        $this->commandHandler = new CommandHandler($this->mockBot);
    }

    public function testRegisterSingleCommand(): void
    {
        $executed = false;
        $chatId = 123;

        $this->commandHandler->register('test', function ($bot, $id, $args) use (&$executed, $chatId) {
            $executed = true;
            $this->assertSame($this->mockBot, $bot);
            $this->assertSame($chatId, $id);
            $this->assertIsArray($args);
        });

        $update = $this->createUpdate($chatId, '/test');
        $result = $this->commandHandler->handleUpdate($update);

        $this->assertTrue($result);
        $this->assertTrue($executed);
    }

    public function testRegisterCommandWithDescription(): void
    {
        $this->commandHandler->register('start', function () {}, 'Start the bot');

        $help = $this->commandHandler->generateHelp();

        $this->assertStringContainsString('/start - Start the bot', $help);
    }

    public function testRegisterMultipleCommands(): void
    {
        $this->commandHandler
            ->register('help', function () {})
            ->register('start', function () {})
            ->register('ping', function () {});

        $commands = $this->commandHandler->getRegisteredCommands();

        $this->assertCount(3, $commands);
        $this->assertContains('help', $commands);
        $this->assertContains('start', $commands);
        $this->assertContains('ping', $commands);
    }

    public function testRegisterCommandsFromArray(): void
    {
        $commands = [
            'help' => function () {},
            'start' => ['callback' => function () {}, 'description' => 'Start'],
            'ping' => function () {},
        ];

        $this->commandHandler->registerCommands($commands);

        $this->assertCount(3, $this->commandHandler->getRegisteredCommands());
        $help = $this->commandHandler->generateHelp();
        $this->assertStringContainsString('/start - Start', $help);
    }

    public function testCommandNormalization(): void
    {
        $executed = false;

        // Register without slash
        $this->commandHandler->register('test', function () use (&$executed) {
            $executed = true;
        });

        // Call with slash
        $update = $this->createUpdate(123, '/Test');
        $this->commandHandler->handleUpdate($update);

        $this->assertTrue($executed);
    }

    public function testCommandWithArguments(): void
    {
        $receivedArgs = [];

        $this->commandHandler->register('echo', function ($bot, $chatId, $args) use (&$receivedArgs) {
            $receivedArgs = $args;
        });

        $update = $this->createUpdate(123, '/echo hello world');
        $this->commandHandler->handleUpdate($update);

        $this->assertSame(['hello', 'world'], $receivedArgs);
    }

    public function testDefaultHandler(): void
    {
        $executed = false;

        $this->commandHandler->setDefault(function ($bot, $chatId, $command, $args) use (&$executed) {
            $executed = true;
            $this->assertSame('unknown', $command);
        });

        $update = $this->createUpdate(123, '/unknown');
        $result = $this->commandHandler->handleUpdate($update);

        $this->assertTrue($result);
        $this->assertTrue($executed);
    }

    public function testHandleUpdateReturnsFalseForNonMessage(): void
    {
        $update = ['callback_query' => ['id' => '123']];
        $result = $this->commandHandler->handleUpdate($update);

        $this->assertFalse($result);
    }

    public function testHandleUpdateReturnsFalseForNonCommandText(): void
    {
        $update = $this->createUpdate(123, 'regular text');
        $result = $this->commandHandler->handleUpdate($update);

        $this->assertFalse($result);
    }

    public function testMiddlewareExecution(): void
    {
        $middlewareExecuted = false;

        $this->commandHandler
            ->register('test', function () {})
            ->addMiddleware('logging', function ($bot, $chatId, $command, $args) use (&$middlewareExecuted) {
                $middlewareExecuted = true;
                return true;
            });

        $update = $this->createUpdate(123, '/test');
        $this->commandHandler->handleUpdate($update);

        $this->assertTrue($middlewareExecuted);
    }

    public function testMiddlewareCanStopExecution(): void
    {
        $commandExecuted = false;

        $this->commandHandler
            ->register('test', function () use (&$commandExecuted) {
                $commandExecuted = true;
            })
            ->addMiddleware('block', function () {
                return false; // Stop execution
            });

        $update = $this->createUpdate(123, '/test');
        $this->commandHandler->handleUpdate($update);

        $this->assertFalse($commandExecuted);
    }

    public function testGenerateHelp(): void
    {
        $this->commandHandler
            ->register('help', function () {}, 'Show help')
            ->register('start', function () {}, 'Start the bot')
            ->register('ping', function () {}, 'Check responsiveness');

        $help = $this->commandHandler->generateHelp();

        $this->assertStringContainsString('/help - Show help', $help);
        $this->assertStringContainsString('/start - Start the bot', $help);
        $this->assertStringContainsString('/ping - Check responsiveness', $help);
    }

    public function testGenerateHelpWithNoCommands(): void
    {
        $help = $this->commandHandler->generateHelp();

        $this->assertStringContainsString('No commands registered', $help);
    }

    public function testSendHelp(): void
    {
        $this->commandHandler
            ->register('help', function () {}, 'Show help');

        // This would call the actual bot, which we mock
        // For this test, we just verify the method exists
        $this->assertIsCallable([$this->commandHandler, 'sendHelp']);
    }

    public function testHasCommand(): void
    {
        $this->commandHandler->register('test', function () {});

        $this->assertTrue($this->commandHandler->hasCommand('test'));
        $this->assertTrue($this->commandHandler->hasCommand('/test'));
        $this->assertTrue($this->commandHandler->hasCommand('TEST'));
        $this->assertFalse($this->commandHandler->hasCommand('unknown'));
    }

    public function testUnregisterCommand(): void
    {
        $this->commandHandler->register('test', function () {}, 'Test command');

        $this->assertTrue($this->commandHandler->hasCommand('test'));

        $result = $this->commandHandler->unregister('test');

        $this->assertTrue($result);
        $this->assertFalse($this->commandHandler->hasCommand('test'));
    }

    public function testUnregisterNonExistentCommand(): void
    {
        $result = $this->commandHandler->unregister('nonexistent');

        $this->assertFalse($result);
    }

    public function testClearCommands(): void
    {
        $this->commandHandler
            ->register('test1', function () {})
            ->register('test2', function () {});

        $this->assertCount(2, $this->commandHandler->getRegisteredCommands());

        $this->commandHandler->clear();

        $this->assertCount(0, $this->commandHandler->getRegisteredCommands());
    }

    public function testRegisteredCommandsPropertyHook(): void
    {
        $this->commandHandler
            ->register('start', function () {})
            ->register('help', function () {});

        $this->assertSame(['start', 'help'], $this->commandHandler->registeredCommands);
    }

    public function testClearAlsoClearsMiddleware(): void
    {
        $middlewareFired = false;

        $this->commandHandler
            ->register('test', function () {})
            ->addMiddleware('tracker', function () use (&$middlewareFired) {
                $middlewareFired = true;
                return true;
            });

        $this->commandHandler->clear();

        // Re-register the command so handleUpdate has something to route to
        $this->commandHandler->register('test', function () {});
        $this->commandHandler->handleUpdate($this->createUpdate(123, '/test'));

        $this->assertFalse($middlewareFired, 'Middleware should not fire after clear()');
    }

    public function testChaining(): void
    {
        $result = $this->commandHandler
            ->register('test1', function () {})
            ->register('test2', function () {})
            ->register('test3', function () {});

        $this->assertSame($this->commandHandler, $result);
        $this->assertCount(3, $this->commandHandler->getRegisteredCommands());
    }

    public function testCommandExceptionSendsGenericMessageNotExceptionDetail(): void
    {
        $mockClient = new MockHttpClient();
        $config = new BotConfig('test_token');
        $bot = new TelegramBot(null, $config, $mockClient);
        $handler = new CommandHandler($bot);

        $sensitiveDetail = 'DB password: hunter2 at host db.internal:5432';
        $handler->register('fail', function () use ($sensitiveDetail): void {
            throw new \RuntimeException($sensitiveDetail);
        });

        // Provide a response for the sendMessage call the handler will make
        $mockClient->setResponse(['message_id' => 1, 'chat' => ['id' => 123]]);

        $result = $handler->handleUpdate($this->createUpdate(123, '/fail'));

        $this->assertTrue($result, 'handleUpdate must still return true after an exception');

        $lastRequest = $mockClient->getLastRequest();
        $this->assertNotNull($lastRequest);
        $sentText = $lastRequest['params']['text'] ?? '';

        $this->assertSame('An error occurred. Please try again.', $sentText);
        $this->assertStringNotContainsString($sensitiveDetail, $sentText);
        $this->assertStringNotContainsString('RuntimeException', $sentText);
    }

    public function testCommandExceptionDoesNotContainExceptionClassInUserMessage(): void
    {
        $mockClient = new MockHttpClient();
        $config = new BotConfig('test_token');
        $bot = new TelegramBot(null, $config, $mockClient);
        $handler = new CommandHandler($bot);

        $handler->register('boom', function (): void {
            throw new \InvalidArgumentException('internal: token=abc secret=xyz');
        });

        $mockClient->setResponse(['message_id' => 2, 'chat' => ['id' => 456]]);

        $handler->handleUpdate($this->createUpdate(456, '/boom'));

        $sentText = $mockClient->getLastRequest()['params']['text'] ?? '';
        $this->assertStringNotContainsString('InvalidArgumentException', $sentText);
        $this->assertStringNotContainsString('internal:', $sentText);
        $this->assertStringNotContainsString('token=', $sentText);
    }

    /**
     * Regression: generateHelp() is plain text. sendHelp() sends it with
     * MarkdownV2 parse mode, which auto-escapes it, so any literal `*` marker
     * here would render as a visible asterisk in Telegram.
     */
    public function test_generateHelp_contains_no_markdown_markers(): void
    {
        $this->commandHandler->register('ping', fn() => null, 'Check bot response time');

        $help = $this->commandHandler->generateHelp();

        $this->assertStringNotContainsString('*', $help);
        $this->assertStringContainsString('Available Commands', $help);
    }

    public function test_sendHelp_header_is_not_rendered_with_literal_asterisks(): void
    {
        $mockClient = new MockHttpClient();
        $bot = new TelegramBot(null, new BotConfig('test_token'), $mockClient);
        $handler = new CommandHandler($bot);
        $handler->register('ping', fn() => null, 'Check bot response time');
        $mockClient->setResponse(['message_id' => 1]);

        $handler->sendHelp(123);

        $sent = $mockClient->getLastRequest()['params']['text'];
        $this->assertStringNotContainsString('\\*', $sent);
        $this->assertStringContainsString('Available Commands', $sent);
        $this->assertStringContainsString('\\- Check bot response time', $sent);
    }

    private function createMockBot(): TelegramBot
    {
        $mockClient = new MockHttpClient();
        $config = new BotConfig('test_token');
        return new TelegramBot(null, $config, $mockClient);
    }

    /**
     * Create a mock update for testing
     */
    private function createUpdate(int $chatId, string $text): array
    {
        return [
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'chat' => [
                    'id' => $chatId,
                    'type' => 'private'
                ],
                'text' => $text
            ]
        ];
    }
}
