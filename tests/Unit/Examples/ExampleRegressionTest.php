<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Examples;

use PHPUnit\Framework\TestCase;

/**
 * Regression guards for example bots that were verified in a live Telegram chat.
 *
 * Each example runs an endless polling or webhook loop, so these tests read the
 * source and pin the send contract. A bug here shows up as the wrong escaping
 * in a real chat, which these guards catch without network access.
 */
final class ExampleRegressionTest extends TestCase
{
    private static function source(string $relativePath): string
    {
        $source = file_get_contents(__DIR__ . '/../../../' . $relativePath);
        self::assertIsString($source, "Cannot read {$relativePath}");

        return $source;
    }

    /**
     * Regression: /info printed "*Bot Information*" with literal asterisks because
     * the markup went through the escaping sendMessage(). The markup must be built
     * with the formatter and sent raw, and the names from Telegram must be escaped.
     */
    public function test_commands_demo_info_renders_bold_heading_and_escapes_names(): void
    {
        $source = self::source('examples/commands-demo.php');

        $this->assertStringContainsString("\$f->bold('Bot Information')", $source);
        $this->assertStringContainsString("\$f->escape(\$me['first_name'])", $source);
        $this->assertStringContainsString("\$f->escape(\$me['username'])", $source);
        $this->assertDoesNotMatchRegularExpression('/^\s*\$bot->sendMessage\(\s*$/m', $this->infoBlock($source));
    }

    /**
     * Regression: the webhook echo used legacy Markdown with raw user text. A user
     * who typed "100_000" got a "can't parse entities" error from Telegram.
     */
    public function test_public_webhook_echo_escapes_user_text(): void
    {
        $source = self::source('public/webhook.php');

        $start = strpos($source, '// Simple echo for non-command messages');
        $this->assertNotFalse($start, 'echo block not found');
        $end = strpos($source, 'return;', $start);
        $this->assertNotFalse($end, 'echo block end not found');
        $echo = substr($source, $start, $end - $start);

        $this->assertStringContainsString("\$f->bold(\$text)", $echo);
        $this->assertStringContainsString("'parse_mode' => 'MarkdownV2'", $echo);
        $this->assertStringNotContainsString("'Markdown'", $echo);
    }

    /**
     * Regression: /group only printed a note and never sent an album. The handler
     * must call sendMediaGroup() with at least two photo items.
     */
    public function test_media_group_example_sends_an_album(): void
    {
        $source = self::source('examples/media.php');

        $body = $this->functionBody($source, 'handleMediaGroup');
        $this->assertStringContainsString('$bot->sendMediaGroup($chatId, [', $body);
        $this->assertGreaterThanOrEqual(2, substr_count($body, "'type' => 'photo'"));
        $this->assertStringContainsString("\$f->escape('Album photo 1 of 2", $body);
    }

    /** Returns the text of the `$bot->sendMessage(` call that follows the info handler. */
    private function infoBlock(string $source): string
    {
        $start = strpos($source, "->register('info'");
        $this->assertNotFalse($start, 'info handler not found');
        $end = strpos($source, "->register('time'", $start);
        $this->assertNotFalse($end, 'time handler not found');

        return substr($source, $start, $end - $start);
    }

    /** Returns the body of a top-level PHP function. */
    private function functionBody(string $source, string $name): string
    {
        $start = strpos($source, "function {$name}(");
        $this->assertNotFalse($start, "function {$name} not found");
        $end = strpos($source, "\nfunction ", $start + 1);

        return $end === false ? substr($source, $start) : substr($source, $start, $end - $start);
    }
}
