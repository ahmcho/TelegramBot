# Extending the Codebase

[← Back to CLAUDE.md](../../CLAUDE.md)

## Where Logic Lives

**API Layer** (`ApiService`): the one route to Telegram. `call(ApiMethod, array)` sends the request, logs it, and returns Telegram's `result`. No domain logic lives here.

**Typed methods** (`src/Bot/Traits/SendsMessages.php`, `SendsMedia.php`, and `TelegramBot.php`): the common Telegram methods, such as `sendMessage()`, `sendPhoto()`, `editMessageText()`, `sendMediaGroup()`. Each one takes required parameters as positional arguments, takes optional ones as `$options`, and calls `$this->apiService->call()`. Send methods escape MarkdownV2 `text` and `caption` when `parse_mode` is `MarkdownV2`. Bulk fan-out (`sendBulk`, `broadcast`) goes through `BulkOperationManager`.

**Service Layer** (`src/Api/Methods/`): helpers that are not Telegram methods.

- `MediaService`: `getFileDownloadUrl()`
- `InlineService`: builders for inline query results (pure arrays, no HTTP)

A Telegram method with no escaping, upload, or fan-out logic gets no typed method. Callers use `api()->call(ApiMethod::X, $params)`.

**Facade Layer** (`TelegramBot`): the entry point. It exposes `api()`, `media()`, `inline()`, `formatter()`, `commands()`, `getLogger()`, the typed methods, the webhook helpers, and `executeWithRetry()`.

## What to Avoid

- Creating a service class that only forwards to `ApiService::call()`. Add the enum case and call it through `api()`.
- Instantiating services directly. Use the `TelegramBot` accessors and typed methods.
- Calling `api()->call()` to send text that should be escaped, when `sendMessage()` or `sendPhoto()` does the escaping. The raw route never escapes.
- Hardcoding tokens or configuration.
- Mixing HTTP concerns into service classes. Services talk to `ApiService`, never to the HTTP client.
- Adding a null check around the logger. `getLogger()` and the injected logger are never null.

## How to Extend Safely

**Adding a Telegram method (the common case):**

1. Add a case to `ApiMethod` (`src/Enums/ApiMethod.php`) with the exact Telegram method name as its backing value.
2. Call it with `$bot->api()->call(ApiMethod::NewMethod, $params)`.
3. Add a test that routes it through `ApiService` with a `MockHttpClient`. See [../../docs/21-testing.md](../../docs/21-testing.md).
4. Document the case in the matching `docs/NN-*.md` page, in the same commit.

**Adding a typed method (only when escaping, uploads, or fan-out are needed):**

Add it to the matching trait (`SendsMessages.php` or `SendsMedia.php`), or to `TelegramBot.php` for a single method. Use the same shape as `sendPhoto()`: required parameters positional, `$options` merged first, then the positional fields set last so `$options` cannot override them. Call `$this->apiService->call(ApiMethod::X, $params)`. Escaping, if any, goes through `$this->escapeForMarkdownV2()`. Add a unit test in `tests/Unit/Bot/SendMethodsTest.php` that checks the endpoint, required params, option merging, and escaping, and a docs page entry in the matching `docs/NN-*.md` file.

**Using a custom HTTP client:**

```php
$httpClient = new CustomHttpClient();    // implements HttpClientInterface
$config = new BotConfig(token: 'your_token');
$bot = new TelegramBot(null, $config, $httpClient);
```

## Code Conventions

| Type       | Convention           |
| ---------- | -------------------- |
| Classes    | PascalCase           |
| Methods    | camelCase            |
| Properties | camelCase            |
| Constants  | SCREAMING_SNAKE_CASE |

- One class per file, filename matches class name
- Namespace matches directory structure under `AhmCho\Telegram`
- `declare(strict_types=1);` at top of every file
- Public methods have type annotations. Complex arrays use `@param array<key, type>`
