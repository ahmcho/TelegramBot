<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Enums;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Enums\ParseMode;

/**
 * ParseMode Enum Tests
 */
final class ParseModeTest extends TestCase
{
    public function test_enum_values_are_correct(): void
    {
        $this->assertSame('Markdown', ParseMode::Markdown->value);
        $this->assertSame('MarkdownV2', ParseMode::MarkdownV2->value);
        $this->assertSame('HTML', ParseMode::Html->value);
    }

    public function test_requires_escaping_for_markdown_v2(): void
    {
        $this->assertTrue(ParseMode::MarkdownV2->requiresEscaping());
    }

    public function test_requires_escaping_for_markdown(): void
    {
        $this->assertFalse(ParseMode::Markdown->requiresEscaping());
    }

    public function test_requires_escaping_for_html(): void
    {
        $this->assertFalse(ParseMode::Html->requiresEscaping());
    }

    public function test_enum_is_string_backed(): void
    {
        $this->assertIsString(ParseMode::Markdown->value);
        $this->assertIsString(ParseMode::MarkdownV2->value);
        $this->assertIsString(ParseMode::Html->value);
    }

    public function test_from_method_returns_correct_enum(): void
    {
        $mode = ParseMode::from('Markdown');
        $this->assertSame(ParseMode::Markdown, $mode);

        $mode = ParseMode::from('MarkdownV2');
        $this->assertSame(ParseMode::MarkdownV2, $mode);

        $mode = ParseMode::from('HTML');
        $this->assertSame(ParseMode::Html, $mode);
    }

    public function test_try_from_method_returns_correct_enum(): void
    {
        $mode = ParseMode::tryFrom('Markdown');
        $this->assertSame(ParseMode::Markdown, $mode);

        $mode = ParseMode::tryFrom('HTML');
        $this->assertSame(ParseMode::Html, $mode);

        $invalid = ParseMode::tryFrom('InvalidMode');
        $this->assertNull($invalid);
    }

    public function test_cases_method_returns_all_enum_cases(): void
    {
        $cases = ParseMode::cases();
        $this->assertCount(3, $cases);
        $this->assertContains(ParseMode::Markdown, $cases);
        $this->assertContains(ParseMode::MarkdownV2, $cases);
        $this->assertContains(ParseMode::Html, $cases);
    }

    public function test_enum_has_all_expected_methods(): void
    {
        $mode = ParseMode::MarkdownV2;
        $this->assertTrue(method_exists($mode, 'requiresEscaping'));
    }

    public function test_markdown_v2_value_matches_escape_trait_comparison_string(): void
    {
        // MarkdownV2EscapeTrait compares parse_mode against ParseMode::MarkdownV2->value.
        // This ensures the enum value stays in sync with what services pass as parse_mode.
        $this->assertSame('MarkdownV2', ParseMode::MarkdownV2->value);
    }

    public function test_all_parse_modes_are_different(): void
    {
        $this->assertNotSame(ParseMode::Markdown, ParseMode::MarkdownV2);
        $this->assertNotSame(ParseMode::Markdown, ParseMode::Html);
        $this->assertNotSame(ParseMode::MarkdownV2, ParseMode::Html);
    }
}
