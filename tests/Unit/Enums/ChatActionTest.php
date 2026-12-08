<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Enums;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Enums\ChatAction;

/**
 * ChatAction Enum Tests
 */
final class ChatActionTest extends TestCase
{
    public function test_enum_values_are_correct(): void
    {
        $this->assertSame('typing', ChatAction::Typing->value);
        $this->assertSame('upload_photo', ChatAction::UploadPhoto->value);
        $this->assertSame('record_video', ChatAction::RecordVideo->value);
        $this->assertSame('upload_video', ChatAction::UploadVideo->value);
        $this->assertSame('record_voice', ChatAction::RecordVoice->value);
        $this->assertSame('upload_voice', ChatAction::UploadVoice->value);
        $this->assertSame('upload_document', ChatAction::UploadDocument->value);
        $this->assertSame('find_location', ChatAction::FindLocation->value);
        $this->assertSame('record_video_note', ChatAction::RecordVideoNote->value);
        $this->assertSame('upload_video_note', ChatAction::UploadVideoNote->value);
    }

    public function test_is_typing_action_for_typing(): void
    {
        $this->assertTrue(ChatAction::Typing->isTypingAction());
    }

    public function test_is_not_typing_action_for_other_actions(): void
    {
        $this->assertFalse(ChatAction::UploadPhoto->isTypingAction());
        $this->assertFalse(ChatAction::RecordVideo->isTypingAction());
        $this->assertFalse(ChatAction::FindLocation->isTypingAction());
    }

    public function test_is_upload_action_for_upload_methods(): void
    {
        $this->assertTrue(ChatAction::UploadPhoto->isUploadAction());
        $this->assertTrue(ChatAction::UploadVideo->isUploadAction());
        $this->assertTrue(ChatAction::UploadVoice->isUploadAction());
        $this->assertTrue(ChatAction::UploadDocument->isUploadAction());
        $this->assertTrue(ChatAction::UploadVideoNote->isUploadAction());
    }

    public function test_is_not_upload_action_for_non_upload_methods(): void
    {
        $this->assertFalse(ChatAction::Typing->isUploadAction());
        $this->assertFalse(ChatAction::RecordVideo->isUploadAction());
        $this->assertFalse(ChatAction::RecordVoice->isUploadAction());
        $this->assertFalse(ChatAction::FindLocation->isUploadAction());
        $this->assertFalse(ChatAction::RecordVideoNote->isUploadAction());
    }

    public function test_get_duration_for_typing(): void
    {
        $this->assertSame(5, ChatAction::Typing->getDuration());
    }

    public function test_get_duration_for_upload_photo(): void
    {
        $this->assertSame(5, ChatAction::UploadPhoto->getDuration());
    }

    public function test_get_duration_for_video_operations(): void
    {
        $this->assertSame(10, ChatAction::RecordVideo->getDuration());
        $this->assertSame(10, ChatAction::UploadVideo->getDuration());
    }

    public function test_get_duration_for_voice_operations(): void
    {
        $this->assertSame(10, ChatAction::RecordVoice->getDuration());
        $this->assertSame(10, ChatAction::UploadVoice->getDuration());
    }

    public function test_get_duration_for_document_upload(): void
    {
        $this->assertSame(10, ChatAction::UploadDocument->getDuration());
    }

    public function test_get_duration_for_location(): void
    {
        $this->assertSame(10, ChatAction::FindLocation->getDuration());
    }

    public function test_get_duration_for_video_note_operations(): void
    {
        $this->assertSame(10, ChatAction::RecordVideoNote->getDuration());
        $this->assertSame(10, ChatAction::UploadVideoNote->getDuration());
    }

    public function test_enum_is_string_backed(): void
    {
        $this->assertIsString(ChatAction::Typing->value);
        $this->assertIsString(ChatAction::UploadPhoto->value);
    }

    public function test_from_method_returns_correct_enum(): void
    {
        $action = ChatAction::from('typing');
        $this->assertSame(ChatAction::Typing, $action);

        $action = ChatAction::from('upload_photo');
        $this->assertSame(ChatAction::UploadPhoto, $action);
    }

    public function test_try_from_method_returns_correct_enum(): void
    {
        $action = ChatAction::tryFrom('typing');
        $this->assertSame(ChatAction::Typing, $action);

        $invalid = ChatAction::tryFrom('invalid_action');
        $this->assertNull($invalid);
    }

    public function test_cases_method_returns_all_enum_cases(): void
    {
        $cases = ChatAction::cases();
        $this->assertCount(10, $cases);
        $this->assertContains(ChatAction::Typing, $cases);
        $this->assertContains(ChatAction::UploadPhoto, $cases);
        $this->assertContains(ChatAction::RecordVideo, $cases);
    }

    public function test_enum_has_all_expected_methods(): void
    {
        $action = ChatAction::Typing;
        $this->assertTrue(method_exists($action, 'isTypingAction'));
        $this->assertTrue(method_exists($action, 'isUploadAction'));
        $this->assertTrue(method_exists($action, 'getDuration'));
    }
}
