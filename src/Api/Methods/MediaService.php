<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Api\Methods;

use AhmCho\Telegram\Api\ApiService;

/**
 * Media helpers that are not Telegram methods. Send methods live on TelegramBot
 * (sendPhoto, sendMediaGroup, ...); this class only builds download URLs.
 */
final readonly class MediaService
{
    public function __construct(private ApiService $apiService)
    {
    }

    /**
     * Download URL for a file_path returned by getFile
     */
    public function getFileDownloadUrl(string $filePath): string
    {
        $config = $this->apiService->getConfig();
        $base = rtrim($config->getApiUrl(), '/');

        return "{$base}/file/bot{$config->getToken()}/{$filePath}";
    }
}
