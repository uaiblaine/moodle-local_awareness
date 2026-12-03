<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_awareness\local;

/**
 * The plugin's own link buttons carry no underline, at rest or hovered, in either colour mode.
 *
 * One rule at the end of styles.css lists them, outweighs core's dark-mode underline of a region's links and
 * Bootstrap's hover, and every btn-link the plugin's markup draws is in that list. They are actions standing on
 * their own, never a link inside prose, so the pointer changes their ink and the focus ring marks the keyboard.
 *
 * Test metadata stays in docblocks while 405 is supported (moodle-cs cannot see attributes there).
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @coversNothing
 */
final class link_buttons_css_test extends \advanced_testcase {
    /** @var string The two ids every page's content sits under. */
    private const PAGE = '#page-wrapper #page';

    /**
     * What tells each kind of link button apart in the markup, and the selector of the list that covers it.
     *
     * @return array marker => selector.
     */
    private static function covered(): array {
        return [
            'local-awareness-filter-clear' => self::PAGE . ' .local-awareness-filter-clear',
            'btn-link p-0' => self::PAGE . ' .local-awareness-editor .mform .btn-link.p-0',
        ];
    }

    /**
     * The plugin's stylesheet.
     *
     * @return string Contents of styles.css.
     */
    private function stylesheet(): string {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/styles.css');
    }

    /**
     * The body of the rule whose selector list is exactly the one given.
     *
     * @param string $selectors The selector list, comma and newline separated, as styles.css spells it.
     * @return string The declarations, trimmed.
     */
    private function body_of(string $selectors): string {
        $this->assertSame(
            1,
            preg_match('~^' . preg_quote($selectors, '~') . ' \{\n(.*?)\n\}\n~ms', $this->stylesheet(), $match),
            "styles.css has a top-level rule for:\n{$selectors}"
        );
        return trim($match[1]);
    }

    /**
     * The link buttons' rule at rest, as selectors.
     *
     * @return array The selectors of the rule that takes the underline off.
     */
    private function listed(): array {
        $this->assertSame(
            1,
            preg_match(
                '~^(' . preg_quote(self::PAGE, '~')
                    . ' \.local-awareness-filter-clear,\n[^{]*)\{\n\s*text-decoration: none;\n\}\n~ms',
                $this->stylesheet(),
                $match
            ),
            'The link buttons\' rest rule is one top-level rule of styles.css.'
        );
        return array_map('trim', explode(",\n", trim($match[1])));
    }

    /**
     * The selectors of the hover rule: each listed one, hovered and focused.
     *
     * @return array The selector list of the rule that sets the ink and no underline.
     */
    private function hover_selectors(): array {
        $selectors = [];
        foreach ($this->listed() as $selector) {
            $selectors[] = $selector . ':hover';
            $selectors[] = $selector . ':focus';
        }
        return $selectors;
    }

