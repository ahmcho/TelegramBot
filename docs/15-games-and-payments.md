[← Documentation Home](README.md)

# Games & Payments

Games and payments use `$bot->api()->call()`. They cover Telegram's HTML5 game platform and its invoice API. The examples assume this import:

```php
use AhmCho\Telegram\Enums\ApiMethod;
```

## Send a game

You register an HTML5 game with `@BotFather` and give it a short name. Send the game to a chat with that name:

```php
$message = $bot->api()->call(ApiMethod::SendGame, [
    'chat_id' => $chatId,
    'game_short_name' => 'my_registered_game',
]);
```

The message has a Play button that opens the game. `$bot->inline()->createGame()` is different. See [Polls, Inline Mode & Topics](13-polls-inline-topics.md). It builds only the inline search result, which appears when a user searches for a game with `@yourbot query`. `ApiMethod::SendGame` posts a game message to a chat.

## Manage scores

```php
$bot->api()->call(ApiMethod::SetGameScore, [
    'user_id' => $userId,
    'score' => 100,
    'chat_id' => $chatId,
    'message_id' => $gameMessageId,
]);

$highScores = $bot->api()->call(ApiMethod::GetGameHighScores, [
    'user_id' => $userId,
    'chat_id' => $chatId,
    'message_id' => $gameMessageId,
]);
```

Both methods need exactly one of two identifiers. Use `chat_id` with `message_id`, or use `inline_message_id`. Use `inline_message_id` when the game message came from inline mode. Telegram rejects a request that has both identifiers or neither.

`setGameScore()` returns the edited `Message` object. It returns `true` when Telegram cannot edit the message, for example when the message was sent inline.

## Send an invoice

```php
$bot->api()->call(ApiMethod::SendInvoice, [
    'chat_id' => $chatId,
    'title' => 'Premium Subscription',
    'description' => 'One month of premium features',
    'payload' => 'premium_sub_' . $userId, // Your own tracking string. The user does not see it.
    'provider_token' => 'your-payment-provider-token',
    'currency' => 'USD',
    'prices' => [
        ['label' => 'Premium Subscription', 'amount' => 999], // The amount uses the smallest currency unit. 999 is $9.99.
    ],
]);
```

Telegram returns `payload` unchanged in the `successful_payment` update. Use it to identify the purchase without another lookup.

### Telegram Stars payments

To sell an item with Telegram Stars, you do not need an external payment provider. Set `provider_token` to an empty string, and set `currency` to `XTR`:

```php
$bot->api()->call(ApiMethod::SendInvoice, [
    'chat_id' => $chatId,
    'title' => 'Unlock Feature',
    'description' => 'Unlocks the pro feature permanently',
    'payload' => 'unlock_feature_' . $userId,
    'provider_token' => '',
    'currency' => 'XTR',
    'prices' => [['label' => 'Unlock Feature', 'amount' => 50]], // 50 Telegram Stars
]);
```

### Handle a completed payment

After the user pays, the incoming `message` update contains a `successful_payment` field. The framework does not wrap this field in a method. Read it from the update:

```php
$bot->processWebhook(function (array $update) use ($bot) {
    $payment = $update['message']['successful_payment'] ?? null;

    if ($payment !== null) {
        $payload = $payment['invoice_payload']; // The tracking string from sendInvoice().
        // Grant the item that $payload describes.
    }
});
```

Before Telegram completes a payment, it sends a `pre_checkout_query`. The bot must answer it within 10 seconds:

```php
$bot->api()->call(ApiMethod::AnswerPreCheckoutQuery, [
    'pre_checkout_query_id' => $update['pre_checkout_query']['id'],
    'ok' => true,
]);
```

## Method reference

| `ApiMethod` case | Telegram API method | Notes |
|---|---|---|
| `SendGame` | `sendGame` | Sends a game message |
| `SetGameScore` | `setGameScore` | Returns `Message` or `true` |
| `GetGameHighScores` | `getGameHighScores` | Array of `GameHighScore` |
| `SendInvoice` | `sendInvoice` | Use currency `XTR` and an empty `provider_token` for Telegram Stars |
| `AnswerPreCheckoutQuery` | `answerPreCheckoutQuery` | Must be sent within 10 seconds of the `pre_checkout_query` |

---

[← Previous: Invite Links](14-invite-links.md) | [Documentation Home](README.md) | [Next: Bulk Operations & Broadcasting →](16-bulk-operations.md)
