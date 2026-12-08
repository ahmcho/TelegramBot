<?php

declare(strict_types=1);

/**
 * Webhook Bot Example - Modern API
 *
 * This example demonstrates how to set up a webhook-based bot.
 * Webhooks are faster than long polling and are recommended for production.
 *
 * Modern features showcased:
 * - Service-oriented API ($bot->messages(), $bot->formatter())
 * - Auto-escaping for MarkdownV2 with special characters
 * - Command router architecture (kept - it's good!)
 * - PHP 8.4+ features (strict types, proper typing)
 */

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Keyboard\Button;
use AhmCho\Telegram\Keyboard\InlineKeyboardBuilder;
use AhmCho\Telegram\Enums\ApiMethod;

require_once __DIR__ . '/../autoload.php';

// Load environment variables (using the modern EnvLoader)
require_once __DIR__ . '/../src/Config/EnvLoader.php';

$loader = new \AhmCho\Telegram\Config\EnvLoader();
$loader->load();

// Command router
class CommandRouter
{
    private TelegramBot $bot;
    private array $commands = [];

    public function __construct(TelegramBot $bot)
    {
        $this->bot = $bot;
    }

    /**
     * Register a command handler
     *
     * @param string $command Command name (without /)
     * @param callable $handler Handler function
     * @return self
     */
    public function command(string $command, callable $handler): self
    {
        $this->commands[$command] = $handler;
        return $this;
    }

    /**
     * Handle an update
     *
     * @param array $update Update from Telegram
     * @return void
     */
    public function handle(array $update): void
    {
        try {
            // Handle callback queries
            if (isset($update['callback_query'])) {
                $this->handleCallbackQuery($update['callback_query']);
                return;
            }

            // Handle messages
            if (isset($update['message'])) {
                $this->handleMessage($update['message']);
            }
        } catch (\Throwable $e) {
            error_log("Error handling update: " . $e->getMessage());
        }
    }

    /**
     * Handle callback query
     *
     * @param array $callbackQuery
     * @return void
     */
    private function handleCallbackQuery(array $callbackQuery): void
    {
        $chatId = $callbackQuery['message']['chat']['id'];
        $data = $callbackQuery['data'];
        $queryId = $callbackQuery['id'];

        // Answer the callback query
        $this->bot->api()->call(ApiMethod::ANSWER_CALLBACK_QUERY, [
            'callback_query_id' => $queryId,
            'text' => 'Processing...',
        ]);

        // Parse callback data as command
        $parts = explode(':', $data);
        $command = $parts[0];

        if (isset($this->commands[$command])) {
            call_user_func($this->commands[$command], $this->bot, $callbackQuery);
        } else {
            $this->bot->messages()->send([
                'chat_id' => $chatId,
                'text' => 'Unknown action'
            ]);
        }
    }

    /**
     * Handle message
     *
     * @param array $message
     * @return void
     */
    private function handleMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $text = $message['text'] ?? '';

        if (empty($text)) {
            return;
        }

        // Check if it's a command
        if (strpos($text, '/') === 0) {
            $parts = explode(' ', $text);
            $command = str_replace('/', '', $parts[0]);
            $args = array_slice($parts, 1);

            if (isset($this->commands[$command])) {
                call_user_func($this->commands[$command], $this->bot, $message, $args);
            } else {
                $this->bot->messages()->send([
                    'chat_id' => $chatId,
                    'text' => "Unknown command: /$command"
                ]);
            }
        } else {
            // Handle regular text - auto-escaped!
            $this->bot->messages()->send([
                'chat_id' => $chatId,
                'text' => "You said: $text\n\nUse /help to see available commands.",
                'parse_mode' => 'MarkdownV2'  // Auto-escaping enabled!
            ]);
        }
    }
}

