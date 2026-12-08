<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Examples;

use PHPUnit\Framework\TestCase;

/**
 * Regression: PHP does not expand `\n` inside single-quoted strings. Bot
 * replies written that way reach Telegram with a literal backslash-n
 * (seen live in ecommerce.php and support.php). This gate scans the source
 * tokens so the bug cannot return.
 */
final class SingleQuotedNewlineTest extends TestCase
{
    public function test_no_single_quoted_literal_contains_backslash_n(): void
    {
        $root = dirname(__DIR__, 3);
        $files = array_merge(
            glob($root . '/examples/*.php') ?: [],
            glob($root . '/src/*.php') ?: [],
            glob($root . '/src/*/*.php') ?: [],
            glob($root . '/src/*/*/*.php') ?: [],
        );

        $offenders = [];
        foreach ($files as $file) {
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
                    continue;
                }
                if ($token[1][0] === "'" && str_contains($token[1], '\\n')) {
                    $offenders[] = basename($file) . ':' . $token[2];
                }
            }
        }

        $this->assertSame([], $offenders, 'Use double quotes for strings containing \\n');
    }
}
