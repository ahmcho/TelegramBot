# Extending the Codebase

[← Back to CLAUDE.md](../../CLAUDE.md)

## Where Logic Lives

**API Layer** (`ApiService`): the one route to Telegram. `call(ApiMethod, array)` sends the request, logs it, and returns Telegram's `result`. No domain logic lives here.

**Service Layer** (`src/Api/Methods/`): only where a method needs behavior beyond forwarding parameters.

- `MessageService`: MarkdownV2 auto-escaping for `text` and edits, bulk fan-out (`sendBulk`, `broadcast`)
- `MediaService`: caption auto-escaping, album uploads (`CURLFile` hoisting), download URLs
- `InlineService`: builders for inline query results (pure arrays, no HTTP)

A method with no such behavior does not get a service class. Callers use `api()->call(ApiMethod::X, $params)`.

**Facade Layer** (`TelegramBot`): the entry point. It exposes `api()`, the service accessors, `formatter()`, `commands()`, `getLogger()`, the webhook helpers, and `executeWithRetry()`.

## What to Avoid

- Creating a service class that only forwards to `ApiService::call()`. Add the enum case and call it through `api()`.
- Instantiating services directly. Use the `TelegramBot` accessors.
- Calling `api()->call()` to send text that should be escaped, when `messages()` or `media()` does the escaping. The raw route never escapes.
- Hardcoding tokens or configuration.
- Mixing HTTP concerns into service classes. Services talk to `ApiService`, never to the HTTP client.
- Adding a null check around the logger. `getLogger()` and the injected logger are never null.

## How to Extend Safely

**Adding a Telegram method (the common case):**

1. Add a case to `ApiMethod` (`src/Enums/ApiMethod.php`) with the exact Telegram method name as its backing value.
2. Call it with `$bot->api()->call(ApiMethod::NEW_METHOD, $params)`.
3. Add a test that routes it through `ApiService` with a `MockHttpClient`. See [../../docs/21-testing.md](../../docs/21-testing.md).
4. Document the case in the matching `docs/NN-*.md` page, in the same commit.

**Adding behavior to a method (only when needed):**

Create a service only when the method needs logic (escaping, fan-out, file handling, result building). Extend `BaseService`, which owns the `ApiService` dependency and provides `call()`, so the new service needs no constructor of its own:

```php
<?php
declare(strict_types=1);

namespace AhmCho\Telegram\Api\Methods;

use AhmCho\Telegram\Enums\ApiMethod;

final class PollService extends BaseService
{
    public function sendEscapedPoll(array $params): array
    {
        // ... the logic that justifies a service ...
        return $this->call(ApiMethod::SEND_POLL, $params);
    }
}
```

Then wire it into `TelegramBot`: add a private property, build it in the constructor from `$this->apiService`, and add a `public function` accessor. Add tests for the logic, and keep the facade tests in step.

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
