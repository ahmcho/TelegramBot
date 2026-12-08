<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Scripts;

/**
 * Checks README.md and docs/*.md for house style, broken links, page navigation,
 * and the code examples in the docs.
 *
 * Run from the repository root:
 *     php scripts/docs-style-check.php
 *
 * Exit code 0: no issues. Exit code 1: at least one issue.
 *
 * Heuristics (all deterministic):
 * - A sentence ends at ".", "!" or "?" followed by whitespace.
 * - A procedure sentence starts with a word from IMPERATIVE_VERBS. Procedures
 *   must have at most 20 words. Other sentences must have at most 25 words.
 * - A paragraph is a run of prose lines. Each list item starts a new paragraph.
 *   A paragraph must have at most 6 sentences.
 * - A word is a token that contains a letter or a digit.
 * - Inline code counts as one word. Fenced code and HTML lines are not checked for style.
 * - Dash rules run on every line, code included.
 *
 * The functions are pure (string in, issues out) so the gate test can call them
 * on fixture strings. Only collectIssues() and the link check touch the filesystem.
 */
final class DocsStyleChecker
{
    public const string RULE_SENTENCE = 'sentence-length';
    public const string RULE_PARAGRAPH = 'paragraph-length';
    public const string RULE_BANNED = 'banned-term';
    public const string RULE_DASH = 'dash';
    public const string RULE_LINK = 'broken-link';
    public const string RULE_NAV = 'navigation';
    public const string RULE_INDEX = 'index';
    public const string RULE_CODE = 'php-syntax';
    public const string RULE_NAME = 'unknown-name';
    public const string RULE_IMPORT = 'unknown-class';

    public const int MAX_DESCRIPTIVE_WORDS = 25;
    public const int MAX_PROCEDURE_WORDS = 20;
    public const int MAX_PARAGRAPH_SENTENCES = 6;

    /**
     * Whole words and phrases, matched case-insensitively.
     * Hedges, filler openers, "may" (ASD-STE100 rule 9) and the avoid-list (rule 10).
     */
    public const array BANNED_WORDS = [
        'furthermore', 'moreover', 'simply', 'just', 'easily', 'may',
        'e.g.', 'etc.', 'and so on',
        'in this guide', 'in this page', 'in this section',
        "here's the kicker", "here's the thing", 'plot twist', 'let me break this down',
        'the bottom line', 'make no mistake', "it's worth noting", 'dive into', 'game-changer',
        "in today's",
    ];

    /**
     * Word stems, matched at the start of a word: "fundamental" also matches "fundamentally".
     */
    public const array BANNED_STEMS = [
        'delve', 'crucial', 'robust', 'comprehensive', 'nuanced', 'multifaceted', 'pivotal',
        'landscape', 'tapestry', 'underscore', 'foster', 'showcase', 'intricate', 'vibrant',
        'fundamental', 'significant', 'interplay', 'seamless', 'effortless', 'leverage',
        'empower', 'unlock',
    ];

    /** First words that mark a procedure sentence (lowercase). */
    public const array IMPERATIVE_VERBS = [
        'add', 'allow', 'attach', 'avoid', 'build', 'call', 'check', 'choose', 'click', 'compare',
        'configure', 'copy', 'create', 'define', 'delete', 'do', "don't", 'edit', 'enable', 'ensure',
        'escape', 'find', 'follow', 'get', 'grant', 'import', 'include', 'install', 'keep', 'load',
        'make', 'move', 'never', 'open', 'pass', 'pick', 'put', 'read', 'register', 'remove', 'rename',
        'replace', 'reply', 'run', 'save', 'select', 'send', 'set', 'show', 'start', 'store', 'stop',
        'test', 'turn', 'update', 'use', 'verify', 'wrap', 'write',
    ];

    /**
     * Explicit exceptions to a style rule. Add an entry only when the rule is wrong for that line.
     * Each entry needs a reason in the comment above it.
     * 'file' is the repo-relative path, 'rule' is a RULE_* value, 'text' is a substring of the flagged line.
     *
     * @var list<array{file: string, rule: string, text: string}>
     */
    public const array ALLOW = [
        // (none yet)
    ];

