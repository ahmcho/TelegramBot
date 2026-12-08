[← Documentation Home](README.md)

# Keyboards

Telegram supports two kinds of keyboards that attach to a message:

- **Inline keyboards** appear under the message. A tap sends a `callback_query` update to your bot.
- **Reply keyboards** replace the keyboard that the user sees. A tap sends a text message.

The framework provides a builder for each kind.

## Inline keyboards

```php
use AhmCho\Telegram\Keyboard\InlineKeyboardBuilder;
use AhmCho\Telegram\Keyboard\Button;

$keyboard = InlineKeyboardBuilder::create()
    ->addRow(
        Button::callback('Button 1', 'data_1'),
        Button::url('Google', 'https://google.com')
    )
    ->addRow(
        Button::callback('Button 2', 'data_2')
    )
    ->build(); // Returns a JSON string for reply_markup.

$bot->sendMessage(
    $chatId,
    'Pick one',
    [
        'reply_markup' => $keyboard,
    ]
);
```

`addRow()` adds one row. Call it once for each row. `build()` returns the JSON string for `reply_markup`. `toArray()` returns the PHP array. Use `toArray()` only when you must change the array before you encode it.

### Button types

```text
Button::callback(string $text, string $data);                    // Sends a callback query with this data.
Button::url(string $text, string $url);                          // Opens a URL.
Button::switchInline(string $text, string $query = '');          // Opens inline mode in another chat.
Button::switchInlineCurrent(string $text, string $query = '');   // Opens inline mode in the current chat.
Button::text(string $text);                                      // Plain text for reply keyboards. See below.
```

### Handle a button tap

A tap on an inline button sends a `callback_query` update. It is not a message. Answer every callback query. If you do not, the user's app shows a loading indicator until the query times out. [Chats & Administration](12-chats-and-administration.md) describes `answerCallbackQuery()`.

```php
use AhmCho\Telegram\Enums\ApiMethod;

$bot->processWebhook(function (array $update) use ($bot) {
    if (!isset($update['callback_query'])) {
        return;
    }

    $query = $update['callback_query'];
    $chatId = $query['message']['chat']['id'];
    $data = $query['data']; // For example, "data_1".

    // Answer every callback query, even when you send no message.
    $bot->api()->call(ApiMethod::AnswerCallbackQuery, ['callback_query_id' => $query['id']]);

    $bot->sendMessage(
        $chatId,
        "You picked: {$data}"
    );
});
```

## Reply keyboards

```php
use AhmCho\Telegram\Keyboard\ReplyKeyboardBuilder;
use AhmCho\Telegram\Keyboard\ReplyKeyboardOptions;
use AhmCho\Telegram\Keyboard\Button;

$options = new ReplyKeyboardOptions(
    resizeKeyboard: true,   // Shrinks the keyboard to fit the buttons.
    oneTimeKeyboard: true,  // Hides the keyboard after one use.
    selective: false,       // Shows the keyboard to selected users only. Rarely needed.
    isPersistent: false     // Keeps the keyboard visible after oneTimeKeyboard hides it.
);

$keyboard = ReplyKeyboardBuilder::create($options)
    ->addRow(Button::text('Option 1'), Button::text('Option 2'))
    ->addRow(Button::text('Option 3'))
    ->build();

$bot->sendMessage(
    $chatId,
    'Choose an option:',
    [
        'reply_markup' => $keyboard,
    ]
);
```

`ReplyKeyboardBuilder::addRow()` accepts `Button` objects. It uses only the `text` value. `Button::callback()` loses its data, and `Button::url()` loses its URL. Use `Button::text()` for reply keyboards.

When the user taps a reply button, the app sends a text message with the button label as the text. Handle it like any other message:

```php
if (($update['message']['text'] ?? null) === 'Option 1') {
    // Handle the choice.
}
```

### ReplyKeyboardOptions defaults

All four options default to `false` (`src/Keyboard/ReplyKeyboardOptions.php`). Set only the options that you need.

## Remove a keyboard

Telegram provides the `remove_keyboard` markup. It hides a reply keyboard. The framework does not provide a builder for it. Send the markup as JSON:

```php
$bot->sendMessage(
    $chatId,
    'Keyboard removed.',
    [
        'reply_markup' => json_encode(['remove_keyboard' => true]),
    ]
);
```

## Under the hood

Both builders implement `KeyboardBuilderInterface`. Each `build()` returns a JSON string.

- `InlineKeyboardBuilder::toArray()` returns `['inline_keyboard' => ...]`. Each button comes from `Button::toArray()` (`src/Keyboard/Button.php`). A button array contains `text` and one of `url`, `callback_data`, `switch_inline_query`, or `switch_inline_query_current_chat`.
- `ReplyKeyboardBuilder::toArray()` returns `keyboard`, `resize_keyboard`, `one_time_keyboard`, `selective`, and `is_persistent`. Each button in `keyboard` is an object with one key: `{"text": ...}`.

Use `toArray()` only when you must inspect or change the keyboard before you encode it.

---

[← Previous: Formatting Text](07-formatting-text.md) | [Documentation Home](README.md) | [Next: Media & Files →](09-media-and-files.md)
