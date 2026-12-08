<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Examples;

use PHPUnit\Framework\TestCase;

/**
 * Regression: messages()->send() and messages()->editText() escape their text
 * when parse_mode is MarkdownV2. Text built with formatter()->bold() already
 * carries MarkdownV2 markers, so passing it through those methods prints the
 * markers as literal asterisks (seen live in menu.php, admin.php and
 * webhook.php). Formatted text must go through api()->call(), which never
 * escapes. This gate scans the example sources so the mistake cannot return.
 *
 * Scope: the scanner follows formatter output into direct arguments and
 * same-file variables. It does not follow values through function parameters,
 * so a helper such as menu.php's sendMessageOrEdit() is covered by review and
 * the live Telegram check, not by this gate.
 */
final class FormattedSendRoutingTest extends TestCase
{
    /** Formatter methods whose output contains MarkdownV2 markers. */
    private const FORMATTER_METHODS = [
        'formatter', 'bold', 'italic', 'underline', 'strikethrough',
        'code', 'pre', 'link', 'mention', 'hashtag',
    ];

    public function test_formatted_text_is_never_sent_through_auto_escaping_messages(): void
    {
        $root = dirname(__DIR__, 3);
        $offenders = [];

        foreach (glob($root . '/examples/*.php') ?: [] as $file) {
            foreach (self::findOffenders((string) file_get_contents($file)) as $line) {
                $offenders[] = basename($file) . ':' . $line;
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'Formatted MarkdownV2 text must use api()->call(), not messages()->send/editText'
        );
    }

    public function test_detector_flags_direct_and_variable_formatter_flows(): void
    {
        $direct = <<<'PHP'
<?php
$bot->messages()->send([
    'text' => $bot->formatter()->bold('x'),
    'parse_mode' => 'MarkdownV2',
]);
PHP;
        $viaVariable = <<<'PHP'
<?php
$f = $bot->formatter();
$text = $f->bold('x') . "\n\n" . $f->escape('y');
$bot->messages()->editText(['text' => $text, 'parse_mode' => 'MarkdownV2']);
PHP;
        $fixed = <<<'PHP'
<?php
$f = $bot->formatter();
$text = $f->bold('x') . "\n\n" . $f->escape('y');
$bot->api()->call(ApiMethod::SEND_MESSAGE, ['text' => $text, 'parse_mode' => 'MarkdownV2']);
$bot->messages()->send(['text' => 'plain', 'parse_mode' => 'MarkdownV2']);
PHP;

        $handTypedCode = <<<'PHP'
<?php
$bot->messages()->send(['text' => 'ID: `abc`', 'parse_mode' => 'MarkdownV2']);
PHP;

        $this->assertSame([2], self::findOffenders($handTypedCode));
        $this->assertSame([2], self::findOffenders($direct));
        $this->assertSame([4], self::findOffenders($viaVariable));
        $this->assertSame([], self::findOffenders($fixed));
    }

    /**
     * Returns the line numbers of messages()->send(...) / editText(...) calls
     * whose arguments contain both MarkdownV2 and formatter output.
     *
     * @return list<int>
     */
    public static function findOffenders(string $source): array
    {
        $tokens = token_get_all($source);
        $count = count($tokens);
        $lines = [];
        $tainted = self::formatterVariables($tokens);

        for ($i = 0; $i < $count; $i++) {
            $method = $tokens[$i];
            if (!is_array($method) || $method[0] !== T_STRING || !in_array($method[1], ['send', 'editText'], true)) {
                continue;
            }

            // Pattern: messages ( ) -> send (
            $arrow = self::previousSignificant($tokens, $i);
            if ($arrow === null || !self::is($tokens[$arrow], T_OBJECT_OPERATOR)) {
                continue;
            }
            $close = self::previousSignificant($tokens, $arrow);
            $open = $close === null ? null : self::previousSignificant($tokens, $close);
            $name = $open === null ? null : self::previousSignificant($tokens, $open);
            if ($name === null || !self::is($tokens[$name], T_STRING, 'messages')) {
                continue;
            }

            $argsOpen = $i + 1;
            while ($argsOpen < $count && self::isSpace($tokens[$argsOpen])) {
                $argsOpen++;
            }
            if (!self::is($tokens[$argsOpen], '(')) {
                continue;
            }

            $args = self::argumentTokens($tokens, $argsOpen);
            // Raw backticks in a MarkdownV2 call are markup typed by hand: escaping prints them.
            $formatted = self::usesFormatter($args)
                || self::usesVariable($args, $tainted)
                || self::hasBacktick($args);
            if ($formatted && self::usesMarkdownV2($args)) {
                $lines[] = $method[2];
            }
        }

        return $lines;
    }

    /**
     * Names of variables assigned from an expression that calls a formatter
     * method (for example `$text = $f->bold(...) . ...;`).
     *
     * @param list<array{0:int,1:string,2:int}|string> $tokens
     * @return array<string, true>
     */
    private static function formatterVariables(array $tokens): array
    {
        $names = [];
        for ($i = 0, $n = count($tokens); $i < $n; $i++) {
            $token = $tokens[$i];
            if (!is_array($token) || $token[0] !== T_VARIABLE) {
                continue;
            }
            $assign = self::nextSignificant($tokens, $i);
            if ($assign === null || !(self::is($tokens[$assign], '=') || self::is($tokens[$assign], '.='))) {
                continue;
            }

            $statement = [];
            for ($j = $assign + 1; $j < $n && !self::is($tokens[$j], ';'); $j++) {
                $statement[] = $tokens[$j];
            }
            if (self::usesFormatter($statement)) {
                $names[$token[1]] = true;
            }
        }

        return $names;
    }

    /**
     * @param list<array{0:int,1:string,2:int}|string> $args
     * @param array<string, true> $names
     */
    private static function usesVariable(array $args, array $names): bool
    {
        foreach ($args as $token) {
            if (is_array($token) && $token[0] === T_VARIABLE && isset($names[$token[1]])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{0:int,1:string,2:int}|string> $tokens
     */
    private static function nextSignificant(array $tokens, int $index): ?int
    {
        for ($k = $index + 1, $n = count($tokens); $k < $n; $k++) {
            if (!self::isSpace($tokens[$k])) {
                return $k;
            }
        }

        return null;
    }

    /**
     * @param list<array{0:int,1:string,2:int}|string> $tokens
     * @return list<array{0:int,1:string,2:int}|string>
     */
    private static function argumentTokens(array $tokens, int $open): array
    {
        $depth = 0;
        $collected = [];
        for ($j = $open, $n = count($tokens); $j < $n; $j++) {
            $token = $tokens[$j];
            if (self::is($token, '(')) {
                $depth++;
            } elseif (self::is($token, ')')) {
                $depth--;
                if ($depth === 0) {
                    break;
                }
            }
            $collected[] = $token;
        }

        return $collected;
    }

    /**
     * @param list<array{0:int,1:string,2:int}|string> $args
     */
    private static function usesFormatter(array $args): bool
    {
        foreach ($args as $token) {
            if (is_array($token) && $token[0] === T_STRING && in_array($token[1], self::FORMATTER_METHODS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{0:int,1:string,2:int}|string> $args
     */
    private static function hasBacktick(array $args): bool
    {
        foreach ($args as $token) {
            if (is_array($token)
                && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)
                && str_contains($token[1], '`')
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{0:int,1:string,2:int}|string> $args
     */
    private static function usesMarkdownV2(array $args): bool
    {
        foreach ($args as $token) {
            if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING && str_contains($token[1], 'MarkdownV2')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{0:int,1:string,2:int}|string> $tokens
     */
    private static function previousSignificant(array $tokens, int $index): ?int
    {
        for ($k = $index - 1; $k >= 0; $k--) {
            if (!self::isSpace($tokens[$k])) {
                return $k;
            }
        }

        return null;
    }

    /**
     * @param array{0:int,1:string,2:int}|string $token
     */
    private static function isSpace(array|string $token): bool
    {
        return is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
    }

    /**
     * @param array{0:int,1:string,2:int}|string $token
     */
    private static function is(array|string $token, int|string $expected, ?string $text = null): bool
    {
        if (is_string($token)) {
            return is_string($expected) && $token === $expected;
        }

        return $token[0] === $expected && ($text === null || $token[1] === $text);
    }
}
