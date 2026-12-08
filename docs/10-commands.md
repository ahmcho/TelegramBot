[← Documentation Home](README.md)

# Commands

`CommandHandler` (`src/Command/CommandHandler.php`) routes `/command` messages. You reach it with `$bot->commands()`. Register a handler for each command once. The router calls the right handler for each incoming message. You do not need a chain of `if ($text === '/start')` checks.

## Register commands

```php
$bot->commands()
    ->register('start', function (TelegramBot $bot, int $chatId, array $args) {
        $bot->sendMessage(
            $chatId,
            'Welcome!'
        );
    }, 'Start the bot')
    ->register('help', function (TelegramBot $bot, int $chatId, array $args) {
        $bot->commands()->sendHelp($chatId);
    }, 'Show this help message');
```

`register(string $command, callable $callback, string $description = '')` returns `$this`, so calls can chain. The router normalizes command names on registration and on lookup. It removes the leading `/` and converts the name to lowercase (`CommandHandler::normalizeCommand()`). `register('Start', ...)`, `register('/start', ...)`, and an incoming `/START` message all use the same handler.

**Callback signature:**
`function(TelegramBot $bot, int $chatId, array $args): void`. `$args` holds every word after the command name. A message `/echo hello world` gives `$args = ['hello', 'world']`.

### Register many commands at once

```php
$bot->commands()->registerCommands([
    'start' => fn($bot, $chatId, $args) => $bot->sendMessage(
        $chatId,
        'Hi!'
    ),
    'help' => [
        'callback' => fn($bot, $chatId, $args) => $bot->commands()->sendHelp($chatId),
        'description' => 'Show help',
    ],
]);
```

Each entry is either a callable or an array with a `callback` key. The array can also have a `description` key.

## Dispatch updates

```php
$bot->processWebhook(function (array $update) use ($bot) {
    $bot->commands()->handleUpdate($update);
});
```

`handleUpdate(array $update): bool` returns `true` when it dispatches a command or runs the default callback. It returns `false` when the update is not a command. An update is not a command when it has no `message`, or when its `text` does not start with `/`. Use the return value to run your own logic for other updates:

```php
$bot->processWebhook(function (array $update) use ($bot) {
    if ($bot->commands()->handleUpdate($update)) {
        return; // A command handled the update.
    }

    // Handle free text, photos, and callback queries here.
});
```

## Generate help

```php
$bot->commands()->register('help', function (TelegramBot $bot, int $chatId, array $args) {
    $bot->commands()->sendHelp($chatId);
}, 'Show this help message');
```

`sendHelp(int $chatId): void` sends a MarkdownV2 message. The message lists the description of each registered command. `generateHelp()` builds the text. `sendHelp()` sends it with `parse_mode` set to `ParseMode::MarkdownV2->value`. A command with an empty description still runs. It does not appear in the help text.

## Middleware

Middleware runs before each command. Use it for rate limits, access checks, or logging:

```php
$bot->commands()->addMiddleware('require_registration', function (TelegramBot $bot, int $chatId, string $command, array $args) {
    if (!userIsRegistered($chatId)) {
        $bot->sendMessage(
            $chatId,
            'Please /register first.'
        );
        return false; // Stops the chain. The command does not run.
    }

    return true; // Continues to the next middleware or the command.
});
```

**Signature:**
`function(TelegramBot $bot, int $chatId, string $command, array $args): bool`. When a middleware returns `false`, the chain stops. The command callback and the later middleware do not run. `handleUpdate()` still returns `true`, because the update was handled.

Middleware runs in the order you register it. It runs for every command. The framework does not scope middleware to one command. Put a condition inside the middleware when you need one.

When a middleware throws, the framework logs the error through the bot logger. It then runs the next middleware. One broken middleware does not stop the other middleware or the bot (`src/Command/CommandHandler.php`).

## Unknown commands

```php
$bot->commands()->setDefault(function (TelegramBot $bot, int $chatId, string $command, array $args) {
    $bot->sendMessage(
        $chatId,
        "Unknown command: /{$command}. Try /help."
    );
});
```

The default callback has a different signature from a normal command callback. It receives `$command` as its third argument, so it knows which unknown command the user sent. A registered command callback does not receive `$command`, because it already knows its own name.

When the default callback throws, the framework logs the error. It does not send a message to the user. Wrap the logic in your own `try`/`catch` when the user must see a message.

## Error handling in command callbacks

When a registered command callback throws a `\Throwable`, `CommandHandler` does the following:

1. It sends the user the message `"An error occurred. Please try again."`.
2. It logs the exception class, message, file, line, and stack trace through the bot logger (`src/Command/CommandHandler.php`).

You do not need a `try`/`catch` block in each callback to keep the bot running. Add your own `try`/`catch` only to show a specific message for a known failure.

## Introspection and management

```text
$bot->commands()->getRegisteredCommands(): array;  // ['start', 'help', ...]
$bot->commands()->hasCommand('start'): bool;
$bot->commands()->unregister('start'): bool;        // true when the command existed and was removed
$bot->commands()->clear(): void;                     // Removes commands, descriptions, and middleware.
```

## Full example

```php
<?php
require_once __DIR__ . '/autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;

$bot = new TelegramBot();

$bot->commands()
    ->register('start', function ($bot, $chatId, $args) {
        $bot->sendMessage(
            $chatId,
            'Welcome! Try /help.'
        );
    }, 'Start the bot')
    ->register('echo', function ($bot, $chatId, $args) {
        $bot->sendMessage(
            $chatId,
            implode(' ', $args) ?: '(nothing to echo)'
        );
    }, 'Echo back your text')
    ->register('help', function ($bot, $chatId, $args) {
        $bot->commands()->sendHelp($chatId);
    }, 'Show this help message')
    ->setDefault(function ($bot, $chatId, $command, $args) {
        $bot->sendMessage(
            $chatId,
            "Unknown command: /{$command}"
        );
    });

$bot->processWebhook(function (array $update) use ($bot) {
    $bot->commands()->handleUpdate($update);
});
```

---

[← Previous: Media & Files](09-media-and-files.md) | [Documentation Home](README.md) | [Next: Webhooks →](11-webhooks.md)