// Main webhook handler
function processWebhook(): void
{
    $bot = new TelegramBot();
    $router = new CommandRouter($bot);

    // Register command handlers
    $router->command('start', function ($bot, $message, $args = []) {
        $chatId = $message['chat']['id'];
        $firstName = $message['from']['first_name'] ?? '';

        $keyboard = InlineKeyboardBuilder::create()
            ->addRow(
                Button::callback('ℹ️ Help', 'cb_help'),
                Button::callback('📊 Stats', 'stats')
            )
            ->addRow(
                Button::callback('⚙️ Settings', 'settings'),
                Button::callback('🎮 About', 'about')
            );

        // Auto-escaped with special characters!
        $bot->messages()->send([
            'chat_id' => $chatId,
            'text' => "Welcome $firstName!\n\n"
                . "I'm a webhook-based bot. I'm faster than long polling bots.\n\n"
                . 'Choose an option:',
            'reply_markup' => $keyboard->build(),
            'parse_mode' => 'MarkdownV2'  // Auto-escaping!
        ]);
    });

    $router->command('help', function ($bot, $message, $args = []) {
        $chatId = $message['chat']['id'];

        // Using formatter - auto-escaped!
        // bold() escapes its own text; the body is plain, so escape() it once.
        $f = $bot->formatter();
        $help = $f->bold('📖 Available Commands')
            . "\n\n"
            . $f->escape(
                "/start - Start the bot\n"
                . "/help - Show this help\n"
                . "/ping - Check bot response time\n"
                . "/echo <text> - Echo back the text\n"
                . "/info - Get chat information"
            );

        // api() sends the pre-formatted text without a second escape.
        $bot->api()->call(ApiMethod::SEND_MESSAGE, [
            'chat_id' => $chatId,
            'text' => $help,
            'parse_mode' => 'MarkdownV2'
        ]);
    });

    $router->command('ping', function ($bot, $message, $args = []) {
        $chatId = $message['chat']['id'];
        $startTime = microtime(true);

        $bot->messages()->send([
            'chat_id' => $chatId,
            'text' => '⏱ Calculating...'
        ]);

        $endTime = microtime(true);
        $latency = round(($endTime - $startTime) * 1000, 2);

        $bot->messages()->send([
            'chat_id' => $chatId,
            'text' => "🏓 Pong!\n\n⚡ Webhook response time: {$latency}ms"
        ]);
    });

    $router->command('echo', function ($bot, $message, $args = []) {
        $chatId = $message['chat']['id'];
        $text = implode(' ', $args);

        if (empty($text)) {
            $bot->messages()->send([
                'chat_id' => $chatId,
                'text' => 'Please provide text to echo. Usage: /echo <text>'
            ]);
            return;
        }

        // Auto-escaped echo!
        $bot->messages()->send([
            'chat_id' => $chatId,
            'text' => "📢 $text",
            'parse_mode' => 'MarkdownV2'  // Special chars auto-escaped!
        ]);
    });

    $router->command('info', function ($bot, $message, $args = []) {
        $chatId = $message['chat']['id'];
        $chat = $bot->api()->call(ApiMethod::GET_CHAT, ['chat_id' => $chatId]);

        $body = "ID: {$chat['id']}\n";
        $body .= "Type: {$chat['type']}\n";

        if ($chat['type'] === 'private') {
            $body .= "First Name: {$chat['first_name']}\n";
            if (isset($chat['username'])) {
                $body .= "Username: @{$chat['username']}\n";
            }
        } elseif ($chat['type'] === 'group' || $chat['type'] === 'supergroup') {
            $body .= "Title: {$chat['title']}\n";
            if (isset($chat['username'])) {
                $body .= "Username: @{$chat['username']}\n";
            }
        }

        $f = $bot->formatter();
        $bot->api()->call(ApiMethod::SEND_MESSAGE, [
            'chat_id' => $chatId,
            'text' => $f->bold('📊 Chat Information') . "\n\n" . $f->escape($body),
            'parse_mode' => 'MarkdownV2'
        ]);
    });

    // Callback handlers
    $router->command('cb_help', function ($bot, $callbackQuery) {
        $chatId = $callbackQuery['message']['chat']['id'];

        $f = $bot->formatter();
        $help = $f->bold('📖 Available Commands')
            . "\n\n"
            . $f->escape(
                "/start - Start the bot\n"
                . "/help - Show this help\n"
                . "/ping - Check bot response time\n"
                . "/echo <text> - Echo back the text\n"
                . "/info - Get chat information"
            );

        $bot->api()->call(ApiMethod::EDIT_MESSAGE_TEXT, [
            'chat_id' => $chatId,
            'message_id' => $callbackQuery['message']['message_id'],
            'text' => $help,
            'parse_mode' => 'MarkdownV2'
        ]);
    });

    $router->command('stats', function ($bot, $callbackQuery) {
        $chatId = $callbackQuery['message']['chat']['id'];

        $f = $bot->formatter();
        $bot->api()->call(ApiMethod::EDIT_MESSAGE_TEXT, [
            'chat_id' => $chatId,
            'message_id' => $callbackQuery['message']['message_id'],
            'text' => $f->bold('📊 Bot Statistics')
                . "\n\n"
                . $f->escape(
                    "✅ Status: Online\n"
                    . "⚡ Mode: Webhook\n"
                    . "🕐 Uptime: " . date('H:i:s')
                ),
            'parse_mode' => 'MarkdownV2'
        ]);
    });

    $router->command('settings', function ($bot, $callbackQuery) {
        $chatId = $callbackQuery['message']['chat']['id'];

        $keyboard = InlineKeyboardBuilder::create()
            ->addRow(
                Button::callback('🔔 Notifications', 'settings:notif'),
                Button::callback('🌐 Language', 'settings:lang')
            )
            ->addRow(
                Button::callback('🔙 Back', 'start')
            );

        $f = $bot->formatter();
        $bot->api()->call(ApiMethod::EDIT_MESSAGE_TEXT, [
            'chat_id' => $chatId,
            'message_id' => $callbackQuery['message']['message_id'],
            'text' => $f->bold('⚙️ Settings')
                . "\n\n"
                . $f->escape('Choose an option:'),
            'parse_mode' => 'MarkdownV2',
            'reply_markup' => $keyboard
        ]);
    });

    $router->command('about', function ($bot, $callbackQuery) {
        $chatId = $callbackQuery['message']['chat']['id'];

        $f = $bot->formatter();
        $bot->api()->call(ApiMethod::EDIT_MESSAGE_TEXT, [
            'chat_id' => $chatId,
            'message_id' => $callbackQuery['message']['message_id'],
            'text' => $f->bold('🎮 About This Bot')
                . "\n\n"
                . $f->escape(
                    'This is a webhook-based Telegram bot built with pure PHP.'
                    . "\n\n"
                    . "📦 No dependencies\n"
                    . "⚡ Fast webhook response\n"
                    . "🔧 Easy to customize\n"
                ),
            'parse_mode' => 'MarkdownV2'
        ]);
    });

    // Get and process the update
    $update = $bot->getWebhookUpdates();
    if ($update !== null) {
        $router->handle($update);
        echo 'OK';
    } else {
        echo 'No update received';
    }
}

// Run the webhook handler
if (php_sapi_name() !== 'cli') {
    processWebhook();
} else {
    echo "This is a webhook bot. Deploy it to a web server.\n\n";

    // Setup webhook
    echo "To set up the webhook, run:\n";
    echo "php examples/setup-webhook.php <your-webhook-url>\n\n";

    // Or run in webhook setup mode
    if (isset($argv[1]) && $argv[1] === 'test') {
        $bot = new TelegramBot();

        echo "Testing webhook bot...\n";
        echo "Webhook URL not set. Use /setwebhook command.\n";

        // Get webhook info
        $webhookInfo = $bot->api()->call(ApiMethod::GET_WEBHOOK_INFO);
        echo "\nCurrent webhook info:\n";
        print_r($webhookInfo);
    }
}
