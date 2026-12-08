[← Documentation Home](README.md)

# Media & Files

The send methods `sendPhoto()`, `sendDocument()`, `sendVideo()`, `sendAudio()`, `sendVoice()`, `sendAnimation()`, `sendSticker()`, and `sendMediaGroup()` send media. The methods `sendLocation()`, `sendVenue()`, `sendContact()`, `sendPoll()`, and `sendDice()` send the other message types. `getFile()` returns the file information for a file that the bot received. `media()->getFileDownloadUrl()` builds the download URL. Any other Telegram method uses an API call, `$bot->api()->call()`. The examples that use `api()` assume this import:

```php
use AhmCho\Telegram\Enums\ApiMethod;
```

## Three ways to reference media

Each media method accepts the media in one of three forms:

1. **A `file_id` string.** This is the fastest form. Telegram already stores the file from an earlier upload, so the framework uploads nothing.
2. **A URL string.** Telegram downloads the file from the URL.
3. **A `CURLFile`.** The framework uploads a file from your local disk.

```php
// file_id: no upload happens.
$bot->sendPhoto(
    $chatId,
    'AgACAgIAAxk...'
);

// URL: Telegram downloads the file.
$bot->sendPhoto(
    $chatId,
    'https://example.com/cat.jpg'
);

// Local file: the framework uploads the file.
$bot->sendPhoto(
    $chatId,
    new CURLFile('/path/to/local/cat.jpg')
);
```

## Send each media type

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
$bot->sendPoll($chatId, 'Pick one', ['A', 'B']);
```

### Caption escaping

`sendPhoto()`, `sendDocument()`, `sendVideo()`, `sendAudio()`, `sendVoice()`, and `sendAnimation()` escape the `caption` when `parse_mode` is `MarkdownV2`. The rule is the same as for `text` in [Sending Messages](06-sending-messages.md). `sendMediaGroup()` does not escape the captions of its items. To send a caption without escaping, call the method through `$bot->api()->call()`. You can also omit `parse_mode`. See [Formatting Text](07-formatting-text.md) for details.

## Send an album

`sendMediaGroup()` sends an album of 2 to 10 photos, videos, documents, or audio files as one message:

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
// Returns an array of Message objects, one for each item.
```

Each item is an `InputMedia` array. The array must contain `type` and `media`. Telegram shows the caption of the first item as the album caption.

### Upload local files in an album

Pass a `CURLFile` as the `media` value or the `thumbnail` value of an item:

```php
$bot->sendMediaGroup(
    $chatId,
    [
        ['type' => 'photo', 'media' => new CURLFile('/path/to/photo1.jpg'), 'caption' => 'Local photo'],
        ['type' => 'photo', 'media' => new CURLFile('/path/to/photo2.jpg')],
    ]
);
```

Telegram requires a local file in an album to appear as an `attach://NAME` reference in the JSON `media` array. The file bytes go in a separate multipart field with the same name. `sendMediaGroup()` builds this for you. It moves each `CURLFile` to a field named `media_attach_N` and rewrites the reference to `attach://media_attach_N` (`src/Bot/Traits/SendsMedia.php`). The HTTP client then builds the multipart body. See [HTTP Clients](20-http-clients.md).

## Download a file the bot received

A message with a photo, a document, or a voice note contains a `file_id`. The update does not contain the file bytes. Download the file in two steps:

```php
// Step 1: Get the file_path for the file_id.
$file = $bot->getFile($incomingFileId);
// $file = ['file_id' => ..., 'file_unique_id' => ..., 'file_size' => ..., 'file_path' => 'photos/file_123.jpg']

// Step 2: Build the download URL.
$url = $bot->media()->getFileDownloadUrl($file['file_path']);
// => "https://api.telegram.org/file/bot<TOKEN>/photos/file_123.jpg"

file_put_contents('/local/path/file.jpg', file_get_contents($url));
```

`getFileDownloadUrl()` uses the API URL and the token from your `BotConfig`. If you set a custom `apiUrl` for a self-hosted Bot API server, the URL uses that server (`src/Api/Methods/MediaService.php`).

Telegram lets a bot download files up to 20 MB with `getFile`. Larger files need a self-hosted Bot API server.

## Custom emoji stickers

```php
$bot->api()->call(ApiMethod::GetCustomEmojiStickers, ['custom_emoji_ids' => ['5397274858228847992']]);
```

## Method reference

| Call | Returns |
|---|---|
| `sendPhoto`, `sendDocument`, `sendVideo`, `sendAudio`, `sendVoice`, `sendAnimation` | `array` (Message). Escapes the caption. |
| `sendSticker(int\|string $chatId, string\|\CURLFile $sticker, array $options = []): array` | `array` (Message) |
| `sendMediaGroup(int\|string $chatId, array $media, array $options = []): array` | Array of Message objects. Uploads local `CURLFile` items. |
| `sendLocation`, `sendVenue`, `sendContact`, `sendPoll`, `sendDice` | `array` (Message) |
| `media()->getFileDownloadUrl(string $filePath): string` | The HTTPS download URL |
| `api()->call(ApiMethod::GetCustomEmojiStickers, ...)` | Array of Sticker objects |
| `getFile(string $fileId): array` | File object, including `file_path` |

---

[← Previous: Keyboards](08-keyboards.md) | [Documentation Home](README.md) | [Next: Commands →](10-commands.md)
