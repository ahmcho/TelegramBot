<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Docs;

use AhmCho\Telegram\Scripts\DocsStyleChecker;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/scripts/docs-style-check.php';

/**
 * Gate tests for scripts/docs-style-check.php. Each rule has a passing and a failing fixture.
 * The last test runs the checker over README.md and docs/*.md, so a style regression fails the gate.
 */
final class DocsStyleCheckTest extends TestCase
{
    private string $fixtureRoot = '';

    protected function setUp(): void
    {
        $this->fixtureRoot = sys_get_temp_dir() . '/docs-style-' . bin2hex(random_bytes(6));
        mkdir($this->fixtureRoot . '/docs', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->fixtureRoot);
    }

    public function test_flags_descriptive_sentence_over_25_words(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', str_repeat('word ', 25) . 'end.');

        $this->assertSame([DocsStyleChecker::RULE_SENTENCE], $this->rules($issues));
    }

    public function test_accepts_descriptive_sentence_of_exactly_25_words(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', str_repeat('word ', 24) . 'end.');

        $this->assertSame([], $issues);
    }

    public function test_flags_procedure_over_20_words(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', 'Set ' . str_repeat('the ', 19) . 'value.');

        $this->assertSame([DocsStyleChecker::RULE_SENTENCE], $this->rules($issues));
    }

    public function test_accepts_procedure_of_exactly_20_words(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', 'Set ' . str_repeat('the ', 18) . 'value.');

        $this->assertSame([], $issues);
    }

    public function test_detects_procedure_from_first_word(): void
    {
        $this->assertTrue(DocsStyleChecker::isProcedure('Set the token.'));
        $this->assertTrue(DocsStyleChecker::isProcedure("Don't commit the file."));
        $this->assertFalse(DocsStyleChecker::isProcedure('The token is secret.'));
    }

    public function test_fenced_code_is_not_counted_as_prose(): void
    {
        $markdown = "Short sentence.\n\n```php\n" . str_repeat('$x = 1; ', 40) . "\n```\n";

        $this->assertSame([], DocsStyleChecker::checkText('x.md', $markdown));
    }

    public function test_inline_code_counts_as_one_word(): void
    {
        $markdown = 'Use `a b c d e f g h i j k l m n o p q r s t u v w x y z` here.';

        $this->assertSame([], DocsStyleChecker::checkText('x.md', $markdown));
    }

    public function test_flags_paragraph_over_6_sentences(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', str_repeat('Alpha is here. ', 7));

        $this->assertContains(DocsStyleChecker::RULE_PARAGRAPH, $this->rules($issues));
    }

    public function test_accepts_paragraph_of_6_sentences(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', str_repeat('Alpha is here. ', 6));

        $this->assertSame([], $issues);
    }

    public function test_list_items_are_separate_paragraphs(): void
    {
        $markdown = "- One is here. Two is here. Three is here.\n- Four is here. Five is here. Six is here.\n- Seven is here. Eight is here.";

        $this->assertCount(3, DocsStyleChecker::paragraphs($markdown));
        $this->assertSame([], DocsStyleChecker::checkText('x.md', $markdown));
    }

    public function test_banned_words_match_case_insensitively_and_by_stem(): void
    {
        $found = DocsStyleChecker::bannedMatches('Robust tools. We fundamentally agree. It is simply fine.');

        $this->assertContains('robust', $found);
        $this->assertContains('fundamental', $found);
        $this->assertContains('simply', $found);
    }

    public function test_banned_words_respect_word_boundaries(): void
    {
        $this->assertSame([], DocsStyleChecker::bannedMatches('Justify the simple plan.'));
    }

    public function test_avoid_list_and_filler_are_flagged(): void
    {
        $found = DocsStyleChecker::bannedMatches("In this guide we cover tools, e.g. bots, etc. and so on. May be.");

        $this->assertContains('in this guide', $found);
        $this->assertContains('e.g.', $found);
        $this->assertContains('etc.', $found);
        $this->assertContains('and so on', $found);
        $this->assertContains('may', $found);
    }

    public function test_em_dash_is_flagged_in_prose_and_code(): void
    {
        $this->assertSame([DocsStyleChecker::RULE_DASH], $this->rules(DocsStyleChecker::checkText('x.md', "A \u{2014} B.")));
        $this->assertSame([DocsStyleChecker::RULE_DASH], $this->rules(DocsStyleChecker::checkText('x.md', "```php\n// a \u{2014} b\n```")));
    }

    public function test_en_dash_used_as_a_dash_is_flagged_but_range_is_not(): void
    {
        $this->assertSame([DocsStyleChecker::RULE_DASH], $this->rules(DocsStyleChecker::checkText('x.md', "A \u{2013} B.")));
        $this->assertSame([], DocsStyleChecker::checkText('x.md', "Send 2\u{2013}10 items."));
    }

    public function test_banned_words_inside_table_cells_are_flagged(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', "| Name | Notes |\n|---|---|\n| a | This is robust |");

        $this->assertSame([DocsStyleChecker::RULE_BANNED], $this->rules($issues));
    }

    public function test_slugify_matches_github_anchors(): void
    {
        $this->assertSame('media--files', DocsStyleChecker::slugify('Media & Files'));
        $this->assertSame('upgrading-to-20', DocsStyleChecker::slugify('Upgrading to 2.0'));
        $this->assertSame('using-a-psr-3-logger', DocsStyleChecker::slugify('Using a PSR-3 logger'));
    }

