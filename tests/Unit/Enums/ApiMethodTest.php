<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Enums;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Enums\ApiMethod;

/**
 * ApiMethod Enum Tests
 */
final class ApiMethodTest extends TestCase
{
    public function test_enum_values_are_correct(): void
    {
        $this->assertSame('getUpdates', ApiMethod::GetUpdates->value);
        $this->assertSame('sendMessage', ApiMethod::SendMessage->value);
        $this->assertSame('sendPhoto', ApiMethod::SendPhoto->value);
        $this->assertSame('sendDocument', ApiMethod::SendDocument->value);
        $this->assertSame('setWebhook', ApiMethod::SetWebhook->value);
    }

    public function test_answer_pre_checkout_query_case_exists(): void
    {
        $this->assertSame('answerPreCheckoutQuery', ApiMethod::AnswerPreCheckoutQuery->value);
        $this->assertSame(ApiMethod::AnswerPreCheckoutQuery, ApiMethod::from('answerPreCheckoutQuery'));
    }

    public function test_is_bulk_capable_for_send_message(): void
    {
        $this->assertTrue(ApiMethod::SendMessage->isBulkCapable());
    }

    public function test_is_bulk_capable_for_media_methods(): void
    {
        $this->assertTrue(ApiMethod::SendPhoto->isBulkCapable());
        $this->assertTrue(ApiMethod::SendDocument->isBulkCapable());
        $this->assertTrue(ApiMethod::SendVideo->isBulkCapable());
        $this->assertTrue(ApiMethod::SendAudio->isBulkCapable());
        $this->assertTrue(ApiMethod::SendVoice->isBulkCapable());
        $this->assertTrue(ApiMethod::SendAnimation->isBulkCapable());
        $this->assertTrue(ApiMethod::CopyMessage->isBulkCapable());
    }

    public function test_is_not_bulk_capable_for_non_bulk_methods(): void
    {
        $this->assertFalse(ApiMethod::GetUpdates->isBulkCapable());
        $this->assertFalse(ApiMethod::GetMe->isBulkCapable());
        $this->assertFalse(ApiMethod::SetWebhook->isBulkCapable());
        $this->assertFalse(ApiMethod::GetWebhookInfo->isBulkCapable());
        $this->assertFalse(ApiMethod::BanChatMember->isBulkCapable());
    }

    public function test_required_params_for_send_message(): void
    {
        $required = ApiMethod::SendMessage->requiredParams();
        $this->assertContains('chat_id', $required);
        $this->assertContains('text', $required);
        $this->assertCount(2, $required);
    }

    public function test_required_params_for_send_photo(): void
    {
        $required = ApiMethod::SendPhoto->requiredParams();
        $this->assertContains('chat_id', $required);
        $this->assertContains('photo', $required);
        $this->assertCount(2, $required);
    }

    public function test_required_params_for_copy_message(): void
    {
        $required = ApiMethod::CopyMessage->requiredParams();
        $this->assertContains('chat_id', $required);
        $this->assertContains('from_chat_id', $required);
        $this->assertContains('message_id', $required);
        $this->assertCount(3, $required);
    }

    public function test_required_params_for_non_send_methods(): void
    {
        // Default case returns ['chat_id']
        $this->assertSame(['chat_id'], ApiMethod::GetUpdates->requiredParams());
        $this->assertSame(['chat_id'], ApiMethod::GetMe->requiredParams());
        $this->assertSame(['chat_id'], ApiMethod::GetWebhookInfo->requiredParams());
    }

    public function test_enum_is_string_backed(): void
    {
        $this->assertIsString(ApiMethod::SendMessage->value);
    }

    public function test_enum_has_all_expected_methods(): void
    {
        $method = ApiMethod::SendMessage;
        $this->assertTrue(method_exists($method, 'isBulkCapable'));
        $this->assertTrue(method_exists($method, 'requiredParams'));
    }

    public function test_from_method_returns_correct_enum(): void
    {
        $method = ApiMethod::from('sendMessage');
        $this->assertSame(ApiMethod::SendMessage, $method);
    }

    public function test_try_from_method_returns_correct_enum(): void
    {
        $method = ApiMethod::tryFrom('sendMessage');
        $this->assertSame(ApiMethod::SendMessage, $method);

        $invalid = ApiMethod::tryFrom('invalidMethod');
        $this->assertNull($invalid);
    }

    public function test_cases_method_returns_all_enum_cases(): void
    {
        $cases = ApiMethod::cases();
        $this->assertIsArray($cases);
        $this->assertNotEmpty($cases);
        $this->assertInstanceOf(ApiMethod::class, $cases[0]);
    }
}
