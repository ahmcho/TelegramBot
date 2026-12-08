<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Enums;

/**
 * Chat Action Enumeration
 *
 * Defines supported chat actions for sendChatAction
 */
enum ChatAction: string
{
    case Typing = 'typing';
    case UploadPhoto = 'upload_photo';
    case RecordVideo = 'record_video';
    case UploadVideo = 'upload_video';
    case RecordVoice = 'record_voice';
    case UploadVoice = 'upload_voice';
    case UploadDocument = 'upload_document';
    case FindLocation = 'find_location';
    case RecordVideoNote = 'record_video_note';
    case UploadVideoNote = 'upload_video_note';

    /**
     * Check if this is a typing action
     */
    public function isTypingAction(): bool
    {
        return $this === self::Typing;
    }

    /**
     * Check if this is an upload action
     */
    public function isUploadAction(): bool
    {
        return str_starts_with($this->value, 'upload_');
    }

    /**
     * Get the typical duration for this action in seconds
     */
    public function getDuration(): int
    {
        return match ($this) {
            self::Typing => 5,
            self::UploadPhoto => 5,
            self::RecordVideo, self::UploadVideo => 10,
            self::RecordVoice, self::UploadVoice => 10,
            self::UploadDocument => 10,
            self::FindLocation => 10,
            self::RecordVideoNote, self::UploadVideoNote => 10,
        };
    }
}
