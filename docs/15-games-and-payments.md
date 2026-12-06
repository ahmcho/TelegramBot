[← Documentation Home](README.md)

# Games & Payments

Games and payments are plain `$bot->api()->call()` methods. They cover
Telegram's HTML5 game platform and its invoicing API. The examples assume
`use AhmCho\Telegram\Enums\ApiMethod;`.

## Sending a game

Telegram games are HTML5 games registered with `@BotFather` under a
"short name." Once registered, send one into a chat with:

```php
$message = $bot->api()->call(ApiMethod::SEND_GAME, [
    'chat_id' => $chatId,
    'game_short_name' => 'my_registered_game',
]);
```

This sends a message with a "Play" button that opens your game.
`$bot->inline()->createGame()` (see
[Polls, Inline Mode & Topics](13-polls-inline-topics.md)) is different. It only
builds the inline-search-result payload shown when a user searches for a game
via `@yourbot query`. It does not post a game message. `ApiMethod::SEND_GAME`
is what posts one to a chat.

## Managing scores

```php
$bot->api()->call(ApiMethod::SET_GAME_SCORE, [
    'user_id' => $userId,
    'score' => 100,
    'chat_id' => $chatId,
    'message_id' => $gameMessageId,
]);

$highScores = $bot->api()->call(ApiMethod::GET_GAME_HIGH_SCORES, [
    'user_id' => $userId,
    'chat_id' => $chatId,
    'message_id' => $gameMessageId,
]);
```

Both methods require **exactly one** of `chat_id` + `message_id`, or
`inline_message_id` — use the latter if the game message was sent via
inline mode rather than directly to a chat. Passing both, or neither, is
rejected by Telegram.

`setGameScore()` returns the updated `Message` object, or `true` if the
game message can't be edited (for example, if it was sent inline).

## Sending an invoice

```php
$bot->api()->call(ApiMethod::SEND_INVOICE, [
    'chat_id' => $chatId,
    'title' => 'Premium Subscription',
    'description' => 'One month of premium features',
    'payload' => 'premium_sub_' . $userId, // your own internal tracking string, not shown to the user
    'provider_token' => 'your-payment-provider-token',
    'currency' => 'USD',
    'prices' => [
        ['label' => 'Premium Subscription', 'amount' => 999], // amount is in the smallest currency unit — 999 = $9.99
    ],
]);
```

`payload` is yours to define — Telegram passes it back unchanged in the
`successful_payment` update so you can identify what was purchased without
a separate lookup.

### Telegram Stars payments

For in-app purchases paid with Telegram's own Stars currency (no external
payment provider needed), omit `provider_token` (or pass an empty string)
and use currency `XTR`:

```php
$bot->api()->call(ApiMethod::SEND_INVOICE, [
    'chat_id' => $chatId,
    'title' => 'Unlock Feature',
    'description' => 'Unlocks the pro feature permanently',
    'payload' => 'unlock_feature_' . $userId,
    'provider_token' => '',
    'currency' => 'XTR',
    'prices' => [['label' => 'Unlock Feature', 'amount' => 50]], // 50 Telegram Stars
]);
```

### Handling the completed payment

Telegram sends a `successful_payment` field inside a `message` update once
the user pays — there's no dedicated service method for this since it's
just data you read off the incoming update, not an action you call:

```php
$bot->processWebhook(function (array $update) use ($bot) {
    $payment = $update['message']['successful_payment'] ?? null;

    if ($payment !== null) {
        $payload = $payment['invoice_payload']; // your own tracking string from sendInvoice()
        // ... grant whatever $payload represents ...
    }
});
```

Telegram also requires bots to answer a `pre_checkout_query` (sent right
before payment is finalized) within 10 seconds:

```php
$bot->api()->call(ApiMethod::ANSWER_PRE_CHECKOUT_QUERY, [
    'pre_checkout_query_id' => $update['pre_checkout_query']['id'],
    'ok' => true,
]);
```

## Method reference

| `ApiMethod` case | Telegram API method | Notes |
|---|---|---|
| `SEND_GAME` | `sendGame` | Sends an actual game message |
| `SET_GAME_SCORE` | `setGameScore` | Returns `Message` or `true` |
| `GET_GAME_HIGH_SCORES` | `getGameHighScores` | Array of `GameHighScore` |
| `SEND_INVOICE` | `sendInvoice` | Use currency `XTR` + empty `provider_token` for Telegram Stars |
| `ANSWER_PRE_CHECKOUT_QUERY` | `answerPreCheckoutQuery` | Required within 10 seconds of a `pre_checkout_query` |

---

[← Previous: Invite Links](14-invite-links.md) | [Documentation Home](README.md) | [Next: Bulk Operations & Broadcasting →](16-bulk-operations.md)
