<?php

declare(strict_types=1);

/**
 * Echo Bot Example - Modern API
 *
 * A simple bot that repeats received messages.
 * This example demonstrates long polling with the modern API.
 *
 * Modern features showcased:
 * - Typed facade API with $bot->sendMessage()
 * - api()->call(ApiMethod::SendMessage) to preserve Markdown formatting from user input
 * - PHP 8.4+ features (strict types, proper typing)
 */

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Config\EnvLoader;
use AhmCho\Telegram\Enums\ApiMethod;

require_once __DIR__ . '/../autoload.php';


$loader = new EnvLoader();
$loader->load();

try {
    $bot = new TelegramBot();

    echo "Echo Bot started...\n";
    echo "Press Ctrl+C to stop\n\n";

    $offset = 0;

    while (true) {
        try {
            // Get updates using long polling
            $updates = $bot->api()->call(ApiMethod::GetUpdates, [
                'offset' => $offset,
                'timeout' => 30  // Wait up to 30 seconds for new updates
            ]);

            foreach ($updates as $update) {
                $offset = $update['update_id'] + 1;

                // Handle message
                if (isset($update['message'])) {
                    $message = $update['message'];
                    $chatId = $message['chat']['id'];
                    $text = $message['text'] ?? '';

                    // Skip empty messages
                    if (empty($text)) {
                        continue;
                    }

                    echo "[{$chatId}] $text\n";

                    // Echo the message back raw (no auto-escaping) to preserve formatting!
                    // Use the raw api()->call() when you want to preserve Markdown formatting from user input
                    $bot->sendMessage(
                        $chatId,
                        "You said: $text",
                        [
                            'parse_mode' => 'MarkdownV2',
                        ]
                    );
                }

                // Handle edited messages
                if (isset($update['edited_message'])) {
                    $message = $update['edited_message'];
                    $chatId = $message['chat']['id'];
                    $text = $message['text'] ?? '';

                    echo "[{$chatId}] Edited: $text\n";

                    $bot->api()->call(ApiMethod::SendMessage, [
                        'chat_id' => $chatId,
                        'text' => "You edited to: $text",
                        'parse_mode' => 'MarkdownV2'
                    ]);
                }
            }
        } catch (\Throwable $e) {
            echo "Error: " . $e->getMessage() . "\n";
            echo "Stack trace: " . $e->getTraceAsString() . "\n";
            sleep(5);  // Wait before retrying
        }
    }
} catch (\Throwable $e) {
    echo "Fatal error: " . $e->getMessage() . "\n";
    exit(1);
}
