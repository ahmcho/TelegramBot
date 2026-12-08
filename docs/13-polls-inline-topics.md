[← Documentation Home](README.md)

# Polls, Inline Mode & Topics

This page covers three areas: polls, inline mode (the `@yourbot query` search that works in any chat), and forum topics in supergroups that have Topics enabled. Polls and topics use `$bot->api()->call()`. Inline mode has a builder helper, `$bot->inline()`. The examples assume this import:

```php
use AhmCho\Telegram\Enums\ApiMethod;
```

## Polls

Send a poll with a question and a list of answers:

```php
$poll = $bot->api()->call(ApiMethod::SendPoll, [
    'chat_id' => $chatId,
    'question' => 'What is your favourite colour?',
    'options' => ['Red', 'Blue', 'Green'],
]);
```

A quiz has one correct answer. It can show an explanation after the user answers:

```php
$bot->api()->call(ApiMethod::SendPoll, [
    'chat_id' => $chatId,
    'question' => 'PHP stands for?',
    'options' => ['Hypertext Preprocessor', 'Personal Home Page', 'Pre-Hypertext Processor'],
    'type' => 'quiz',
    'correct_option_id' => 0,
    'explanation' => 'It\'s a recursive acronym.',
]);
```

Stop a poll with `ApiMethod::StopPoll`. Telegram returns the final poll state:

```php
$closed = $bot->api()->call(ApiMethod::StopPoll, ['chat_id' => $chatId, 'message_id' => $pollMessageId]);
```

`sendPoll()` in the facade takes the question and the answers as positional arguments. Its `$options` array accepts the other parameters of Telegram's [`sendPoll`](https://core.telegram.org/bots/api#sendpoll), such as `is_anonymous`, `allows_multiple_answers`, `open_period`, and `close_date`.

## Inline mode

Inline mode lets a user type `@yourbot search text` in any chat. The user then picks a result from a list. The user does not need to open a chat with your bot first.

Answer the query with `ApiMethod::AnswerInlineQuery`. Build the result objects with `$bot->inline()` (`src/Api/Methods/InlineService.php`). The builders only create arrays. They make no network call.

```php
$bot->processWebhook(function (array $update) use ($bot) {
    if (!isset($update['inline_query'])) {
        return;
    }

    $query = $update['inline_query']['query']; // The text that the user typed.

    $results = [
        $bot->inline()->createArticle(
            id: '1',
            title: 'Result One',
            message_text: "You searched for: {$query}"
        ),
        $bot->inline()->createPhoto(
            id: '2',
            photo_url: 'https://example.com/photo.jpg'
        ),
    ];

    $bot->api()->call(ApiMethod::AnswerInlineQuery, [
        'inline_query_id' => $update['inline_query']['id'],
        'results' => $results,
        'cache_time' => 300,
    ]);
});
```

### Result builders

Each `create*()` method builds an array for one `InlineQueryResult*` type. Pass the required fields as positional arguments. Pass any other field in the trailing `$options` array, which is merged into the result:

```text
$bot->inline()->createArticle(string $id, string $title, string $message_text, array $options = []): array;
$bot->inline()->createPhoto(string $id, string $photo_url, array $options = []): array;
$bot->inline()->createVideo(string $id, string $video_url, string $mime_type, string $thumb_url, string $title, array $options = []): array;
$bot->inline()->createAudio(string $id, string $audio_url, string $title, array $options = []): array;
$bot->inline()->createDocument(string $id, string $document_url, string $title, string $mime_type, array $options = []): array;
$bot->inline()->createLocation(string $id, float $latitude, float $longitude, string $title, array $options = []): array;
$bot->inline()->createVenue(string $id, float $latitude, float $longitude, string $title, string $address, array $options = []): array;
$bot->inline()->createContact(string $id, string $phone_number, string $first_name, array $options = []): array;
$bot->inline()->createGame(string $id, string $game_short_name, array $options = []): array;
```

`createGame()` builds only the inline search result. The result appears when a user searches for a game with `@yourbot query`. It does not post a game message to a chat. To post a game message, see [Games & Payments](15-games-and-payments.md).

Use `$options` for fields that the builder does not take as arguments, such as `reply_markup`, `description`, or `thumbnail_url`:

```php
$bot->inline()->createArticle('1', 'Title', 'Message text', [
    'description' => 'Shown under the title in the results list',
    'reply_markup' => $keyboard, // A JSON string from InlineKeyboardBuilder. See docs/08-keyboards.md.
]);
```

## Forum topics

A forum topic is a thread inside a supergroup that has Topics enabled. It works like a channel inside a group.

```php
$topic = $bot->api()->call(ApiMethod::CreateForumTopic, ['chat_id' => $chatId, 'name' => 'General Discussion']);
$threadId = $topic['message_thread_id'];

// Send a message into this topic.
$bot->sendMessage(
    $chatId,
    'Welcome to the topic!',
    [
        'message_thread_id' => $threadId,
    ]
);

$bot->api()->call(ApiMethod::EditForumTopic, ['chat_id' => $chatId, 'message_thread_id' => $threadId, 'name' => 'Renamed']);
$bot->api()->call(ApiMethod::CloseForumTopic, ['chat_id' => $chatId, 'message_thread_id' => $threadId]);
$bot->api()->call(ApiMethod::ReopenForumTopic, ['chat_id' => $chatId, 'message_thread_id' => $threadId]);
$bot->api()->call(ApiMethod::DeleteForumTopic, ['chat_id' => $chatId, 'message_thread_id' => $threadId]);
$bot->api()->call(ApiMethod::UnpinAllForumTopicMessages, ['chat_id' => $chatId, 'message_thread_id' => $threadId]);

$topics = $bot->api()->call(ApiMethod::GetForumTopics, ['chat_id' => $chatId]);
$one = $bot->api()->call(ApiMethod::GetForumTopic, ['chat_id' => $chatId, 'message_thread_id' => $threadId]);
$icons = $bot->api()->call(ApiMethod::GetForumTopicIconStickers); // Topic icon stickers. Takes no parameters.
```

### The General topic

Each forum supergroup has one built-in topic called General. Telegram does not allow you to delete it. General has its own methods, so it takes no `message_thread_id`:

```php
$bot->api()->call(ApiMethod::EditGeneralForumTopic, ['chat_id' => $chatId, 'name' => 'General']);
$bot->api()->call(ApiMethod::CloseGeneralForumTopic, ['chat_id' => $chatId]);
$bot->api()->call(ApiMethod::ReopenGeneralForumTopic, ['chat_id' => $chatId]);
$bot->api()->call(ApiMethod::HideGeneralForumTopic, ['chat_id' => $chatId]);
$bot->api()->call(ApiMethod::UnhideGeneralForumTopic, ['chat_id' => $chatId]);
```

---

[← Previous: Chats & Administration](12-chats-and-administration.md) | [Documentation Home](README.md) | [Next: Invite Links →](14-invite-links.md)
