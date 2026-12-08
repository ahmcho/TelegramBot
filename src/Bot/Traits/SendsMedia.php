<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Bot\Traits;

use AhmCho\Telegram\Enums\ApiMethod;

/**
 * Media sends. `caption` is MarkdownV2-escaped when parse_mode is MarkdownV2,
 * except sendMediaGroup, which never escapes (per-item captions are sent as given).
 *
 * Used by TelegramBot. Requires the using class to provide $apiService and
 * escapeForMarkdownV2().
 */
trait SendsMedia
{
    /**
     * @param string|\CURLFile $photo file_id, URL, or a CURLFile for a local upload
     * @param array<string, mixed> $options Other sendPhoto parameters (caption, parse_mode, ...)
     * @return array<string, mixed>
     */
    public function sendPhoto(int|string $chatId, string|\CURLFile $photo, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendPhoto,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'photo' => $photo]),
        );
    }

    /**
     * @param string|\CURLFile $document file_id, URL, or a CURLFile for a local upload
     * @param array<string, mixed> $options Other sendDocument parameters (caption, parse_mode, ...)
     * @return array<string, mixed>
     */
    public function sendDocument(int|string $chatId, string|\CURLFile $document, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendDocument,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'document' => $document]),
        );
    }

    /**
     * @param string|\CURLFile $video file_id, URL, or a CURLFile for a local upload
     * @param array<string, mixed> $options Other sendVideo parameters (caption, parse_mode, ...)
     * @return array<string, mixed>
     */
    public function sendVideo(int|string $chatId, string|\CURLFile $video, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendVideo,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'video' => $video]),
        );
    }

    /**
     * @param string|\CURLFile $audio file_id, URL, or a CURLFile for a local upload
     * @param array<string, mixed> $options Other sendAudio parameters (caption, parse_mode, ...)
     * @return array<string, mixed>
     */
    public function sendAudio(int|string $chatId, string|\CURLFile $audio, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendAudio,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'audio' => $audio]),
        );
    }

    /**
     * @param string|\CURLFile $voice file_id, URL, or a CURLFile for a local upload
     * @param array<string, mixed> $options Other sendVoice parameters (caption, parse_mode, ...)
     * @return array<string, mixed>
     */
    public function sendVoice(int|string $chatId, string|\CURLFile $voice, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendVoice,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'voice' => $voice]),
        );
    }

    /**
     * @param string|\CURLFile $animation file_id, URL, or a CURLFile for a local upload
     * @param array<string, mixed> $options Other sendAnimation parameters (caption, parse_mode, ...)
     * @return array<string, mixed>
     */
    public function sendAnimation(int|string $chatId, string|\CURLFile $animation, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendAnimation,
            $this->escapeForMarkdownV2([...$options, 'chat_id' => $chatId, 'animation' => $animation]),
        );
    }

    /**
     * @param string|\CURLFile $sticker file_id, URL, or a CURLFile for a local upload
     * @param array<string, mixed> $options Other sendSticker parameters (emoji, reply_markup, ...)
     * @return array<string, mixed>
     */
    public function sendSticker(int|string $chatId, string|\CURLFile $sticker, array $options = []): array
    {
        return $this->apiService->call(
            ApiMethod::SendSticker,
            [...$options, 'chat_id' => $chatId, 'sticker' => $sticker],
        );
    }

    /**
     * Send an album. CURLFile items in `media` (or their `thumbnail`) are
     * uploaded as multipart attach:// parts.
     *
     * @param array<int, array<string, mixed>> $media InputMedia items
     * @param array<string, mixed> $options Other sendMediaGroup parameters
     * @return array<int, array<string, mixed>> The sent messages
     */
    public function sendMediaGroup(int|string $chatId, array $media, array $options = []): array
    {
        $params = $this->prepareMediaGroupAttachments([...$options, 'chat_id' => $chatId, 'media' => $media]);

        return $this->apiService->call(ApiMethod::SendMediaGroup, $params);
    }

    /**
     * Rewrites CURLFile items in `media` to attach:// references. When any
     * local file is present, `media` is JSON-encoded and each file is sent as a
     * top-level multipart field named media_attach_N.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function prepareMediaGroupAttachments(array $params): array
    {
        $hasLocalFile = false;
        $attachIndex = 0;

        foreach ($params['media'] as &$item) {
            if (!is_array($item)) {
                continue;
            }

            foreach (['media', 'thumbnail'] as $field) {
                if (isset($item[$field]) && $item[$field] instanceof \CURLFile) {
                    $attachName = 'media_attach_' . $attachIndex++;
                    $params[$attachName] = $item[$field];
                    $item[$field] = 'attach://' . $attachName;
                    $hasLocalFile = true;
                }
            }
        }
        unset($item);

        if ($hasLocalFile) {
            $params['media'] = json_encode($params['media']);
        }

        return $params;
    }
}
