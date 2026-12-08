<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Enums;

use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Enums\ChatAction;
use AhmCho\Telegram\Enums\HttpMethod;
use AhmCho\Telegram\Enums\ParseMode;
use AhmCho\Telegram\Logging\LogLevel;
use PHPUnit\Framework\TestCase;

/**
 * Enum case naming: every case is CamelCase, and every backed value is unchanged.
 *
 * The table below maps each case name to the backed value it had before the
 * SCREAMING_SNAKE_CASE to CamelCase rename. Backed values are what gets sent
 * to Telegram and written to logs, so they must never change.
 */
final class EnumCaseNamingTest extends TestCase
{
    /**
     * @return array<string, array<string, string>> enum short name => [case name => backed value]
     */
    public static function expectedCases(): array
    {
        return [
            'ApiMethod' => [
                'GetUpdates' => 'getUpdates',
                'SendMessage' => 'sendMessage',
                'EditMessageText' => 'editMessageText',
                'EditMessageCaption' => 'editMessageCaption',
                'DeleteMessage' => 'deleteMessage',
                'ForwardMessage' => 'forwardMessage',
                'CopyMessage' => 'copyMessage',
                'GetFile' => 'getFile',
                'SendMediaGroup' => 'sendMediaGroup',
                'SendPhoto' => 'sendPhoto',
                'SendDocument' => 'sendDocument',
                'SendVideo' => 'sendVideo',
                'SendAudio' => 'sendAudio',
                'SendVoice' => 'sendVoice',
                'SendAnimation' => 'sendAnimation',
                'SendSticker' => 'sendSticker',
                'SendLocation' => 'sendLocation',
                'SendVenue' => 'sendVenue',
                'SendContact' => 'sendContact',
                'SendPoll' => 'sendPoll',
                'StopPoll' => 'stopPoll',
                'ClosePoll' => 'closePoll',
                'SendDice' => 'sendDice',
                'GetCustomEmojiStickers' => 'getCustomEmojiStickers',
                'SendChatAction' => 'sendChatAction',
                'GetMe' => 'getMe',
                'GetChat' => 'getChat',
                'GetChatMember' => 'getChatMember',
                'GetChatAdministrators' => 'getChatAdministrators',
                'GetChatMemberCount' => 'getChatMemberCount',
                'BanChatMember' => 'banChatMember',
                'UnbanChatMember' => 'unbanChatMember',
                'RestrictChatMember' => 'restrictChatMember',
                'PromoteChatMember' => 'promoteChatMember',
                'LeaveChat' => 'leaveChat',
                'PinChatMessage' => 'pinChatMessage',
                'UnpinChatMessage' => 'unpinChatMessage',
                'UnpinAllChatMessages' => 'unpinAllChatMessages',
                'SetChatTitle' => 'setChatTitle',
                'SetChatDescription' => 'setChatDescription',
                'SetChatPhoto' => 'setChatPhoto',
                'DeleteChatPhoto' => 'deleteChatPhoto',
                'SetChatPermissions' => 'setChatPermissions',
                'GetChatMenuButton' => 'getChatMenuButton',
                'SetChatMenuButton' => 'setChatMenuButton',
                'CreateChatInviteLink' => 'createChatInviteLink',
                'EditChatInviteLink' => 'editChatInviteLink',
                'RevokeChatInviteLink' => 'revokeChatInviteLink',
                'ExportChatInviteLink' => 'exportChatInviteLink',
                'GetChatInviteLink' => 'getChatInviteLink',
                'GetChatInviteLinkCounts' => 'getChatInviteLinkCounts',
                'GetChatInviteLinkMembers' => 'getChatInviteLinkMembers',
                'EditChatSubscriptionInviteLink' => 'editChatSubscriptionInviteLink',
                'CreateForumTopic' => 'createForumTopic',
                'EditForumTopic' => 'editForumTopic',
                'CloseForumTopic' => 'closeForumTopic',
                'ReopenForumTopic' => 'reopenForumTopic',
                'DeleteForumTopic' => 'deleteForumTopic',
                'UnpinAllForumTopicMessages' => 'unpinAllForumTopicMessages',
                'EditGeneralForumTopic' => 'editGeneralForumTopic',
                'CloseGeneralForumTopic' => 'closeGeneralForumTopic',
                'ReopenGeneralForumTopic' => 'reopenGeneralForumTopic',
                'HideGeneralForumTopic' => 'hideGeneralForumTopic',
                'UnhideGeneralForumTopic' => 'unhideGeneralForumTopic',
                'GetForumTopic' => 'getForumTopic',
                'GetForumTopics' => 'getForumTopics',
                'GetForumTopicIconStickers' => 'getForumTopicIconStickers',
                'SetWebhook' => 'setWebhook',
                'GetWebhookInfo' => 'getWebhookInfo',
                'DeleteWebhook' => 'deleteWebhook',
                'AnswerCallbackQuery' => 'answerCallbackQuery',
                'AnswerInlineQuery' => 'answerInlineQuery',
                'SendGame' => 'sendGame',
                'SetGameScore' => 'setGameScore',
                'GetGameHighScores' => 'getGameHighScores',
                'SendInvoice' => 'sendInvoice',
                'AnswerPreCheckoutQuery' => 'answerPreCheckoutQuery',
            ],
            'ChatAction' => [
                'Typing' => 'typing',
                'UploadPhoto' => 'upload_photo',
                'RecordVideo' => 'record_video',
                'UploadVideo' => 'upload_video',
                'RecordVoice' => 'record_voice',
                'UploadVoice' => 'upload_voice',
                'UploadDocument' => 'upload_document',
                'FindLocation' => 'find_location',
                'RecordVideoNote' => 'record_video_note',
                'UploadVideoNote' => 'upload_video_note',
            ],
            'HttpMethod' => [
                'Get' => 'GET',
                'Post' => 'POST',
            ],
            'ParseMode' => [
                'Markdown' => 'Markdown',
                'MarkdownV2' => 'MarkdownV2',
                'Html' => 'HTML',
            ],
            'LogLevel' => [
                'Debug' => 'DEBUG',
                'Info' => 'INFO',
                'Notice' => 'NOTICE',
                'Warning' => 'WARNING',
                'Error' => 'ERROR',
                'Critical' => 'CRITICAL',
                'Alert' => 'ALERT',
                'Emergency' => 'EMERGENCY',
            ],
        ];
    }