    /**
     * Every .btn-link the plugin's templates and client code draw is one of the kinds the rule lists.
     *
     * @return void
     */
    public function test_every_link_button_the_plugin_draws_is_in_the_list(): void {
        $listed = $this->listed();
        $root = dirname(__DIR__, 2);
        $found = 0;
        foreach (['templates', 'amd/src', 'classes'] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir));
            foreach ($iterator as $file) {
                if (!$file->isFile() || !preg_match('~\.(mustache|js|php)$~', $file->getFilename())) {
                    continue;
                }
                foreach (file($file->getPathname()) as $number => $line) {
                    if (!preg_match('~class(?:Name)?\s*[=:]\s*["\'][^"\']*\bbtn-link\b~', $line)) {
                        continue;
                    }
                    $found++;
                    $where = substr($file->getPathname(), strlen($root) + 1) . ':' . ($number + 1);
                    $kinds = array_filter(
                        self::covered(),
                        fn(string $marker): bool => str_contains($line, $marker),
                        ARRAY_FILTER_USE_KEY
                    );
                    $this->assertCount(1, $kinds, "{$where} draws a btn-link the link buttons' rule does not list.");
                    $this->assertContains(reset($kinds), $listed, "{$where}: its kind's selector is in the rule.");
                }
            }
        }
        $this->assertGreaterThanOrEqual(1, $found, 'Precondition: the scan finds the btn-links the plugin draws today.');

        // The help icons are core's markup (moodleform), so the template scan cannot see them: pin the kind itself.
        $this->assertContains(self::covered()['btn-link p-0'], $listed);
        $this->assertCount(count(self::covered()), $listed, 'The rule lists exactly the kinds the plugin draws.');
    }

    /**
     * The rule takes the underline off at rest and hovered and changes the ink on hover.
     *
     * @return void
     */
    public function test_the_rule_has_no_underline_and_changes_the_ink(): void {
        $hover = $this->body_of(implode(",\n", $this->hover_selectors()));
        $this->assertSame(
            "color: var(--bs-link-hover-color, var(--bs-primary-text-emphasis, #0a4a84));\n    text-decoration: none;",
            $hover
        );
        $rest = $this->body_of(implode(",\n", $this->listed()));
        $this->assertSame('text-decoration: none;', $rest);
        $this->assertStringNotContainsString('underline', $rest . $hover);
    }

    /**
     * Each selector outweighs core's dark-mode underline, read from core's stylesheet, and its hover outweighs
     * Bootstrap's .btn-link:hover.
     *
     * @return void
     */
    public function test_the_rule_outweighs_core_and_bootstrap(): void {
        $cores = $this->cores_dark_underline();
        $hover = self::specificity('.btn-link:hover');
        $this->assertSame([0, 2, 0], $hover, 'Bootstrap\'s hover underline of a .btn-link.');
        foreach ($this->listed() as $selector) {
            $this->assertStringStartsWith(self::PAGE . ' ', $selector);
            $this->assertGreaterThan(0, self::specificity($selector) <=> $cores, "{$selector} outweighs core's underline.");
            $this->assertGreaterThan(0, self::specificity($selector . ':hover') <=> $hover, "{$selector} outweighs the hover.");
        }
    }

    /**
     * "Clear filters" keeps Bootstrap's link colour at rest, takes the link's hover colour pointed at, and never
     * underlines.
     *
     * @return void
     */
    public function test_clear_filters_takes_the_link_hover_colour(): void {
        $clear = self::PAGE . ' .local-awareness-filter-clear';
        $this->assertContains($clear, $this->listed());
        $this->assertContains($clear . ':hover', $this->hover_selectors());
        $this->assertStringContainsString('text-decoration: none;', $this->body_of(implode(",\n", $this->listed())));
        $this->assertStringContainsString(
            'color: var(--bs-link-hover-color',
            $this->body_of(implode(",\n", $this->hover_selectors()))
        );
    }

    /**
     * A selector's specificity as [ids, classes, elements]: an attribute and a pseudo-class count as a class, a :not()
     * counts as its argument, and the universal selector and the combinators count nothing.
     *
     * @param string $selector One complex selector, no list.
     * @return array The three counts.
     */
    private static function specificity(string $selector): array {
        $total = [0, 0, 0];
        while (preg_match('~:not\(([^()]*)\)~', $selector, $not)) {
            $inner = self::specificity($not[1]);
            foreach ($inner as $i => $count) {
                $total[$i] += $count;
            }
            $selector = str_replace($not[0], ' ', $selector);
        }
        $selector = (string) preg_replace('~\[[^\]]*\]~', ' .attr ', $selector);
        $total[0] += preg_match_all('~#[\w-]+~', $selector);
        $total[1] += preg_match_all('~\.[\w-]+|:(?!:)[\w-]+~', $selector);
        $total[2] += preg_match_all('/(?:^|[\s>+~])([a-z][\w-]*)/i', $selector);
        return $total;
    }

    /**
     * The weight of core's dark-mode underline of #region-main's links, read from core's stylesheet in either
     * spelling 5.3 has shipped, as the heavier, today's selector weighs.
     *
     * Moodle 5.2 and older have no dark mode: the file is absent there and the weight of today's 5.3 selector,
     * [1, 8, 1], stands in, so the rule is held to it on every branch.
     *
     * @return array The three counts of today's selector under #region-main, ids first.
     */
    private function cores_dark_underline(): array {
        global $CFG;
        $new = 'a:not(.btn:not(.btn-link)):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)'
            . ':not(.btn-icon)';
        $file = $CFG->dirroot . '/theme/boost/scss/moodle/dark.scss';
        if (!file_exists($file)) {
            $this->assertFileDoesNotExist($file, 'No dark mode before Moodle 5.3: the constant weight stands in.');
            return [1, 8, 1];
        }
        $core = (string) file_get_contents($file);
        $old = 'a:not(.btn):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)';
        $spelt = [
            $old . " {\n            text-decoration: underline;",
            "a:not(.btn:not(.btn-link)),\n        button.btn-link {\n"
                . "            &:not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link):not(.btn-icon) {\n"
                . "                text-decoration: underline;",
        ];
        $this->assertTrue(
            str_contains($core, $spelt[0]) || str_contains($core, $spelt[1]),
            "Precondition: core's dark-mode underline of links, in one of the two spellings 5.3 has shipped."
        );
        $this->assertStringContainsString("    #region-main,\n", $core, "Precondition: core's rule reaches #region-main.");
        $this->assertSame([0, 2, 0], self::specificity(':not(.btn:not(.btn-link))'), 'A nested :not() counts its argument.');
        $this->assertSame([1, 6, 1], self::specificity('[data-bs-theme="dark"] #region-main ' . $old));
        $cores = self::specificity('[data-bs-theme="dark"] #region-main ' . $new);
        $this->assertSame([1, 8, 1], $cores, 'The helper reads core\'s weight as a browser does.');
        return $cores;
    }
}
