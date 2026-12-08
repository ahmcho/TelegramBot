[← Documentation Home](README.md)

# Media & Files

The typed facade methods `sendPhoto()`, `sendDocument()`, `sendVideo()`,
`sendAudio()`, `sendVoice()`, `sendAnimation()`, `sendSticker()`, and
`sendMediaGroup()` send media. Captions get MarkdownV2 auto-escaping, and
albums accept local file uploads. Locations, venues, contacts, polls, and
dice are typed too. `getFile()` resolves a file for download, and
`media()->getFileDownloadUrl()` builds the URL. Any other Telegram method goes
through `$bot->api()->call()`. The examples assume
`use AhmCho\Telegram\Enums\ApiMethod;` where they use `api()`. This page also covers
media groups (albums) and downloading files the bot
receives.

## The three ways to reference media

Every media-sending method accepts the media itself in one of three forms:

1. **A `file_id` string** — the fastest option, reusing a file Telegram
   already has cached from a previous upload.
2. **A URL string** — Telegram fetches the file itself.
3. **A `CURLFile`** — uploads a file from your local filesystem.

```php
// file_id (fastest — no upload happens)
$bot->sendPhoto(
    $chatId,
    'AgACAgIAAxk...'
);

// URL (Telegram fetches it)
$bot->sendPhoto(
    $chatId,
    'https://example.com/cat.jpg'
);

// Local file upload
$bot->sendPhoto(
    $chatId,
    new CURLFile('/path/to/local/cat.jpg')
);
```

## Sending each media type

```php
$bot->sendPhoto(
    $chatId,
    $photo,
    [
        'caption' => 'A cat',
    ]
);
$bot->sendDocument(
    $chatId,
    $file
);
$bot->sendVideo(
    $chatId,
    $video
);
$bot->sendAudio(
    $chatId,
    $audio,
    [
        'title' => 'Song',
        'performer' => 'Artist',
    ]
);
$bot->sendVoice(
    $chatId,
    $voiceNote
);
$bot->sendAnimation(
    $chatId,
    $gif
);
$bot->sendSticker($chatId, $stickerFileId);
$bot->sendLocation($chatId, 51.5, -0.12);
$bot->sendVenue($chatId, 51.5, -0.12, 'Big Ben', 'London');
$bot->sendContact($chatId, '+1234567890', 'Alice');
$bot->sendDice($chatId, ['emoji' => '🎲']);
$bot->sendPoll($chatId, 'Pick one', [['text' => 'A'], ['text' => 'B']]);
```

### Caption auto-escaping

Every method that accepts a `caption` (`sendPhoto`, `sendDocument`,
`sendVideo`, `sendAudio`, `sendVoice`, `sendAnimation`) auto-escapes it the
same way `sendMessage()` escapes `text`, only when `parse_mode => 'MarkdownV2'`
is set. `sendMediaGroup()` does not escape item captions. See
[Formatting Text](07-formatting-text.md) for the full explanation of what
auto-escaping does and does not cover. To skip escaping, call the method
through `$bot->api()->call()` with your already-escaped caption, or omit
`parse_mode`.

## Sending an album (media group)

`sendMediaGroup()` sends 2–10 photos/videos/documents/audios as a single
album:

```php
$bot->sendMediaGroup(
    $chatId,
    [
        ['type' => 'photo',    'media' => 'file_id_or_url', 'caption' => 'First item'],
        ['type' => 'video',    'media' => 'file_id_or_url', 'width' => 1280, 'height' => 720],
        ['type' => 'audio',    'media' => 'file_id_or_url', 'title' => 'Song', 'performer' => 'Artist'],
        ['type' => 'document', 'media' => 'file_id_or_url'],
    ]
);
// Returns an array of Message objects, one per media item.
```

Each element is an `InputMedia*` array with at minimum `type` and `media`.
Only the **first** item's `caption`/`parse_mode` is shown as the album's
caption in the chat — Telegram ignores captions on the rest.

### Uploading local files in a media group

Pass a `CURLFile` as an item's `media` (or `thumbnail`) value:

```php
$bot->sendMediaGroup(
    $chatId,
    [
        ['type' => 'photo', 'media' => new CURLFile('/path/to/photo1.jpg'), 'caption' => 'Local photo'],
        ['type' => 'photo', 'media' => new CURLFile('/path/to/photo2.jpg')],
    ]
);
```

Telegram requires local files inside a media group to be referenced by an
`attach://<name>` string within the JSON-encoded `media` array, with the
actual file bytes sent as a separate multipart field named `<name>` — not
embedded directly. You never have to build that yourself:
`sendMediaGroup()` extracts each `CURLFile` into a
`media_attach_N` field and rewrites the reference to `attach://media_attach_N`
before the request is sent (`src/Bot/Traits/SendsMedia.php`). The bot's
HTTP client then builds the multipart body. See [HTTP Clients](20-http-clients.md).

## Downloading a file the bot received

When a user sends your bot a photo, document, or voice note, the update
contains a `file_id`, not the file's bytes. Resolving it to an actual
download takes two steps:

```php
// 1. Resolve the file_id to a file_path
$file = $bot->getFile($incomingFileId);
// $file = ['file_id' => ..., 'file_unique_id' => ..., 'file_size' => ..., 'file_path' => 'photos/file_123.jpg']

// 2. Build the full download URL
$url = $bot->media()->getFileDownloadUrl($file['file_path']);
// => "https://api.telegram.org/file/bot<TOKEN>/photos/file_123.jpg"

// Download it however you like
file_put_contents('/local/path/file.jpg', file_get_contents($url));
```

`getFileDownloadUrl()` builds the URL using the same API base URL and
token from your `BotConfig` — if you've pointed the bot at a self-hosted
Bot API server via a custom `apiUrl`, the download URL is built from that
same base, not hardcoded to `api.telegram.org`
(`src/Api/Methods/MediaService.php`).

**Telegram file size limits:** bots can download files up to 20 MB via
this method. Larger files require a self-hosted Bot API server (outside
the scope of this framework's defaults).

## Custom emoji stickers

```php
$bot->api()->call(ApiMethod::GetCustomEmojiStickers, ['custom_emoji_ids' => ['5397274858228847992']]);
```

## Method reference

| Call | Returns |
|---|---|
| `sendPhoto`, `sendDocument`, `sendVideo`, `sendAudio`, `sendVoice`, `sendAnimation` | `array` (Message), auto-escapes caption |
| `sendSticker(int\|string $chatId, string\|\CURLFile $sticker, array $options = []): array` | `array` (Message) |
| `sendMediaGroup(int\|string $chatId, array $media, array $options = []): array` | Array of Message objects, uploads local `CURLFile`s |
| `sendLocation`, `sendVenue`, `sendContact`, `sendPoll`, `sendDice` | `array` (Message) |
| `media()->getFileDownloadUrl(string $filePath): string` | Full HTTPS download URL |
| `api()->call(ApiMethod::GetCustomEmojiStickers, ...)` | Array of Sticker objects |
| `getFile(string $fileId): array` | File object (includes `file_path`) |

---

[← Previous: Keyboards](08-keyboards.md) | [Documentation Home](README.md) | [Next: Commands →](10-commands.md)
