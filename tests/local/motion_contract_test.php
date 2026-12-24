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

use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The dialogue's motion and layout rules, pinned in the stylesheet and the JavaScript.
 *
 * Nothing else in the pipeline reads a stylesheet for meaning (stylelint checks syntax), so the
 * contract is scanned here. Every scan asserts it found something before it asserts anything
 * about what it found.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(awareness::class)]
final class motion_contract_test extends \basic_testcase {
    /**
     * The plugin's stylesheet, comments stripped.
     *
     * @return string
     */
    private function css(): string {
        $css = file_get_contents(dirname(__DIR__, 2) . '/styles.css');
        $this->assertNotFalse($css);

        return preg_replace('~/\*.*?\*/~s', '', $css);
    }

    /**
     * A source file of the plugin.
     *
     * @param string $relative Path from the plugin root.
     * @return string
     */
    private function read(string $relative): string {
        $contents = file_get_contents(dirname(__DIR__, 2) . '/' . $relative);
        $this->assertNotFalse($contents, "Could not read {$relative}");

        return $contents;
    }

    /**
     * The rule blocks of a stylesheet chunk, in source order.
     *
     * A list rather than a map keyed by selector: the same selector can open two rules, and a map
     * would keep only the last, hiding the first from every scan below.
     *
     * @param string $css The chunk.
     * @return array List of [selector list, declarations] pairs.
     */
    private function rules(string $css): array {
        $rules = [];
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $rules[] = [trim($match[1]), trim($match[2])];
        }