    public function test_duplicate_headings_get_numbered_anchors(): void
    {
        $this->assertSame(['example', 'example-1'], DocsStyleChecker::headingSlugs("## Example\n\n## Example"));
    }

    public function test_broken_file_and_anchor_links_are_flagged(): void
    {
        file_put_contents($this->fixtureRoot . '/docs/a.md', "# A\n\n## Media & Files\n");
        $markdown = "[ok](docs/a.md) [anchor](docs/a.md#media--files) [gone](docs/missing.md) [bad](docs/a.md#nope)\n"
            . "[web](https://example.com) [mail](mailto:x@example.com) [badge]()\n";

        $issues = DocsStyleChecker::checkLinks($this->fixtureRoot, 'README.md', $markdown);

        $this->assertSame([DocsStyleChecker::RULE_LINK, DocsStyleChecker::RULE_LINK], $this->rules($issues));
        $this->assertStringContainsString('docs/missing.md', $issues[0]['message']);
        $this->assertStringContainsString('docs/a.md#nope', $issues[1]['message']);
    }

    public function test_same_file_anchor_resolves_against_current_file(): void
    {
        $markdown = "# Top\n\n[back](#top) [nowhere](#missing)\n";
        file_put_contents($this->fixtureRoot . '/README.md', $markdown);

        $issues = DocsStyleChecker::checkLinks($this->fixtureRoot, 'README.md', $markdown);

        $this->assertCount(1, $issues);
        $this->assertStringContainsString('#missing', $issues[0]['message']);
    }

    public function test_navigation_accepts_correct_middle_page(): void
    {
        $markdown = '[← Previous: A](01-a.md) | [Documentation Home](README.md) | [Next: C →](03-c.md)';

        $this->assertSame([], DocsStyleChecker::checkNavigation('docs/02-b.md', $markdown, '01-a.md', '03-c.md'));
    }

    public function test_navigation_flags_missing_and_wrong_links(): void
    {
        $markdown = '[← Previous: A](01-a.md) | [Next: X →](99-x.md)';

        $issues = DocsStyleChecker::checkNavigation('docs/02-b.md', $markdown, '01-a.md', '03-c.md');

        $this->assertSame([DocsStyleChecker::RULE_NAV], $this->rules($issues));
        $this->assertStringContainsString('03-c.md', $issues[0]['message']);
    }

    public function test_first_page_must_not_have_previous_and_last_page_must_not_have_next(): void
    {
        $first = DocsStyleChecker::checkNavigation('docs/01-a.md', '[← Previous: X](00-x.md) [Next: B →](02-b.md)', null, '02-b.md');
        $last = DocsStyleChecker::checkNavigation('docs/03-c.md', '[← Previous: B](02-b.md) [Next: Z →](04-z.md)', '02-b.md', null);

        $this->assertCount(1, $first);
        $this->assertCount(1, $last);
    }

    public function test_index_must_link_every_page(): void
    {
        $issues = DocsStyleChecker::checkIndex('docs/README.md', '[one](01-a.md)', ['01-a.md', '02-b.md']);

        $this->assertSame([DocsStyleChecker::RULE_INDEX], $this->rules($issues));
    }

    public function test_call_names_must_exist_in_known_names(): void
    {
        $markdown = "```php\n" . '$bot->sendMesage(1);' . "\n```\n";

        $issues = DocsStyleChecker::checkCallNames('x.md', $markdown, ['sendMessage']);

        $this->assertSame([DocsStyleChecker::RULE_NAME], $this->rules($issues));
        $this->assertSame([], DocsStyleChecker::checkCallNames('x.md', str_replace('sendMesage', 'sendMessage', $markdown), ['sendMessage']));
    }

    public function test_imports_must_name_existing_classes(): void
    {
        $markdown = "```php\nuse AhmCho\\Telegram\\Enums\\NoSuchEnum;\n```\n";

        $issues = DocsStyleChecker::checkImports(dirname(__DIR__, 3), 'x.md', $markdown);

        $this->assertSame([DocsStyleChecker::RULE_IMPORT], $this->rules($issues));
    }

    public function test_allow_list_suppresses_only_matching_issue(): void
    {
        $issues = DocsStyleChecker::checkText('x.md', "Robust tools.\n\nSimply put.");
        $allow = [['file' => 'x.md', 'rule' => DocsStyleChecker::RULE_BANNED, 'text' => 'Robust']];

        $remaining = DocsStyleChecker::applyAllowList($issues, $allow);

        $this->assertCount(1, $remaining);
        $this->assertStringContainsString('Simply', $remaining[0]['text']);
    }

    public function test_repository_docs_have_no_style_or_link_issues(): void
    {
        $issues = DocsStyleChecker::collectIssues(dirname(__DIR__, 3), false);
        $lines = array_map(
            static fn(array $issue): string => sprintf('%s:%d [%s] %s', $issue['file'], $issue['line'], $issue['rule'], $issue['message']),
            $issues,
        );

        $this->assertSame([], $lines);
    }

    /**
     * @param list<array{rule: string}> $issues
     * @return list<string>
     */
    private function rules(array $issues): array
    {
        return array_map(static fn(array $issue): string => $issue['rule'], $issues);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($directory);
    }
}
