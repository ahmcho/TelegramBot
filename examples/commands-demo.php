<?php

declare(strict_types=1);

/**
 * Command Handler Demo
 *
 * This example demonstrates the built-in command handler system
 * that makes it easy to register and handle bot commands.
 *
 * Features demonstrated:
 * - Simple command registration
 * - Command with arguments
 * - Middleware
 * - Default handler
 * - Help generation
 *
 * Usage:
 * php examples/commands-demo.php
 */

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Enums\ApiMethod;

require_once __DIR__ . '/../autoload.php';

// Load environment variables
require_once __DIR__ . '/../src/Config/EnvLoader.php';

$loader = new \AhmCho\Telegram\Config\EnvLoader();
$loader->load();

try {
    $bot = new TelegramBot();

    echo "=== Command Handler Demo ===\n\n";

    // Register commands using the command handler
    $bot->commands()
        ->register('start', function ($bot, $chatId, $args) {
            $bot->sendMessage(
                $chatId,
                '👋 Welcome! Use /help to see available commands.',
                [
                    'parse_mode' => 'MarkdownV2',
                ]
            );
        }, 'Start the bot and see this message')

        ->register('help', function ($bot, $chatId, $args) {
            $bot->commands()->sendHelp($chatId);
        }, 'Show this help message')

        ->register('ping', function ($bot, $chatId, $args) {
            $start = microtime(true);
            $bot->sendMessage(
                $chatId,
                '🏓 Pong! Took ' . number_format((microtime(true) - $start) * 1000, 2) . 'ms'
            );
        }, 'Check bot response time')

        ->register('echo', function ($bot, $chatId, $args) {
            $text = implode(' ', $args);
            if (empty($text)) {
                $bot->sendMessage(
                    $chatId,
                    'Usage: /echo <text to echo>'
                );
                return;
            }
            $bot->sendMessage(
                $chatId,
                "🔊 You said: $text",
                [
                    'parse_mode' => 'MarkdownV2',
                ]
            );
        }, 'Echo back your message')

        ->register('info', function ($bot, $chatId, $args) {
            $me = $bot->api()->call(ApiMethod::GetMe);
            $f = $bot->formatter();
            // Markup comes from the example; names come from Telegram and are escaped.
            $info = 'ℹ️ ' . $f->bold('Bot Information') . "\n\n"
                . 'Name: ' . $f->escape($me['first_name']) . "\n"
                . 'Username: @' . $f->escape($me['username']) . "\n"
                . 'Can join groups: ' . $f->escape($me['can_join_groups'] ? 'Yes' : 'No') . "\n"
                . 'Can read all group messages: ' . $f->escape($me['can_read_all_group_messages'] ? 'Yes' : 'No');
            $bot->api()->call(ApiMethod::SendMessage, [
                'chat_id' => $chatId,
                'text' => $info,
                'parse_mode' => 'MarkdownV2',
            ]);
        }, 'Get bot information')

        ->register('time', function ($bot, $chatId, $args) {
            $timezone = $args[0] ?? 'UTC';
            try {
                $date = new \DateTime('now', new \DateTimeZone($timezone));
                $bot->sendMessage(
                    $chatId,
                    "🕐 Current time in $timezone:\n" . $date->format('Y-m-d H:i:s')
                );
            } catch (\Exception $e) {
                $bot->sendMessage(
                    $chatId,
                    "⚠️ Invalid timezone: $timezone"
                );
            }
        }, 'Get current time (usage: /time [timezone])')

        // Add middleware for logging
        ->addMiddleware('logging', function ($bot, $chatId, $command, $args) {
            echo "[$chatId] Command: /$command, Args: " . json_encode($args) . "\n";
            return true; // Continue to next middleware/command
        })

        // Set default handler for unknown commands
        ->setDefault(function ($bot, $chatId, $command, $args) {
            $bot->sendMessage(
                $chatId,
                "❓ Unknown command: /$command\n\nType /help to see available commands."
            );
        });

    echo "Registered commands:\n";
    foreach ($bot->commands()->getRegisteredCommands() as $cmd) {
        echo "  /$cmd\n";
    }
    echo "\n";

    // Main loop
    echo "Bot started. Send commands to your bot to test.\n";
    echo "Press Ctrl+C to stop\n\n";

    $offset = 0;

    while (true) {
        try {
            $updates = $bot->api()->call(ApiMethod::GetUpdates, [
                'offset' => $offset,
                'timeout' => 30
            ]);

            foreach ($updates as $update) {
                $offset = $update['update_id'] + 1;

                // Let the command handler process the update
                $handled = $bot->commands()->handleUpdate($update);

                if (!$handled && isset($update['message'])) {
                    // Not a command, handle regular messages
                    $chatId = $update['message']['chat']['id'];
                    $text = $update['message']['text'] ?? '';

                    if (!empty($text)) {
                        echo "[{$chatId}] Message: $text\n";
                        $bot->sendMessage(
                            $chatId,
                            'Send /help to see available commands.'
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            echo "Error: {$e->getMessage()}\n";
            sleep(5);
        }
    }

} catch (\Throwable $e) {
    echo "Fatal error: {$e->getMessage()}\n";
    exit(1);
}
