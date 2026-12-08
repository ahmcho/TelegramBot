<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Api\Methods;

use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Traits\MarkdownV2EscapeTrait;

/**
 * Media sending with MarkdownV2 caption auto-escaping, media groups with local
 * file uploads, and download URLs. Other media methods: $bot->api()->call().
 */
final class MediaService extends BaseService
{
    use MarkdownV2EscapeTrait;

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendPhoto(array $params): array
    {
        return $this->call(ApiMethod::SendPhoto, $this->escapeForMarkdownV2($params));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendDocument(array $params): array
    {
        return $this->call(ApiMethod::SendDocument, $this->escapeForMarkdownV2($params));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendVideo(array $params): array
    {
        return $this->call(ApiMethod::SendVideo, $this->escapeForMarkdownV2($params));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendAudio(array $params): array
    {
        return $this->call(ApiMethod::SendAudio, $this->escapeForMarkdownV2($params));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendVoice(array $params): array
    {
        return $this->call(ApiMethod::SendVoice, $this->escapeForMarkdownV2($params));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendAnimation(array $params): array
    {
        return $this->call(ApiMethod::SendAnimation, $this->escapeForMarkdownV2($params));
    }

    /**
     * Send an album. CURLFile items in `media` are uploaded as attach:// parts.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function sendMediaGroup(array $params): array
    {
        return $this->call(ApiMethod::SendMediaGroup, $this->prepareMediaGroupAttachments($params));
    }

    /**
     * Public-style download URL for a file_path returned by getFile
     */
    public function getFileDownloadUrl(string $filePath): string
    {
        $config = $this->apiService()->getConfig();
        $base = rtrim($config->getApiUrl(), '/');

        return "{$base}/file/bot{$config->getToken()}/{$filePath}";
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     * @return array<string, mixed>
     */
    private function prepareMediaGroupAttachments(array $params): array
    {
        if (!isset($params['media']) || !is_array($params['media'])) {
            return $params;
        }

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
