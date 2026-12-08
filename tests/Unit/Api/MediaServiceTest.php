<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Api;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Api\Methods\MediaService;
use AhmCho\Telegram\Api\ApiService;
use AhmCho\Telegram\Tests\Helpers\MockHttpClient;
use AhmCho\Telegram\Config\BotConfig;

/**
 * Media Service Tests
 *
 * getFileDownloadUrl() is the only method left on MediaService. Send methods
 * are tested in Unit/Bot/SendMethodsTest.php.
 */
final class MediaServiceTest extends TestCase
{
    private MediaService $mediaService;
    private MockHttpClient $mockClient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockClient = new MockHttpClient();
        $config = new BotConfig('test_token');
        $apiService = new ApiService($this->mockClient, $config);
        $this->mediaService = new MediaService($apiService);
    }

    public function test_getFileDownloadUrl_builds_correct_url(): void
    {
        $url = $this->mediaService->getFileDownloadUrl('photos/file_17.jpg');

        $this->assertSame(
            'https://api.telegram.org/file/bottest_token/photos/file_17.jpg',
            $url
        );
    }

    public function test_getFileDownloadUrl_includes_token(): void
    {
        $url = $this->mediaService->getFileDownloadUrl('voice/file_0.oga');

        $this->assertStringContainsString('test_token', $url);
        $this->assertStringContainsString('voice/file_0.oga', $url);
    }

    public function test_getFileDownloadUrl_with_custom_api_url(): void
    {
        $config = new BotConfig('mytoken', apiUrl: 'https://custom.tg-api.example.com/');
        $apiService = new ApiService($this->mockClient, $config);
        $mediaService = new MediaService($apiService);

        $url = $mediaService->getFileDownloadUrl('documents/report.pdf');

        $this->assertSame(
            'https://custom.tg-api.example.com/file/botmytoken/documents/report.pdf',
            $url
        );
    }

}
