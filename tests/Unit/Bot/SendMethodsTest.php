<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Bot;

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Bulk\BulkResult;
use AhmCho\Telegram\Config\BotConfig;
use AhmCho\Telegram\Tests\Helpers\MockHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Typed facade methods: endpoint, required params, option merging, escaping parity
 * with the former messages()/media() send services, media-group uploads, and bulk fan-out.
 */
final class SendMethodsTest extends TestCase
{
    private MockHttpClient $mock;
    private TelegramBot $bot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock = new MockHttpClient();
        $this->bot = new TelegramBot('test_token', new BotConfig('test_token'), $this->mock);
    }

    private function lastParams(): array
    {
        return $this->mock->getLastRequest()['params'];
    }

    private function lastUrl(): string
    {
        return $this->mock->getLastRequest()['url'];
    }

    // sendMessage

    public function test_sendMessage_calls_sendMessage_endpoint_with_required_params(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $result = $this->bot->sendMessage(123456789, 'Hello');

        $this->assertSame(['message_id' => 1], $result);
        $this->assertStringEndsWith('/sendMessage', $this->lastUrl());
        $this->assertSame(['chat_id' => 123456789, 'text' => 'Hello'], $this->lastParams());
    }

    public function test_sendMessage_merges_options(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendMessage(1, 'Hi', ['parse_mode' => 'HTML', 'disable_notification' => true]);

        $params = $this->lastParams();
        $this->assertSame('HTML', $params['parse_mode']);
        $this->assertTrue($params['disable_notification']);
        $this->assertSame('Hi', $params['text']);
    }

    public function test_sendMessage_with_markdown_v2_escapes_text(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendMessage(1, 'Hello_world', ['parse_mode' => 'MarkdownV2']);

        $this->assertSame('Hello\_world', $this->lastParams()['text']);
    }

    public function test_sendMessage_backslashes_are_escaped_for_markdown_v2(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendMessage(1, 'C:\\Users\\name', ['parse_mode' => 'MarkdownV2']);

        $this->assertSame('C:\\\\Users\\\\name', $this->lastParams()['text']);
    }

    public function test_sendMessage_without_parse_mode_does_not_escape(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendMessage(1, 'Hello_world');

        $this->assertSame('Hello_world', $this->lastParams()['text']);
    }

    public function test_sendMessage_with_html_parse_mode_does_not_escape(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendMessage(1, 'Hello_world', ['parse_mode' => 'HTML']);

        $this->assertSame('Hello_world', $this->lastParams()['text']);
    }

    /**
     * Failure mode (a): options cannot replace the positional chat_id or text.
     */
    public function test_sendMessage_options_cannot_override_chat_id_or_text(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendMessage(42, 'real', ['chat_id' => 999, 'text' => 'spoofed']);

        $params = $this->lastParams();
        $this->assertSame(42, $params['chat_id']);
        $this->assertSame('real', $params['text']);
    }

    // editMessageText / editMessageCaption

    public function test_editMessageText_calls_endpoint_and_escapes_text(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->editMessageText(123, 7, 'Updated_text', ['parse_mode' => 'MarkdownV2']);

        $this->assertStringEndsWith('/editMessageText', $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame(123, $params['chat_id']);
        $this->assertSame(7, $params['message_id']);
        $this->assertSame('Updated\_text', $params['text']);
    }

    public function test_editMessageText_returns_true_for_inline_result(): void
    {
        $this->mock->setBoolResponse(true);

        $this->assertTrue($this->bot->editMessageText(1, 2, 'x'));
    }

    public function test_editMessageCaption_calls_endpoint_and_escapes_caption(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->editMessageCaption(123, 7, ['caption' => 'New_caption', 'parse_mode' => 'MarkdownV2']);

        $this->assertStringEndsWith('/editMessageCaption', $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame(7, $params['message_id']);
        $this->assertSame('New\_caption', $params['caption']);
    }

    // Media sends with caption escaping

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function captionedMediaMethods(): array
    {
        return [
            'photo' => ['sendPhoto', 'photo', 'sendPhoto'],
            'document' => ['sendDocument', 'document', 'sendDocument'],
            'video' => ['sendVideo', 'video', 'sendVideo'],
            'audio' => ['sendAudio', 'audio', 'sendAudio'],
            'voice' => ['sendVoice', 'voice', 'sendVoice'],
            'animation' => ['sendAnimation', 'animation', 'sendAnimation'],
        ];
    }

    #[DataProvider('captionedMediaMethods')]
    public function test_media_send_calls_endpoint_with_required_param(string $method, string $field, string $endpoint): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $result = $this->bot->{$method}(55, 'FILE_ID', ['caption' => 'plain']);

        $this->assertSame(['message_id' => 1], $result);
        $this->assertStringEndsWith('/' . $endpoint, $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame(55, $params['chat_id']);
        $this->assertSame('FILE_ID', $params[$field]);
        $this->assertSame('plain', $params['caption']);
    }

    /**
     * Media sends escape a `text` key too when it is present, as the old
     * MediaService did (the escape step covers text and caption alike).
     */
    public function test_media_send_with_text_key_escapes_text_with_markdown_v2(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendDocument(55, 'FILE_ID', ['text' => 'a_b', 'parse_mode' => 'MarkdownV2']);

        $this->assertSame('a\_b', $this->lastParams()['text']);
    }

    #[DataProvider('captionedMediaMethods')]
    public function test_media_send_escapes_caption_with_markdown_v2(string $method): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->{$method}(55, 'FILE_ID', ['caption' => 'a_b', 'parse_mode' => 'MarkdownV2']);

        $this->assertSame('a\_b', $this->lastParams()['caption']);
    }

    #[DataProvider('captionedMediaMethods')]
    public function test_media_send_does_not_escape_caption_for_html(string $method): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->{$method}(55, 'FILE_ID', ['caption' => 'a_b', 'parse_mode' => 'HTML']);

        $this->assertSame('a_b', $this->lastParams()['caption']);
    }

    public function test_sendPhoto_passes_curlfile_through_unchanged(): void
    {
        $this->mock->setResponse(['message_id' => 1]);
        $file = new \CURLFile(__FILE__);

        $this->bot->sendPhoto(1, $file, ['caption' => 'a_b', 'parse_mode' => 'MarkdownV2']);

        $params = $this->lastParams();
        $this->assertSame($file, $params['photo']);
        $this->assertSame('a\_b', $params['caption']);
    }

    /**
     * Failure mode (b): a non-string caption (CURLFile) is never escaped, and a
     * CURLFile in the media field is never rewritten.
     */
    public function test_non_string_caption_is_not_escaped(): void
    {
        $this->mock->setResponse(['message_id' => 1]);
        $caption = new \CURLFile(__FILE__);

        $this->bot->sendPhoto(1, 'FILE_ID', ['caption' => $caption, 'parse_mode' => 'MarkdownV2']);

        $this->assertSame($caption, $this->lastParams()['caption']);
    }

    /**
     * Failure mode (a) for media: options cannot replace the positional media field.
     */
    public function test_media_options_cannot_override_chat_id_or_file_field(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendVideo(7, 'REAL_ID', ['chat_id' => 999, 'video' => 'spoofed']);

        $params = $this->lastParams();
        $this->assertSame(7, $params['chat_id']);
        $this->assertSame('REAL_ID', $params['video']);
    }

    public function test_sendSticker_calls_endpoint_without_escaping(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendSticker(3, 'STICKER_ID', ['emoji' => '😀']);

        $this->assertStringEndsWith('/sendSticker', $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame('STICKER_ID', $params['sticker']);
        $this->assertSame('😀', $params['emoji']);
    }

    // Non-escaping typed sends

    public function test_sendLocation_passes_coordinates(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendLocation(9, 51.5, -0.12, ['horizontal_accuracy' => 10.0]);

        $this->assertStringEndsWith('/sendLocation', $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame(51.5, $params['latitude']);
        $this->assertSame(-0.12, $params['longitude']);
        $this->assertSame(10.0, $params['horizontal_accuracy']);
    }

    public function test_sendVenue_passes_required_fields(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendVenue(9, 1.0, 2.0, 'Cafe', 'Main St 1');

        $this->assertStringEndsWith('/sendVenue', $this->lastUrl());
        $this->assertSame(
            ['chat_id' => 9, 'latitude' => 1.0, 'longitude' => 2.0, 'title' => 'Cafe', 'address' => 'Main St 1'],
            $this->lastParams(),
        );
    }

    public function test_sendContact_passes_required_fields(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendContact(9, '+10000000', 'Ada', ['last_name' => 'Lovelace']);

        $this->assertStringEndsWith('/sendContact', $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame('+10000000', $params['phone_number']);
        $this->assertSame('Ada', $params['first_name']);
        $this->assertSame('Lovelace', $params['last_name']);
    }

    public function test_sendPoll_sends_options_as_options_param(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendPoll(9, 'Pick one', [['text' => 'A'], ['text' => 'B']], ['is_anonymous' => false]);

        $this->assertStringEndsWith('/sendPoll', $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame('Pick one', $params['question']);
        $this->assertSame([['text' => 'A'], ['text' => 'B']], $params['options']);
        $this->assertFalse($params['is_anonymous']);
    }

    public function test_sendDice_defaults_to_chat_id_only(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendDice(9);

        $this->assertStringEndsWith('/sendDice', $this->lastUrl());
        $this->assertSame(['chat_id' => 9], $this->lastParams());
    }

    // Media groups

    public function test_sendMediaGroup_returns_array_of_messages(): void
    {
        $this->mock->setResponse([['message_id' => 301], ['message_id' => 302]]);

        $result = $this->bot->sendMediaGroup(789, [
            ['type' => 'photo', 'media' => 'ph_id'],
            ['type' => 'video', 'media' => 'vid_id'],
        ]);

        $this->assertStringEndsWith('/sendMediaGroup', $this->lastUrl());
        $this->assertSame(301, $result[0]['message_id']);
        $this->assertSame(302, $result[1]['message_id']);
    }

    public function test_sendMediaGroup_passes_media_array_without_local_files(): void
    {
        $this->mock->setResponse([['message_id' => 1]]);
        $media = [
            ['type' => 'photo', 'media' => 'photo_file_id', 'caption' => 'First'],
            ['type' => 'document', 'media' => 'document_file_id'],
        ];

        $this->bot->sendMediaGroup(456, $media, ['disable_notification' => true]);

        $params = $this->lastParams();
        $this->assertSame(456, $params['chat_id']);
        $this->assertSame($media, $params['media']);
        $this->assertTrue($params['disable_notification']);
        $this->assertArrayNotHasKey('media_attach_0', $params);
    }

    public function test_sendMediaGroup_does_not_escape_item_captions(): void
    {
        $this->mock->setResponse([['message_id' => 1]]);

        $this->bot->sendMediaGroup(1, [['type' => 'photo', 'media' => 'x', 'caption' => 'a_b']], ['parse_mode' => 'MarkdownV2']);

        $this->assertSame('a_b', $this->lastParams()['media'][0]['caption']);
    }

    public function test_sendMediaGroup_extracts_local_curlfile_to_attach_field(): void
    {
        $this->mock->setResponse([['message_id' => 400]]);
        $file = new \CURLFile(__FILE__);

        $this->bot->sendMediaGroup(123, [
            ['type' => 'photo', 'media' => $file, 'caption' => 'Local upload'],
        ]);

        $params = $this->lastParams();
        $this->assertInstanceOf(\CURLFile::class, $params['media_attach_0']);
        $this->assertSame($file, $params['media_attach_0']);
        $this->assertIsString($params['media']);

        $decoded = json_decode($params['media'], true);
        $this->assertSame('attach://media_attach_0', $decoded[0]['media']);
        $this->assertSame('Local upload', $decoded[0]['caption']);
    }

    public function test_sendMediaGroup_extracts_multiple_local_curlfiles_with_unique_names(): void
    {
        $this->mock->setResponse([['message_id' => 401], ['message_id' => 402]]);
        $fileA = new \CURLFile(__FILE__);
        $fileB = new \CURLFile(__FILE__);

        $this->bot->sendMediaGroup(123, [
            ['type' => 'photo', 'media' => $fileA],
            ['type' => 'photo', 'media' => $fileB],
        ]);

        $params = $this->lastParams();
        $this->assertArrayHasKey('media_attach_0', $params);
        $this->assertArrayHasKey('media_attach_1', $params);
        $decoded = json_decode($params['media'], true);
        $this->assertSame('attach://media_attach_0', $decoded[0]['media']);
        $this->assertSame('attach://media_attach_1', $decoded[1]['media']);
    }

    public function test_sendMediaGroup_extracts_local_curlfile_from_thumbnail(): void
    {
        $this->mock->setResponse([['message_id' => 403]]);
        $video = new \CURLFile(__FILE__);
        $thumb = new \CURLFile(__FILE__);

        $this->bot->sendMediaGroup(123, [
            ['type' => 'video', 'media' => $video, 'thumbnail' => $thumb],
        ]);

        $params = $this->lastParams();
        $this->assertInstanceOf(\CURLFile::class, $params['media_attach_0']);
        $this->assertInstanceOf(\CURLFile::class, $params['media_attach_1']);

        $decoded = json_decode($params['media'], true);
        $this->assertSame('attach://media_attach_0', $decoded[0]['media']);
        $this->assertSame('attach://media_attach_1', $decoded[0]['thumbnail']);
    }

    /**
     * Failure mode (c): a mixed album with local and remote items keeps remote
     * file_ids as-is and only rewrites the local CURLFile.
     */
    public function test_sendMediaGroup_mixed_local_and_remote_items(): void
    {
        $this->mock->setResponse([['message_id' => 1], ['message_id' => 2]]);
        $local = new \CURLFile(__FILE__);

        $this->bot->sendMediaGroup(1, [
            ['type' => 'photo', 'media' => 'remote_file_id'],
            ['type' => 'photo', 'media' => $local],
        ]);

        $params = $this->lastParams();
        $decoded = json_decode($params['media'], true);
        $this->assertSame('remote_file_id', $decoded[0]['media']);
        $this->assertSame('attach://media_attach_0', $decoded[1]['media']);
        $this->assertSame($local, $params['media_attach_0']);
    }

    // Other facade methods

    public function test_forwardMessage_calls_endpoint(): void
    {
        $this->mock->setResponse(['message_id' => 5]);

        $result = $this->bot->forwardMessage(1, -100, 9, ['disable_notification' => true]);

        $this->assertSame(['message_id' => 5], $result);
        $this->assertStringEndsWith('/forwardMessage', $this->lastUrl());
        $this->assertSame(
            ['disable_notification' => true, 'chat_id' => 1, 'from_chat_id' => -100, 'message_id' => 9],
            $this->lastParams(),
        );
    }

    public function test_copyMessage_calls_endpoint(): void
    {
        $this->mock->setResponse(['message_id' => 6]);

        $this->bot->copyMessage(1, -100, 9, ['caption' => 'x']);

        $this->assertStringEndsWith('/copyMessage', $this->lastUrl());
        $params = $this->lastParams();
        $this->assertSame(-100, $params['from_chat_id']);
        $this->assertSame(9, $params['message_id']);
        $this->assertSame('x', $params['caption']);
    }

    public function test_deleteMessage_returns_bool(): void
    {
        $this->mock->setBoolResponse(true);

        $this->assertTrue($this->bot->deleteMessage(1, 2));
        $this->assertStringEndsWith('/deleteMessage', $this->lastUrl());
        $this->assertSame(['chat_id' => 1, 'message_id' => 2], $this->lastParams());
    }

    public function test_answerCallbackQuery_passes_options(): void
    {
        $this->mock->setBoolResponse(true);

        $this->assertTrue($this->bot->answerCallbackQuery('cb1', ['text' => 'Done', 'show_alert' => true]));
        $this->assertStringEndsWith('/answerCallbackQuery', $this->lastUrl());
        $this->assertSame(
            ['text' => 'Done', 'show_alert' => true, 'callback_query_id' => 'cb1'],
            $this->lastParams(),
        );
    }

    public function test_getMe_calls_endpoint(): void
    {
        $this->mock->setResponse(['id' => 1, 'is_bot' => true]);

        $this->assertSame(['id' => 1, 'is_bot' => true], $this->bot->getMe());
        $this->assertStringEndsWith('/getMe', $this->lastUrl());
    }

    public function test_getFile_calls_endpoint_and_download_url_uses_file_path(): void
    {
        $this->mock->setResponse(['file_id' => 'F', 'file_path' => 'photos/a.jpg']);

        $file = $this->bot->getFile('F');

        $this->assertStringEndsWith('/getFile', $this->lastUrl());
        $this->assertSame(['file_id' => 'F'], $this->lastParams());
        $this->assertStringEndsWith('/file/bottest_token/photos/a.jpg', $this->bot->media()->getFileDownloadUrl($file['file_path']));
    }

    // Bulk fan-out (BulkOperationManager, unchanged behaviour)

    public function test_sendBulk_escapes_each_text_with_markdown_v2(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $result = $this->bot->sendBulk([
            ['chat_id' => 1, 'text' => 'a_b', 'parse_mode' => 'MarkdownV2'],
            ['chat_id' => 2, 'text' => 'c_d'],
        ]);

        $this->assertInstanceOf(BulkResult::class, $result);
        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        $this->assertSame('a\_b', $requests[0]['params']['text']);
        $this->assertSame('c_d', $requests[1]['params']['text']);
    }

    public function test_sendBulkRaw_does_not_escape_text(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->sendBulkRaw([
            ['chat_id' => 1, 'text' => 'x\_y', 'parse_mode' => 'MarkdownV2'],
        ]);

        $this->assertSame('x\_y', $this->mock->getRequests()[0]['params']['text']);
    }

    public function test_sendBulk_with_no_messages_returns_empty_result(): void
    {
        $this->assertSame(0, $this->bot->sendBulk([])->total);
        $this->assertSame([], $this->mock->getRequests());
    }

    public function test_broadcast_escapes_text_once_and_fans_out(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->broadcast([1, 2], 'a_b', ['parse_mode' => 'MarkdownV2']);

        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        $this->assertSame(1, $requests[0]['params']['chat_id']);
        $this->assertSame('a\_b', $requests[1]['params']['text']);
        $this->assertStringEndsWith('/sendMessage', $requests[1]['url']);
    }

    public function test_broadcastRaw_does_not_escape_text(): void
    {
        $this->mock->setResponse(['message_id' => 1]);

        $this->bot->broadcastRaw([1, 2], 'a\_b *bold*', ['parse_mode' => 'MarkdownV2']);

        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        $this->assertSame('a\_b *bold*', $requests[0]['params']['text']);
    }
}