    /** Names that the code examples may call without a definition in src/ or tests/Helpers/. */
    public const array BUILT_IN_NAMES = [
        'getMessage', 'getCode', 'getFile', 'getLine', 'getTrace', 'getTraceAsString', 'getPrevious',
        '__toString', '__construct', 'count', 'setUp', 'assertSame', 'assertTrue', 'assertStringContainsString',
        'expectException', 'assertNotNull',
    ];

    /**
     * Style checks on one file. Dash rules run on every line. The other rules skip code.
     *
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function checkText(string $file, string $markdown): array
    {
        $lines = self::classifyLines($markdown);
        $issues = [];

        foreach ($lines as $entry) {
            $raw = $entry['raw'];
            if (str_contains($raw, "\u{2014}")) {
                $issues[] = self::issue($file, $entry['line'], self::RULE_DASH, 'em dash (U+2014); use a period, colon, comma or parentheses', $raw);
            }
            if (preg_match('/\s\x{2013}\s/u', $raw) === 1) {
                $issues[] = self::issue($file, $entry['line'], self::RULE_DASH, 'en dash used as a dash; use a period, colon, comma or parentheses', $raw);
            }
        }

        foreach (self::paragraphs($markdown) as $paragraph) {
            $sentences = self::splitSentences($paragraph['text']);

            if (count($sentences) > self::MAX_PARAGRAPH_SENTENCES) {
                $issues[] = self::issue(
                    $file,
                    $paragraph['line'],
                    self::RULE_PARAGRAPH,
                    sprintf('paragraph has %d sentences (max %d)', count($sentences), self::MAX_PARAGRAPH_SENTENCES),
                    $paragraph['text'],
                );
            }

            foreach ($sentences as $sentence) {
                $words = self::wordCount($sentence);
                $procedure = self::isProcedure($sentence);
                $limit = $procedure ? self::MAX_PROCEDURE_WORDS : self::MAX_DESCRIPTIVE_WORDS;

                if ($words > $limit) {
                    $issues[] = self::issue(
                        $file,
                        $paragraph['line'],
                        self::RULE_SENTENCE,
                        sprintf('%s sentence has %d words (max %d)', $procedure ? 'procedure' : 'descriptive', $words, $limit),
                        $sentence,
                    );
                }
            }
        }

        foreach ($lines as $entry) {
            if (!in_array($entry['kind'], ['prose', 'item', 'table', 'heading'], true)) {
                continue;
            }

            foreach (self::bannedMatches(self::stripInlineSyntax($entry['raw'])) as $term) {
                $issues[] = self::issue($file, $entry['line'], self::RULE_BANNED, sprintf('banned word or phrase: "%s"', $term), $entry['raw']);
            }
        }

        return $issues;
    }

    /**
     * Link check for one file. Checks relative file targets and same-file or cross-file anchors.
     * Skips external URLs, mailto and tg links, and empty targets such as badge placeholders.
     *
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function checkLinks(string $root, string $file, string $markdown): array
    {
        $issues = [];
        $inFence = false;
        $directory = dirname($root . '/' . $file);

        foreach (preg_split('/\r?\n/', $markdown) ?: [] as $index => $raw) {
            $line = $index + 1;

            if (preg_match('/^\s*(```|~~~)/', $raw) === 1) {
                $inFence = !$inFence;
                continue;
            }
            if ($inFence) {
                continue;
            }

            $searchable = self::stripInlineCode($raw);
            preg_match_all('/\]\(([^)\s]*)\)/', $searchable, $matches);

            foreach ($matches[1] as $target) {
                if ($target === '' || preg_match('#^(https?://|mailto:|tg://)#', $target) === 1) {
                    continue;
                }

                [$path, $anchor] = array_pad(explode('#', $target, 2), 2, '');
                $targetFile = $path === '' ? $root . '/' . $file : $directory . '/' . $path;

                if ($path !== '' && !is_file($targetFile)) {
                    $issues[] = self::issue($file, $line, self::RULE_LINK, sprintf('link target not found: %s', $target), $raw);
                    continue;
                }

                if ($anchor !== '' && str_ends_with($targetFile, '.md')) {
                    $targetMarkdown = (string) file_get_contents($targetFile);
                    if (!in_array($anchor, self::headingSlugs($targetMarkdown), true)) {
                        $issues[] = self::issue($file, $line, self::RULE_LINK, sprintf('anchor not found: %s', $target), $raw);
                    }
                }
            }
        }

        return $issues;
    }

    /**
     * Previous and Next links on a docs/NN-*.md page. Pass null for a missing neighbour.
     *
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function checkNavigation(string $file, string $markdown, ?string $previous, ?string $next): array
    {
        $issues = [];
        $prevTarget = self::navTarget($markdown, '/\[←\s*Previous:[^\]]*\]\(([^)\s]+)\)/u');
        $nextTarget = self::navTarget($markdown, '/\[Next:[^\]]*\]\(([^)\s]+)\)/u');

        if ($previous === null && $prevTarget !== null) {
            $issues[] = self::issue($file, 1, self::RULE_NAV, 'first page must not have a Previous link', $prevTarget);
        } elseif ($previous !== null && $prevTarget !== $previous) {
            $issues[] = self::issue($file, 1, self::RULE_NAV, sprintf('Previous link must point to %s (found %s)', $previous, $prevTarget ?? 'none'), $previous);
        }

        if ($next === null && $nextTarget !== null) {
            $issues[] = self::issue($file, 1, self::RULE_NAV, 'last page must not have a Next link', $nextTarget);
        } elseif ($next !== null && $nextTarget !== $next) {
            $issues[] = self::issue($file, 1, self::RULE_NAV, sprintf('Next link must point to %s (found %s)', $next, $nextTarget ?? 'none'), $next);
        }

        return $issues;
    }

    /**
     * The docs index must link every docs/NN-*.md page.
     *
     * @param list<string> $pages Basenames such as 01-introduction.md
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function checkIndex(string $file, string $markdown, array $pages): array
    {
        preg_match_all('/\]\(([^)\s#]+)\)/', $markdown, $matches);
        $linked = $matches[1];
        $issues = [];

        foreach ($pages as $page) {
            if (!in_array($page, $linked, true)) {
                $issues[] = self::issue($file, 1, self::RULE_INDEX, sprintf('index does not link %s', $page), $page);
            }
        }

        return $issues;
    }

    /**
     * Each ```php block must pass `php -l`. A block without an opening tag gets one first.
     *
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function checkPhpSyntax(string $file, string $markdown): array
    {
        $issues = [];

        foreach (self::phpBlocks($markdown) as $block) {
            $code = str_starts_with(ltrim($block['code']), '<?php') ? $block['code'] : "<?php\n" . $block['code'];
            $temp = (string) tempnam(sys_get_temp_dir(), 'docphp');
            file_put_contents($temp, $code);

            $output = [];
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($temp) . ' 2>&1', $output, $status);
            unlink($temp);

            if ($status !== 0) {
                $reason = 'parse error';
                foreach ($output as $outputLine) {
                    if (str_contains($outputLine, 'Parse error:')) {
                        $reason = trim(str_replace($temp, 'block', substr($outputLine, (int) strpos($outputLine, 'Parse error:'))));
                        break;
                    }
                }
                $issues[] = self::issue($file, $block['line'], self::RULE_CODE, 'php -l failed: ' . $reason, $block['code']);
            }
        }

        return $issues;
    }

    /**
     * Every method call in a ```php block must exist in src/ or tests/Helpers/, or be a known built-in.
     *
     * @param list<string> $knownNames
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function checkCallNames(string $file, string $markdown, array $knownNames): array
    {
        $issues = [];

        foreach (self::phpBlocks($markdown) as $block) {
            foreach (preg_split('/\r?\n/', $block['code']) ?: [] as $offset => $codeLine) {
                preg_match_all('/(?:->|::)\s*(\w+)\s*\(/', $codeLine, $matches);

                foreach ($matches[1] as $name) {
                    if (!in_array($name, $knownNames, true)) {
                        $issues[] = self::issue(
                            $file,
                            $block['line'] + $offset,
                            self::RULE_NAME,
                            sprintf('call to %s() is not defined in src/, tests/Helpers/ or PHP built-ins', $name),
                            $codeLine,
                        );
                    }
                }
            }
        }

        return $issues;
    }

    /**
     * Every `use AhmCho\Telegram\...` line in a ```php block must name a file that exists.
     *
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function checkImports(string $root, string $file, string $markdown): array
    {
        $issues = [];

        foreach (self::phpBlocks($markdown) as $block) {
            foreach (preg_split('/\r?\n/', $block['code']) ?: [] as $offset => $codeLine) {
                if (preg_match('/^\s*use\s+(AhmCho\\\\Telegram\\\\[\w\\\\]+)\s*;/', $codeLine, $match) !== 1) {
                    continue;
                }

                $class = $match[1];
                $path = str_starts_with($class, 'AhmCho\\Telegram\\Tests\\')
                    ? $root . '/tests/' . str_replace('\\', '/', substr($class, strlen('AhmCho\\Telegram\\Tests\\'))) . '.php'
                    : $root . '/src/' . str_replace('\\', '/', substr($class, strlen('AhmCho\\Telegram\\'))) . '.php';

                if (!is_file($path)) {
                    $issues[] = self::issue($file, $block['line'] + $offset, self::RULE_IMPORT, sprintf('imported class not found: %s', $class), $codeLine);
                }
            }
        }

        return $issues;
    }

    /**
     * Method names declared in src/ and tests/Helpers/. Used by checkCallNames().
     *
     * @return list<string>
     */
    public static function knownCallNames(string $root): array
    {
        $names = self::BUILT_IN_NAMES;

        foreach (['src', 'tests/Helpers'] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir));
            foreach ($iterator as $fileInfo) {
                if ($fileInfo instanceof \SplFileInfo && $fileInfo->getExtension() === 'php') {
                    preg_match_all('/function\s+(\w+)\s*\(/', (string) file_get_contents($fileInfo->getPathname()), $matches);
                    array_push($names, ...$matches[1]);
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Drop issues that match an ALLOW entry (same file, same rule, text found in the flagged line).
     *
     * @param list<array{file: string, line: int, rule: string, message: string, text: string}> $issues
     * @param list<array{file: string, rule: string, text: string}> $allow
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function applyAllowList(array $issues, array $allow = self::ALLOW): array
    {
        return array_values(array_filter($issues, static function (array $issue) use ($allow): bool {
            foreach ($allow as $entry) {
                if ($entry['file'] === $issue['file'] && $entry['rule'] === $issue['rule'] && str_contains($issue['text'], $entry['text'])) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Every check, in one list. The code checks run php -l and need the PHP binary.
     *
     * @return list<array{file: string, line: int, rule: string, message: string, text: string}>
     */
    public static function collectIssues(string $root, bool $withCodeChecks): array
    {
        $files = ['README.md'];
        $pages = self::docPages($root);
        foreach ($pages as $page) {
            $files[] = 'docs/' . $page;
        }
        $files[] = 'docs/README.md';

        $knownNames = $withCodeChecks ? self::knownCallNames($root) : [];
        $issues = [];

        foreach (array_unique($files) as $file) {
            $markdown = (string) file_get_contents($root . '/' . $file);

            $issues = [...$issues, ...self::checkText($file, $markdown), ...self::checkLinks($root, $file, $markdown)];
            $issues = [...$issues, ...self::checkImports($root, $file, $markdown)];

            if ($withCodeChecks) {
                $issues = [...$issues, ...self::checkPhpSyntax($file, $markdown), ...self::checkCallNames($file, $markdown, $knownNames)];
            }

            $position = array_search(basename($file), $pages, true);
            if ($position !== false && str_starts_with($file, 'docs/')) {
                $previous = $pages[$position - 1] ?? null;
                $next = $pages[$position + 1] ?? null;
                $issues = [...$issues, ...self::checkNavigation($file, $markdown, $previous, $next)];
            }
        }

        $indexMarkdown = (string) file_get_contents($root . '/docs/README.md');
        $issues = [...$issues, ...self::checkIndex('docs/README.md', $indexMarkdown, $pages)];

        return self::applyAllowList($issues);
    }

    /**
     * Command-line entry point. Prints one line per issue.
     */
    public static function run(string $root, bool $withCodeChecks = true): int
    {
        $issues = self::collectIssues($root, $withCodeChecks);

        foreach ($issues as $issue) {
            echo sprintf("%s:%d: [%s] %s\n", $issue['file'], $issue['line'], $issue['rule'], $issue['message']);
        }

        $fileCount = count(self::docPages($root)) + 2;
        echo sprintf("docs-style-check: %d issue(s) in %d file(s)\n", count($issues), $fileCount);

        return $issues === [] ? 0 : 1;
    }

    /**
     * docs/NN-*.md basenames in page order.
     *
     * @return list<string>
     */
    public static function docPages(string $root): array
    {
        $pages = [];
        foreach (glob($root . '/docs/[0-9][0-9]-*.md') ?: [] as $path) {
            $pages[] = basename($path);
        }
        sort($pages, SORT_STRING);

        return $pages;
    }

    /**
     * GitHub-style anchors for every heading in a Markdown document.
     *
     * @return list<string>
     */
    public static function headingSlugs(string $markdown): array
    {
        $slugs = [];
        $seen = [];

        foreach (self::classifyLines($markdown) as $entry) {
            if ($entry['kind'] !== 'heading') {
                continue;
            }

            $text = preg_replace('/^#{1,6}\s+/', '', $entry['raw']) ?? '';
            $text = self::stripLinks(str_replace('`', '', trim($text)));
            $slug = self::slugify($text);

            if (isset($seen[$slug])) {
                $seen[$slug]++;
                $slug .= '-' . $seen[$slug];
            } else {
                $seen[$slug] = 0;
            }

            $slugs[] = $slug;
        }

        return $slugs;
    }

    /**
     * Lowercase, remove punctuation except hyphens and underscores, then turn each space into a hyphen.
     */
    public static function slugify(string $heading): string
    {
        $text = mb_strtolower(trim($heading));
        $text = preg_replace('/[^\p{L}\p{N}\s_-]/u', '', $text) ?? '';

        return str_replace(' ', '-', $text);
    }

    /**
     * Classify each line. Fenced code keeps its line so line numbers match the file.
     *
     * @return list<array{line: int, kind: string, text: string, raw: string}>
     */
    public static function classifyLines(string $markdown): array
    {
        $result = [];
        $inFence = false;

        foreach (preg_split('/\r?\n/', $markdown) ?: [] as $index => $raw) {
            $line = $index + 1;

            if (preg_match('/^\s*(```|~~~)/', $raw) === 1) {
                $inFence = !$inFence;
                $result[] = ['line' => $line, 'kind' => 'code', 'text' => '', 'raw' => $raw];
                continue;
            }

            if ($inFence) {
                $result[] = ['line' => $line, 'kind' => 'code', 'text' => '', 'raw' => $raw];
                continue;
            }

            $trimmed = trim($raw);

            if ($trimmed === '') {
                $kind = 'blank';
            } elseif (str_starts_with($trimmed, '<') || str_starts_with($trimmed, '[![')) {
                $kind = 'html';
            } elseif (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trimmed) === 1) {
                $kind = 'rule';
            } elseif (preg_match('/^#{1,6}\s/', $trimmed) === 1) {
                $kind = 'heading';
            } elseif (str_starts_with($trimmed, '|')) {
                $kind = 'table';
            } else {
                $kind = 'prose';
            }

            $text = $kind === 'prose' || $kind === 'table' ? self::stripInlineSyntax($trimmed) : $trimmed;

            if ($kind === 'prose') {
                if (str_starts_with($text, '>')) {
                    $text = trim(substr($text, 1));
                }
                if (preg_match('/^([-*+]|\d+\.)\s+(.*)$/', $text, $item) === 1) {
                    $kind = 'item';
                    $text = $item[2];
                }
            }

            $result[] = ['line' => $line, 'kind' => $kind, 'text' => $text, 'raw' => $raw];
        }

        return $result;
    }

    /**
     * Prose paragraphs. A list item starts a new paragraph. Blank, heading, table, code and HTML lines end one.
     *
     * @return list<array{line: int, text: string}>
     */
    public static function paragraphs(string $markdown): array
    {
        $paragraphs = [];
        $current = null;

        foreach (self::classifyLines($markdown) as $entry) {
            if ($entry['kind'] === 'item') {
                if ($current !== null) {
                    $paragraphs[] = $current;
                }
                $current = ['line' => $entry['line'], 'text' => $entry['text']];
                continue;
            }

            if ($entry['kind'] === 'prose') {
                $current = $current === null
                    ? ['line' => $entry['line'], 'text' => $entry['text']]
                    : ['line' => $current['line'], 'text' => $current['text'] . ' ' . $entry['text']];
                continue;
            }

            if ($current !== null) {
                $paragraphs[] = $current;
                $current = null;
            }
        }

        if ($current !== null) {
            $paragraphs[] = $current;
        }

        return $paragraphs;
    }

    /**
     * @return list<string>
     */
    public static function splitSentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?])\s+/u', trim($text)) ?: [];
        $sentences = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '' && self::wordCount($part) > 0) {
                $sentences[] = $part;
            }
        }

        return $sentences;
    }

    public static function wordCount(string $sentence): int
    {
        $count = 0;

        foreach (preg_split('/\s+/u', trim($sentence)) ?: [] as $token) {
            if (preg_match('/[\p{L}\p{N}]/u', $token) === 1) {
                $count++;
            }
        }

        return $count;
    }

    public static function isProcedure(string $sentence): bool
    {
        $clean = ltrim($sentence, " \t*_\"'(`");

        if (preg_match("/^[\\p{L}']+/u", $clean, $match) !== 1) {
            return false;
        }

        return in_array(mb_strtolower($match[0]), self::IMPERATIVE_VERBS, true);
    }

    /**
     * Banned words and phrases found in one line of plain text.
     *
     * @return list<string>
     */
    public static function bannedMatches(string $text): array
    {
        $found = [];

        foreach (self::BANNED_WORDS as $term) {
            $quoted = str_replace(["'", '’'], "['’]", preg_quote($term, '/'));
            if (preg_match('/(?<![\p{L}\p{N}_])' . $quoted . '(?![\p{L}\p{N}_])/iu', $text) === 1) {
                $found[] = $term;
            }
        }

        foreach (self::BANNED_STEMS as $stem) {
            if (preg_match('/(?<![\p{L}\p{N}_])' . preg_quote($stem, '/') . '/iu', $text) === 1) {
                $found[] = $stem;
            }
        }

        return $found;
    }

    /**
     * Replace inline code with the word "code" and links with their text.
     */
    public static function stripInlineSyntax(string $text): string
    {
        return self::stripLinks(self::stripInlineCode($text, 'code'));
    }

    /**
     * Replace inline code spans. The replacement keeps the line usable for link checks.
     */
    public static function stripInlineCode(string $text, string $replacement = ''): string
    {
        $text = preg_replace('/``.*?``/', $replacement, $text) ?? $text;

        return preg_replace('/`[^`]*`/', $replacement, $text) ?? $text;
    }

    public static function stripLinks(string $text): string
    {
        return preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $text) ?? $text;
    }

