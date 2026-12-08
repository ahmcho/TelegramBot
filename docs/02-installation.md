[← Documentation Home](README.md)

# Installation

## 1. Get the code

The framework has no Composer registry package yet. Clone the repository or copy the code into your project.

```bash
git clone https://github.com/ahmcho/TelegramBot.git tg-bots
cd tg-bots
```

To add the framework to an existing project, copy the `src/` directory and `autoload.php` into your project. Keep the same folder structure.

## 2. Load the classes

Choose one autoloader. Use Option A if your project does not use Composer. Use Option B if it does.

### Option A: the built-in autoloader

Each script requires `autoload.php` once:

```php
<?php
require_once __DIR__ . '/autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;

$bot = new TelegramBot();
```

`autoload.php` is a PSR-4 autoloader. It maps the `AhmCho\Telegram\` namespace to the `src/` directory. The framework has no runtime dependencies, so the autoloader does nothing else.

### Option B: Composer

The `composer.json` in this repository defines this PSR-4 mapping:

```json
"autoload": {
    "psr-4": {
        "AhmCho\\Telegram\\": "src/"
    }
}
```

Add the same mapping to the `composer.json` of your project. Point it at the `src/` directory of this repository. Then run `composer dump-autoload` and require `vendor/autoload.php`.

The `require-dev` packages (`phpunit`, `phpstan`, `rector`, `squizlabs/php_codesniffer`, and `phpdocumentor/phpdocumentor`) are for contributors. You do not need them to use the framework.

## 3. Get a bot token

Telegram issues a bot token through [@BotFather](https://t.me/BotFather):

1. Open a chat with `@BotFather`.
2. Send `/newbot`. Follow the prompts.
3. Choose a name and a username that ends in `bot`.
4. BotFather sends a token. It looks like `123456789:AAHn2sSp9nkOb2rc5tCFqADi0eKfxvHIzYs`. Copy it.

## 4. Configure your environment

Copy the example environment file:

```bash
cp .env.example .env
```

Add your token to `.env`:

```dotenv
# .env
TELEGRAM_BOT_TOKEN=123456789:AAHn2sSp9nkOb2rc5tCFqADi0eKfxvHIzYs

# Optional. Required when you deploy a webhook. See docs/11-webhooks.md.
# TELEGRAM_WEBHOOK_SECRET=some-long-random-string
```

`TELEGRAM_BOT_TOKEN` is required unless you pass the token to `TelegramBot` yourself. `TelegramBot` reads `.env` only when you pass neither a token nor a `BotConfig`. See [Configuration](03-configuration.md) for the search order.

The framework does not read `TELEGRAM_VERIFY_SSL`. To turn off certificate checks in local development, set `verifySsl` in `BotConfig`.

**Do not commit your real `.env` file.** The `.gitignore` file excludes `.env`. Only `.env.example`, which contains placeholder values, is tracked.

## 5. Verify the setup

```php
<?php
require_once __DIR__ . '/autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Enums\ApiMethod;

$bot = new TelegramBot();
$me = $bot->api()->call(ApiMethod::GetMe);

echo "Bot username: @{$me['username']}\n";
```

The script prints your bot username. If it throws an exception, read [Error Handling](18-error-handling.md) to learn what the exception means. The most common causes are an invalid token and no network route to `api.telegram.org`.

## Directory layout

```
tg-bots/
├── autoload.php        # PSR-4 autoloader (Option A above)
├── .env.example        # Copy to .env and add your token
├── src/                # The framework code
├── public/webhook.php  # Webhook endpoint (see docs/11-webhooks.md)
├── examples/           # Runnable example scripts
└── tests/              # PHPUnit tests
```

The facade is `src/Bot/TelegramBot.php`. The typed send methods are in `src/Bot/Traits/`. The media and inline helpers are in `src/Api/Methods/`. See [The Bot Facade](05-the-bot-facade.md) for a map of the code.

---

[← Previous: Introduction](01-introduction.md) | [Documentation Home](README.md) | [Next: Configuration →](03-configuration.md)