    /**
     * @return array<string, array{class-string, string}>
     */
    public static function enumProvider(): array
    {
        return [
            'ApiMethod' => [ApiMethod::class, 'ApiMethod'],
            'ChatAction' => [ChatAction::class, 'ChatAction'],
            'HttpMethod' => [HttpMethod::class, 'HttpMethod'],
            'ParseMode' => [ParseMode::class, 'ParseMode'],
            'LogLevel' => [LogLevel::class, 'LogLevel'],
        ];
    }

    public function test_every_case_is_camel_case_without_underscores(): void
    {
        foreach (self::enumProvider() as [$class]) {
            foreach ($class::cases() as $case) {
                $this->assertMatchesRegularExpression(
                    '/^[A-Z][a-z0-9]*(?:[A-Z][a-z0-9]*)*$/',
                    $case->name,
                    "$class::{$case->name} is not CamelCase"
                );
            }
        }
    }

    public function test_expected_table_covers_every_case_exactly(): void
    {
        foreach (self::enumProvider() as [$class, $short]) {
            $actual = array_map(fn($case) => $case->name, $class::cases());
            $expected = array_keys(self::expectedCases()[$short]);
            sort($actual);
            sort($expected);
            $this->assertSame($expected, $actual, "$class cases differ from the expected table");
        }
    }

    /**
     * @dataProvider caseProvider
     */
    public function test_backed_value_is_unchanged_and_from_resolves(string $class, string $name, string $value): void
    {
        $case = constant("$class::$name");

        $this->assertSame($value, $case->value, "$class::$name backed value changed");
        $this->assertSame($case, $class::from($value), "from('$value') does not resolve to $class::$name");
        $this->assertSame($case, $class::tryFrom($value), "tryFrom('$value') does not resolve to $class::$name");
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function caseProvider(): iterable
    {
        foreach (self::expectedCases() as $short => $cases) {
            $class = self::enumProvider()[$short][0];
            foreach ($cases as $name => $value) {
                yield "$short::$name" => [$class, $name, $value];
            }
        }
    }

    public function test_spot_checks_for_renamed_cases(): void
    {
        $this->assertSame('sendMessage', ApiMethod::SendMessage->value);
        $this->assertSame('getMe', ApiMethod::GetMe->value);
        $this->assertSame('answerCallbackQuery', ApiMethod::AnswerCallbackQuery->value);
        $this->assertSame('upload_photo', ChatAction::UploadPhoto->value);
        $this->assertSame('GET', HttpMethod::Get->value);
        $this->assertSame('POST', HttpMethod::Post->value);
        $this->assertSame('HTML', ParseMode::Html->value);
        $this->assertSame('MarkdownV2', ParseMode::MarkdownV2->value);
        $this->assertSame('EMERGENCY', LogLevel::Emergency->value);
    }
}