    /**
     * @return list<array{line: int, code: string}>
     */
    public static function phpBlocks(string $markdown): array
    {
        $blocks = [];
        $buffer = null;
        $start = 0;

        foreach (preg_split('/\r?\n/', $markdown) ?: [] as $index => $raw) {
            $trimmed = trim($raw);

            if ($buffer === null) {
                if ($trimmed === '```php') {
                    $buffer = [];
                    $start = $index + 2;
                }
                continue;
            }

            if ($trimmed === '```') {
                $blocks[] = ['line' => $start, 'code' => implode("\n", $buffer)];
                $buffer = null;
                continue;
            }

            $buffer[] = $raw;
        }

        return $blocks;
    }

    /**
     * @return ?string
     */
    private static function navTarget(string $markdown, string $pattern): ?string
    {
        return preg_match($pattern, $markdown, $match) === 1 ? $match[1] : null;
    }

    /**
     * @return array{file: string, line: int, rule: string, message: string, text: string}
     */
    private static function issue(string $file, int $line, string $rule, string $message, string $text): array
    {
        return ['file' => $file, 'line' => $line, 'rule' => $rule, 'message' => $message, 'text' => $text];
    }
}

if (PHP_SAPI === 'cli' && isset($_SERVER['argv'][0]) && realpath($_SERVER['argv'][0]) === __FILE__) {
    exit(DocsStyleChecker::run(dirname(__DIR__)));
}
