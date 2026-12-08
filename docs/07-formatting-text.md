[← Documentation Home](README.md)

# Formatting Text

Telegram supports three text formats: `Markdown` (legacy), `MarkdownV2`, and `HTML`. You select the format with the `parse_mode` parameter. The framework provides `TextFormatterInterface`. Use it to build formatted text without writing the escape rules by hand.

## The two formatters

```php
use AhmCho\Telegram\Formatting\MarkdownV2Formatter;
use AhmCho\Telegram\Formatting\HtmlFormatter;
```

Both formatters implement `TextFormatterInterface` (`src/Formatting/TextFormatterInterface.php`):

```php
interface TextFormatterInterface
{
    public function escape(string $text): string;
    public function bold(string $text): string;
    public function italic(string $text): string;
    public function underline(string $text): string;
    public function strikethrough(string $text): string;
    public function code(string $text): string;
    public function pre(string $text): string;
    public function link(string $text, string $url): string;
    public function mention(string $text, string $username): string;
    public function hashtag(string $tag): string;
}
```

`$bot->formatter()` returns a `MarkdownV2Formatter`. This is the only formatter that `TelegramBot` creates. To format text as HTML, create an `HtmlFormatter` yourself.

```php
$f = $bot->formatter();

$f->bold('text');           // *text*
$f->italic('text');         // _text_
$f->underline('text');      // __text__
$f->strikethrough('text');  // ~text~
$f->code('text');           // `text`
$f->pre('text');            // ```\ntext\n```
$f->link('Google', 'https://google.com');
$f->mention('Ahmad', '123456789'); // Links to tg://user?id=123456789. The second argument is a numeric user ID.
$f->hashtag('news');        // #news
```

```php
use AhmCho\Telegram\Formatting\HtmlFormatter;

$f = new HtmlFormatter();
$f->bold('text');          // <b>text</b>
$f->italic('text');        // <i>text</i>
$f->underline('text');     // <u>text</u>
$f->strikethrough('text'); // <s>text</s>
$f->code('text');          // <code>text</code>
$f->pre('text');           // <pre>text</pre>
```

The builder methods escape their text argument. Two methods do not: `HtmlFormatter::pre()` and `HtmlFormatter::hashtag()`. Call `escape()` on the text before you pass it to these methods.

## MarkdownV2Formatter::escape()

MarkdownV2 needs a backslash before each of these 18 characters when the character is literal text. The characters are in `src/Formatting/MarkdownV2Formatter.php`:

```text
_ * [ ] ( ) ~ ` > # + - = | { } . !
```

```php
$f = new MarkdownV2Formatter();
$f->escape('Price: $5.99 (limited time!)');
// Returns: Price: $5\.99 \(limited time\!\)
```

`escape()` replaces each special character in one pass. It also escapes the backslash, so text that already contains backslashes is handled correctly.

`pre()` escapes only the backtick and the backslash. Telegram treats every other character inside a `pre` block as literal text.

## HtmlFormatter::escape()

`escape()` calls `htmlspecialchars()` with `ENT_QUOTES | ENT_HTML5`. This stops Telegram's HTML parser from reading user text as markup.

## Auto-escaping or manual formatting

You can format text in two ways. Know which way your code uses.

1. **Auto-escaping.** Set `parse_mode` to `MarkdownV2` and call `sendMessage()`. The framework escapes the whole `text` value. The framework sends none of the text as formatting. This works for plain user text. It does not work when part of the text must be bold.

   ```php
   // The asterisks appear as plain text.
   $bot->sendMessage($chatId, "Hello *world*", [
       'parse_mode' => 'MarkdownV2',
   ]);
   ```

2. **Manual formatting.** Build the text with the formatter. Escape only the user data, not your own formatting markers. Send the text with an API call. An API call does not escape the text.

   ```php
   $f = $bot->formatter();
   $text = $f->bold('Hello') . ' ' . $f->escape($userSuppliedWord);

   $bot->api()->call(ApiMethod::SendMessage, [
       'chat_id' => $chatId,
       'text' => $text,
       'parse_mode' => 'MarkdownV2',
   ]);
   // "Hello" is bold. $userSuppliedWord is escaped but not bold.
   ```

Mixing the two methods causes two common bugs. If you call `sendMessage()` with text that contains your own formatting markers, the framework escapes the markers, and they stop working. If you call an API call with unescaped user text, Telegram can return a 400 error. The user can also add formatting that you did not intend.

## The ParseMode enum

`src/Enums/ParseMode.php` defines the three modes as a backed enum:

```php
enum ParseMode: string
{
    case Markdown = 'Markdown';
    case MarkdownV2 = 'MarkdownV2';
    case Html = 'HTML';
}
```

The framework compares the `parse_mode` value with `ParseMode::MarkdownV2->value` to decide whether to escape. In your own code, use the enum instead of the string `'MarkdownV2'`:

```php
use AhmCho\Telegram\Enums\ParseMode;

$bot->sendMessage(
    $chatId,
    $text,
    [
        'parse_mode' => ParseMode::MarkdownV2->value,
    ]
);
```

## Legacy Markdown

The legacy `Markdown` mode has escape rules that differ from `MarkdownV2`. The framework escapes text only for `MarkdownV2`. If you send `Markdown` text, escape it yourself. Telegram recommends `MarkdownV2` for new code.

---

[← Previous: Sending Messages](06-sending-messages.md) | [Documentation Home](README.md) | [Next: Keyboards →](08-keyboards.md)