        return $rules;
    }

    /**
     * The specificity of one selector, as [ids, classes, types].
     *
     * Enough for the selectors this test reads: ids, classes, attribute selectors, pseudo-classes
     * and type selectors. Pseudo-elements are dropped, and :not() or :has() count as one
     * pseudo-class rather than by their argument, so it is not for selectors using those.
     *
     * @param string $selector One selector, not a list.
     * @return array The three counts, comparable with the spaceship operator.
     */
    private function specificity(string $selector): array {
        $selector = preg_replace('/::[\w-]+/', '', $selector);
        $ids = preg_match_all('/#[\w-]+/', $selector);
        $classes = preg_match_all('/\.[\w-]+|\[[^\]]*\]|:[\w-]+/', $selector);
        $rest = preg_replace('/#[\w-]+|\.[\w-]+|\[[^\]]*\]|:[\w-]+(\([^)]*\))?/', ' ', $selector);
        $types = preg_match_all('/(?<![\w-])[a-z][a-z0-9]*/i', $rest);

        return [$ids, $classes, $types];
    }

    /**
     * Every entrance animation and the shake are silenced under reduced motion and on the test site.
     *
     * The reduced-motion block may collapse the entrances to a fade rather than nothing; the test
     * site gets none, because WebDriver clicks where the box was a frame ago.
     */
    public function test_every_dialogue_animation_has_both_motion_guards(): void {
        $css = $this->css();

        preg_match_all(
            '/\.local-awareness-notice(?:\.[a-z0-9-]+)*\s*\{[^}]*\banimation\s*:\s*local-awareness-enter-[^;]+;/',
            $css,
            $matches
        );
        $animated = $matches[0];
        $this->assertGreaterThanOrEqual(5, count($animated), 'Found too few entrance rules for the scan to mean anything.');

        // Every reduced-motion block in the file, joined: the spinner has one of its own, earlier.
        preg_match_all('/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{(.*?)\}\s*\}/s', $css, $blocks);
        $reduced = implode("\n", $blocks[1]);
        $this->assertNotEmpty($reduced, 'No prefers-reduced-motion block in styles.css.');
        $this->assertMatchesRegularExpression(
            '/\.local-awareness-notice\[class\*="local-awareness-anim-"\]\s*\{[^}]*'
                . 'animation\s*:\s*(none|local-awareness-enter-fade)/',
            $reduced,
            'The reduced-motion block does not collapse the entrance animations.'
        );
        $this->assertMatchesRegularExpression(
            '/\.local-awareness-notice\.jelly-anim\s*\{[^}]*animation\s*:\s*none/',
            $reduced,
            'The refused-click shake still plays under reduced motion.'
        );

        $this->assertMatchesRegularExpression(
            '/body\.behat-site\s+\.local-awareness-notice\[class\*="local-awareness-anim-"\][^{]*\{[^}]*animation\s*:\s*none/',
            $css,
            'The test site still gets the entrance animations.'
        );
        $this->assertMatchesRegularExpression(
            '/body\.behat-site[^{]*\.local-awareness-notice\.jelly-anim[^{]*\{[^}]*animation\s*:\s*none/',
            $css,
            'The test site still gets the refused-click shake.'
        );

        // Every declared entrance is at least 200 ms: anything shorter reads as a flicker.
        foreach ($animated as $rule) {
            preg_match('/animation\s*:\s*local-awareness-enter-[a-z-]+\s+(\d+)ms/', $rule, $duration);
            $this->assertNotEmpty($duration, "Entrance rule without a millisecond duration: {$rule}");
            $this->assertGreaterThanOrEqual(200, (int) $duration[1], $rule);
        }
    }

    /**
     * The stylesheet has a rule for every layout, position and animation the persistent allows.
     *
     * A value the CSS has no rule for renders as the default and the stored choice lies. The
     * classic layout, the centre position and the "none" animation are the defaults and need no
     * rule of their own.
     */
    public function test_the_stylesheet_knows_every_vocabulary_value(): void {
        $css = $this->css();

        foreach (array_diff(awareness::TEMPLATES, ['classic']) as $template) {
            $this->assertStringContainsString(
                ".local-awareness-notice.local-awareness-tpl-{$template}",
                $css,
                "No rule for the {$template} layout."
            );
        }
        foreach (array_diff(awareness::POSITIONS, ['center']) as $position) {
            $this->assertStringContainsString(
                ".local-awareness-notice.local-awareness-pos-{$position}",
                $css,
                "No rule for the {$position} position."
            );
        }
        $this->assertStringContainsString(
            '.local-awareness-notice.local-awareness-pos-center',
            $css,
            'The centre is a real centre, and needs its rule.'
        );
        foreach (array_diff(awareness::ANIMATIONS, ['none']) as $animation) {
            $this->assertStringContainsString(
                ".local-awareness-notice.local-awareness-anim-{$animation}",
                $css,
                "No rule for the {$animation} entrance."
            );
        }
    }

    /**
     * No layout removes the header from the DOM: it holds the close button and the dialogue's name.
     *
     * aria-labelledby points at the title inside the header, so display:none on it would strip the
     * dialogue's accessible name in that layout. A layout may strip the header's chrome, not the
     * element.
     */
    public function test_no_layout_hides_the_header(): void {
        $rules = $this->rules($this->css());
        $checked = 0;
        foreach ($rules as [$selector, $declarations]) {
            if (!str_contains($selector, '.local-awareness-tpl-') || !str_contains($selector, '.modal-header')) {
                continue;
            }
            $checked++;
            $this->assertDoesNotMatchRegularExpression(
                '/\bdisplay\s*:\s*none\b/',
                $declarations,
                "{$selector} removes the header, and the dialogue's name with it."
            );
            $this->assertDoesNotMatchRegularExpression(
                '/\bvisibility\s*:\s*hidden\b/',
                $declarations,
                "{$selector} hides the header, and the close button with it."
            );
        }
        $this->assertGreaterThan(0, $checked, 'No layout rule touches the header, so the scan checked nothing.');

        // The header is also the only home of the header close button in the template.
        $template = $this->read('templates/modal_notice.mustache');
        $this->assertMatchesRegularExpression(
            '/<div class="modal-header[^>]*data-region="header">.*?id="awareness-closebtn".*?<\/div>\s*'
                . '(?:\{\{!.*?\}\}\s*)?<div class="local-awareness-media"/s',
            $template,
            'The header close button has moved out of the header.'
        );
    }

    /**
     * No rule sets, on an element of the dialogue template, a property one of that element's own
     * utility classes already sets with !important.
     *
     * Bootstrap generates its utilities with !important on both branches, so such a declaration is
     * dead whatever its specificity. The element-to-utility map is read from the template, and a
     * class on an addressed element that $owners does not name fails the test, so a utility added
     * there has to be given its properties here before anything else is checked.
     */
    public function test_no_rule_fights_a_utility_the_template_wears(): void {
        $owners = [
            'rounded' => ['border-radius'],
            'border-0' => [
                'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-width', 'border-style',
            ],
            'shadow-lg' => ['box-shadow'],
            'd-flex' => ['display'],
            'd-none' => ['display'],
            'px-4' => [
                'padding', 'padding-left', 'padding-right', 'padding-inline', 'padding-inline-start', 'padding-inline-end',
            ],
            'py-3' => ['padding', 'padding-top', 'padding-bottom', 'padding-block'],
            'pb-4' => ['padding', 'padding-bottom', 'padding-block'],
            'ms-2' => ['margin', 'margin-left', 'margin-inline-start'],
            'ms-auto' => ['margin', 'margin-left', 'margin-inline-start'],
            'justify-content-between' => ['justify-content'],
            'align-items-center' => ['align-items'],
        ];
        $subjects = [
            'modal-dialog', 'modal-content', 'modal-header', 'modal-title', 'btn-close', 'modal-body', 'modal-footer', 'form-check',
        ];

        /*
         * What each addressed element wears, read from the template: every class except the
         * subjects themselves, core's modal-* component names, the plugin's own names (local-awareness-*)
         * and Mustache blocks. Whatever is left is a utility and must be in $owners.
         */
        preg_match_all('/<(?:div|button|h5|input)\b[^>]*\bclass="([^"]+)"/', $this->read('templates/modal_notice.mustache'), $tags);
        $worn = [];
        foreach ($tags[1] as $classes) {
            $list = preg_split('/\s+/', trim(preg_replace('/\{\{.*?\}\}/', '', $classes)));
            foreach ($subjects as $subject) {
                if (in_array($subject, $list, true)) {
                    $worn[$subject] = array_values(array_filter($list, static function (string $class) use ($subjects): bool {
                        return !in_array($class, $subjects, true)
                            && !preg_match('/^(local-awareness|modal)-/', $class);
                    }));
                }
            }
        }
        $this->assertContains('d-flex', $worn['modal-footer'] ?? [], 'the footer no longer wears d-flex; the map read nothing');
        $unknown = array_diff(array_merge(...array_values($worn)), array_keys($owners));
        $this->assertSame([], array_values($unknown), 'a utility on the template has no owner map entry');
        $wears = [];
        foreach ($worn as $subject => $utilities) {
            $wears[$subject] = array_values(array_intersect($utilities, array_keys($owners)));
        }

        $checked = 0;
        $dead = [];
        foreach ($this->rules($this->css()) as [$group, $declarations]) {
            foreach (explode(',', $group) as $selector) {
                $compounds = preg_split('/[\s>+~]+/', trim($selector));
                $last = end($compounds);
                if ($last === false || str_contains($last, '::')) {
                    continue;
                }
                foreach ($wears as $subject => $utilities) {
                    if (!preg_match('/\.' . preg_quote($subject, '/') . '(?![\w-])/', $last)) {
                        continue;
                    }
                    $checked++;
                    foreach ($utilities as $utility) {
                        foreach ($owners[$utility] as $property) {
                            if (preg_match('/(^|[;\s])' . preg_quote($property, '/') . '\s*:/', $declarations)) {
                                $dead[] = "{$selector} sets {$property}, which {$utility} owns with !important";
                            }
                        }
                    }
                }
            }
        }
        $this->assertGreaterThan(10, $checked, 'the scan reached almost no rule on the template\'s elements');
        $this->assertSame([], $dead, "dead declarations:\n" . implode("\n", $dead));
    }

    /**
     * On a narrow screen the banner breaks its line: title and close, then the text, then the buttons.
     *
     * On one line a phone showed the title and none of the text, and a title of some length pushed the
     * close button out of the screen. The first half holds at every width: the title can shrink.
     */
    public function test_the_banner_can_be_read_on_a_narrow_screen(): void {
        $css = $this->css();
        $of = function (string $css, string $element): string {
            $found = '';
            foreach ($this->rules($css) as [$selector, $declarations]) {
                if (preg_match('/^\.local-awareness-notice\.local-awareness-tpl-banner[ >]+\.' . $element . '$/', $selector)) {
                    $found .= $declarations;
                }
            }
            return $found;
        };
        $order = static fn(string $declarations): int => preg_match('/\border: (\d)/', $declarations, $match) ? (int) $match[1] : 0;

        // Every narrow block of the sheet, and the sheet without them.
        preg_match_all('/@media \(max-width: 40rem\) \{((?:[^{}]*\{[^{}]*\})*)\s*\}/', $css, $blocks);
        $narrow = implode("\n", $blocks[1]);
        $wide = str_replace($blocks[0], '', $css);

        $this->assertStringContainsString('min-width: 0', $of($wide, 'modal-title'), 'a long title pushes the rest out');
        $this->assertStringContainsString('nowrap', $of($wide, 'modal-body'), 'the strip is no longer one line');

        $this->assertStringContainsString('flex-wrap: wrap', $of($narrow, 'modal-content'));
        $this->assertStringContainsString('white-space: normal', $of($narrow, 'modal-body'));
        foreach (['modal-body', 'modal-footer'] as $row) {
            $this->assertStringContainsString('flex: 1 1 100%', $of($narrow, $row), "{$row} has no row of its own");
        }
        $orders = [
            $order($of($wide, 'modal-title')),
            $order($of($narrow, 'btn-close')),
            $order($of($narrow, 'modal-body')),
            $order($of($narrow, 'modal-footer')),
        ];
        $this->assertSame([1, 2, 3, 4], $orders, 'the close button leaves the first row');
    }

    /**
     * Every button and input of the dialogue shows a keyboard focus ring in the theme's colour.
     *
     * Core's button.btn-close:focus and input[type="checkbox"]:focus zero the outline at (0,2,1),
     * and core's sheet is compiled after the plugin's, so a tie goes to core: the ring has to score
     * higher. And no dialogue focus rule may zero the outline, because whichever such rule outranks
     * a ring hides it (the carousel's own ring was lost that way).
     *
     * @return void
     */
    public function test_the_dialogue_keeps_a_visible_focus_ring(): void {
        $core = [0, 2, 1];
        $this->assertSame($core, $this->specificity('button.btn-close:focus'), 'the specificity helper misreads core\'s rule');
        $this->assertSame($core, $this->specificity('input[type="checkbox"]:focus'), 'the helper misreads an attribute');

        $focusrules = 0;
        $zeroed = [];
        $rings = [];
        foreach ($this->rules($this->css()) as [$group, $declarations]) {
            foreach (array_map('trim', explode(',', $group)) as $selector) {
                if (!str_contains($selector, ':focus') || !preg_match('/\.local-awareness-(notice|carousel)\b/', $selector)) {
                    continue;
                }
                $focusrules++;
                if (preg_match('/(^|[;\s])outline\s*:\s*(0|none)\b/', $declarations)) {
                    $zeroed[] = $selector;
                }
                $ring = preg_match('/(^|[;\s])outline\s*:\s*[2-9]px solid var\(--la-focus\)/', $declarations);
                if ($ring && preg_match('/\b(button|input):focus-visible$/', $selector, $element)) {
                    $rings[$element[1]][] = $selector;
                }
            }
        }

        $this->assertGreaterThan(0, $focusrules, 'no dialogue focus rule found; the scan is blind');
        $this->assertSame([], $zeroed, 'these dialogue focus rules remove the outline');
        foreach (['button', 'input'] as $element) {
            $this->assertNotEmpty($rings[$element] ?? [], "no rule outlines a focused {$element} of the dialogue in --la-focus");
            foreach ($rings[$element] as $selector) {
                $this->assertSame(
                    1,
                    $this->specificity($selector) <=> $core,
                    "{$selector} does not outrank core's focus rule, which zeroes the outline"
                );
            }
        }

        // The ring reaches the carousel because its arrows and dots are buttons inside the content box.
        $carousel = $this->read('templates/notice/carousel.mustache');
        $this->assertSame(2, preg_match_all('/<button\b[^>]*\bclass="local-awareness-carousel-arrow\b/', $carousel));
        $this->assertSame(1, preg_match_all('/<button\b[^>]*\bclass="local-awareness-carousel-dot\b/', $carousel));
        $this->assertMatchesRegularExpression(
            '/<div class="modal-content\b.*data-region="carousel"/s',
            $this->read('templates/modal_notice.mustache'),
            'the carousel band has left the content box the ring is scoped to'
        );
    }

    /**
     * The JavaScript's own copies of the vocabulary agree with the persistent.
     *
     * notice_form.js cannot reach PHP, so it carries the corners, the corner layout, the banner's
     * strip positions and the insistence ceilings by hand; modal_notice.js carries the sized,
     * compact and band layouts. A value added to the persistent without these being updated would
     * be greyed or sized wrong in silence.
     */
    public function test_the_javascript_mirrors_agree_with_the_persistent(): void {
        $formjs = $this->read('amd/src/notice_form.js');
        preg_match('/var CORNERS = \[([^\]]+)\]/', $formjs, $corners);
        $this->assertNotEmpty($corners, 'notice_form.js no longer declares CORNERS.');
        preg_match_all("/'([a-z-]+)'/", $corners[1], $values);
        $this->assertEqualsCanonicalizing(awareness::POSITIONS_CORNER, $values[1]);
        $this->assertMatchesRegularExpression("/var CORNER_LAYOUT = 'card'/", $formjs);

        $modaljs = $this->read('amd/src/modal_notice.js');
        preg_match('/SIZED: \[([^\]]+)\]/', $modaljs, $sized);
        $this->assertNotEmpty($sized, 'modal_notice.js no longer declares the SIZED layouts.');
        preg_match_all("/'([a-z]+)'/", $sized[1], $values);
        foreach ($values[1] as $template) {
            $this->assertContains(
                $template,
                awareness::TEMPLATES,
                "modal_notice.js sizes a layout the persistent does not know: {$template}"
            );
        }
        $this->assertNotContains('fullscreen', $values[1], 'a fullscreen dialogue sizes itself');
        // Sized is exactly what is neither compact nor the screen itself.
        $this->assertEqualsCanonicalizing(
            array_values(array_diff(awareness::TEMPLATES, awareness::COMPACT, ['fullscreen'])),
            $values[1],
            'the SIZED list does not partition the vocabulary with COMPACT and fullscreen'
        );

        preg_match('/COMPACT: \[([^\]]+)\]/', $modaljs, $compact);
        $this->assertNotEmpty($compact, 'modal_notice.js no longer declares the COMPACT layouts.');
        preg_match_all("/'([a-z]+)'/", $compact[1], $values);
        $this->assertEqualsCanonicalizing(awareness::COMPACT, $values[1], 'the COMPACT layouts differ from awareness::COMPACT');

        preg_match('/BAND: \[([^\]]+)\]/', $modaljs, $band);
        $this->assertNotEmpty($band, 'modal_notice.js no longer declares the BAND layouts.');
        preg_match_all("/'([a-z]+)'/", $band[1], $values);
        $this->assertEqualsCanonicalizing(awareness::BAND, $values[1], 'the BAND layouts differ from awareness::BAND');

        // The strip: notice_form.js greys every position the banner cannot take.
        $this->assertMatchesRegularExpression("/var STRIP_LAYOUT = 'banner'/", $formjs);
        preg_match('/var STRIP_POSITIONS = \[([^\]]+)\]/', $formjs, $strip);
        $this->assertNotEmpty($strip, 'notice_form.js no longer declares STRIP_POSITIONS.');
        preg_match_all("/'([a-z-]+)'/", $strip[1], $values);
        $this->assertSame(awareness::positions_for('banner'), $values[1]);

        // The insistence ceilings: the highest level each layout honours, and nothing for the rest.
        preg_match('/var INSISTENCE_CEILING = \{([^}]+)\}/', $formjs, $ceilings);
        $this->assertNotEmpty($ceilings, 'notice_form.js no longer declares INSISTENCE_CEILING.');
        preg_match_all('/([a-z]+): ([0-9])/', $ceilings[1], $pairs, PREG_SET_ORDER);
        $listed = [];
        foreach ($pairs as [, $template, $ceiling]) {
            $listed[$template] = (int) $ceiling;
        }
        foreach (awareness::TEMPLATES as $template) {
            $expected = max(awareness::insistence_levels_for($template));
            if ($expected === awareness::INSISTENCE_ACKNOWLEDGE) {
                $this->assertArrayNotHasKey($template, $listed, "{$template} honours every level and must not be capped");
            } else {
                $this->assertSame($expected, $listed[$template] ?? null, "{$template}'s ceiling differs from the persistent");
            }
        }
        $this->assertSame(
            [],
            array_diff(array_keys($listed), awareness::TEMPLATES),
            'a ceiling names a layout the persistent lacks'
        );
    }

    /**
     * A layout whose header lies on the picture is given up when there is no picture to lie on.
     *
     * The hero and the image layout take the header out of the flow, over a band that is hidden when
     * nothing was uploaded: the title fell over the text and below the buttons. Which layouts do so is
     * read from the stylesheet, so one added there without the module knowing it fails here.
     */
    public function test_a_layout_drawn_on_its_picture_is_given_up_without_one(): void {
        $overlaid = [];
        $headers = 0;
        foreach ($this->rules($this->css()) as [$group, $declarations]) {
            foreach (array_map('trim', explode(',', $group)) as $selector) {
                if (preg_match('/\.local-awareness-tpl-([a-z]+)\b.*\.modal-header$/', $selector, $match)) {
                    $headers++;
                    if (preg_match('/(^|[;\s])position\s*:\s*absolute/', $declarations)) {
                        $overlaid[$match[1]] = $match[1];
                    }
                }
            }
        }
        $this->assertGreaterThan(count($overlaid), $headers, 'no layout keeps its header in the flow; the scan is blind');
        $this->assertNotEmpty($overlaid, 'no layout lays its header over the picture; the scan is blind');

        $source = $this->read('amd/src/modal_notice.js');
        $this->assertSame(1, preg_match('/PICTURED: \[([^\]]+)\]/', $source, $list), 'the module names no such layout');
        preg_match_all("/'([a-z]+)'/", $list[1], $values);
        $this->assertEqualsCanonicalizing(array_values($overlaid), $values[1], 'the module and the stylesheet disagree');
        $this->assertSame([], array_diff($values[1], awareness::BAND), 'a layout with no band cannot need its picture');

        // Both ways of having no picture: none in the payload, and one the browser cannot load.
        $start = strpos($source, 'ModalNotice.prototype.setMedia = function(notice)');
        $this->assertNotFalse($start);
        $body = substr($source, $start, strpos($source, "\n        };", $start) - $start);
        $this->assertMatchesRegularExpression(
            '/if \(APPEARANCE\.PICTURED\.indexOf\(notice\.template\) !== -1 && !notice\.bgimageurl\) \{\s*lost\(\);/',
            $body,
            'a notice with no picture keeps the layout drawn on one'
        );
        $this->assertSame(1, preg_match_all("/probe\.addEventListener\('error', lost\)/", $body), 'a failed hero goes unnoticed');
        $this->assertSame(1, preg_match_all("/band\.find\('img'\)\.on\('error', lost\)/", $body), 'a failed image goes unnoticed');

        // The dialogue is reused: a picture that fails late must not undress the notice shown after it.
        $this->assertMatchesRegularExpression('/if \(modal\.mediaturn === turn\) \{\s*modal\.losePicture\(\);/', $body);

        $this->assertMatchesRegularExpression(
            '/PICTURED:\["hero","image"\].*losePicture/s',
            $this->read('amd/build/modal_notice.min.js'),
            'amd/build/modal_notice.min.js predates its source: rebuild it'
        );
    }

    /**
     * The module knows which layout covers the screen, and only unhides the note the form wrote.
     *
     * For a fullscreen layout the position field stays on the form, covered, and the module marks
     * it so. Two things are pinned because nothing else reads them: the layout name, a hand copy of
     * a vocabulary value like the corners, and that the note's text comes from the form, since a
     * module writing user-facing prose is a string outside the language packs.
     *
     * @return void
     */
    public function test_the_module_covers_the_position_field_without_writing_its_words(): void {
        $js = $this->read('amd/src/notice_form.js');

        $this->assertMatchesRegularExpression(
            "/COVERED_LAYOUT\s*=\s*'fullscreen'/",
            $js,
            'the module no longer names the layout that covers the screen'
        );
        $this->assertStringContainsString('local-awareness-zones-covered', $js, 'the covered state is never applied');
        $this->assertStringContainsString('local-awareness-position-note', $js, 'the note is never revealed');

        /*
         * The note's words belong to the form; only its visibility is the module's business. Read
         * with comments stripped, so a comment explaining which sentence the module must not write
         * cannot fail the assertion by quoting it.
         */
        $code = preg_replace('!/\*.*?\*/!s', '', $js);
        $code = preg_replace('!^\s*//.*$!m', '', $code);
        $this->assertStringNotContainsString('has no position', $code, 'the module writes the note\'s text itself');
        $this->assertStringContainsString(
            'notice:position:covered',
            $this->read('classes/form/notice_form.php'),
            'the form no longer renders the note'
        );
    }

    /**
     * The picker's state rules read the sibling core actually renders.
     *
     * A grouped radio is <label><input> ...</label> (element-radio-inline.mustache, 4.5 and 5.2):
     * the option template is the input's next sibling and the label is its parent. So the only
     * combinator that reaches the option from the radio's state is "+ .local-awareness-layout-option", and a
     * rule written "+ label" is dead. The markup half of this contract is
     * tests/form/picker_render_test.php.
     */
    public function test_the_picker_state_rules_read_the_radios_next_sibling(): void {
        $states = [];
        foreach ($this->rules($this->css()) as [$selector]) {
            foreach (explode(',', $selector) as $part) {
                $part = trim($part);
                if (preg_match('/input\[name="(template|position)"\][^\s+~]*\s*[+~]\s*label\b/', $part)) {
                    $this->fail("{$part} reaches for a label after the radio; core puts the radio inside its label");
                }
                if (preg_match('/input\[name="template"\]:(checked|focus-visible)/', $part)) {
                    $states[] = $part;
                    $this->assertMatchesRegularExpression(
                        '/:(checked|focus-visible)\s*\+\s*\.local-awareness-layout-option/',
                        $part,
                        'a picker state rule does not read the option as the radio\'s next sibling'
                    );
                }
            }
        }

        $this->assertGreaterThanOrEqual(2, count($states), 'the picker has no state rules at all; the scan is blind');
    }

    /**
     * The header close button draws one cross whatever the theme, and the image layout's is the glyph.
     *
     * The template carries a text glyph; Boost's Bootstrap 5 paints its own cross as an image, so
     * modal_notice.js records which the theme draws as data-cross and the stylesheet hides the glyph
     * under an image. The image layout reverses that, because its hover turns the cross white on the
     * brand disc and only the glyph takes a colour. Each rule must outrank the one it overrides.
     */
    public function test_the_close_button_draws_one_cross(): void {
        $glyph = '<span aria-hidden="true" data-region="close-glyph">&times;</span>';
        $this->assertMatchesRegularExpression(
            '~<button id="awareness-closebtn"[^>]*>\s*' . preg_quote($glyph, '~') . '\s*</button>~',
            $this->read('templates/modal_notice.mustache'),
            'the header close button lost its glyph'
        );
        foreach (['amd/src/modal_notice.js', 'amd/build/modal_notice.min.js'] as $module) {
            $source = $this->read($module);
            $this->assertStringContainsString('data-cross', $source, "{$module} no longer records the cross");
            $this->assertMatchesRegularExpression(
                '/["\']image["\']\s*:\s*["\']glyph["\']/',
                $source,
                "{$module} names neither answer"
            );
        }

        $found = [];
        foreach ($this->rules($this->css()) as [$group, $declarations]) {
            foreach (array_map('trim', explode(',', $group)) as $selector) {
                $image = str_contains($selector, '.local-awareness-tpl-image');
                $marked = str_contains($selector, '[data-cross="image"]');
                $onglyph = str_ends_with($selector, '.btn-close > [data-region="close-glyph"]');
                if ($marked && $onglyph && !$image && preg_match('/display\s*:\s*none/', $declarations)) {
                    $found['hide'] = $selector;
                }
                if ($marked && $onglyph && $image && preg_match('/display\s*:\s*inline\b/', $declarations)) {
                    $found['show'] = $selector;
                }
                $button = str_ends_with($selector, '.btn-close');
                if ($marked && $image && $button && preg_match('/background-image\s*:\s*none/', $declarations)) {
                    $found['noimage'] = $selector;
                }
                if ($image && str_ends_with($selector, '.btn-close:hover') && preg_match('/(^|;)\s*color\s*:/', $declarations)) {
                    $found['hover'] = $selector;
                }
            }
        }

        foreach (['hide', 'show', 'noimage', 'hover'] as $rule) {
            $this->assertArrayHasKey($rule, $found, "the {$rule} rule of the close cross is gone");
        }
        $this->assertSame(
            1,
            $this->specificity($found['show']) <=> $this->specificity($found['hide']),
            'the image layout cannot show the glyph'
        );
        $this->assertSame(
            1,
            $this->specificity($found['noimage']) <=> $this->specificity('.btn-close'),
            'core\'s .btn-close image outranks the image layout'
        );
    }

    /**
     * No rule sets display on one of Bootstrap's display utilities.
     *
     * .d-flex is display: flex !important on both branches, and Moodle's stylelint config forbids
     * !important, so such a declaration can never win. Any layout change on such an element goes on
     * its children or on its own geometry (width, gap), never on its display.
     */
    public function test_no_rule_sets_display_on_a_bootstrap_display_utility(): void {
        $utilities = 0;
        $offenders = [];
        foreach ($this->rules($this->css()) as [$selector, $declarations]) {
            foreach (explode(',', $selector) as $part) {
                if (!preg_match('/\.d-(flex|inline-flex|block|inline-block|inline|none|grid)$/', trim($part))) {
                    continue;
                }
                $utilities++;
                if (preg_match('/(^|;)\s*display\s*:/', $declarations)) {
                    $offenders[] = trim($part);
                }
            }
        }

        $this->assertGreaterThanOrEqual(1, $utilities, 'no rule targets a display utility; the scan is blind');
        $this->assertSame([], $offenders, 'these rules set display on an element whose display core declares !important');
    }
}
