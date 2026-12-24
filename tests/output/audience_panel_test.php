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

namespace local_awareness\output;

use local_awareness\audience\estimator;
use local_awareness\local\author_scope;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The audience panel template documents, and renders, the context the panel exports.
 *
 * The template's example context is what the Mustache lint renders and what a developer copies, so
 * a key the producer renamed long ago leaves the lint rendering a panel with an empty state line,
 * and nothing in the pipeline says so.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\output\audience_panel::class)]
final class audience_panel_test extends \advanced_testcase {
    /**
     * The template's example context, decoded.
     *
     * @return array The example, under its 'audience' key.
     */
    private function example(): array {
        $template = (string) file_get_contents(dirname(__DIR__, 2) . '/templates/editor/audience_panel.mustache');

        $start = strpos($template, 'Example context (json):');
        $this->assertNotFalse($start, 'the template has no example context');
        $end = strpos($template, "\n}}", $start);
        $this->assertNotFalse($end, 'the example context has no end');

        $json = substr($template, $start + strlen('Example context (json):'), $end - $start - strlen('Example context (json):'));
        $example = json_decode(trim($json), true);
        $this->assertIsArray($example, 'the example context is not valid JSON');
        $this->assertArrayHasKey('audience', $example);

        return $example;
    }

    /**
     * The example carries exactly the keys the panel exports.
     */
    public function test_the_example_context_matches_what_the_panel_exports(): void {
        global $PAGE;

        $this->resetAfterTest();

        $exported = array_keys((new audience_panel(null))->export_for_template($PAGE->get_renderer('core'))['audience']);
        $documented = array_keys($this->example()['audience']);
        sort($exported);
        sort($documented);

        // Control: the export is not empty, so equality below cannot hold over two empty lists.
        $this->assertContains('initialstate_idle', $exported);
        $this->assertSame($exported, $documented);
    }

    /**
     * Rendering the example gives the state line its text.
     */
    public function test_the_example_context_renders_the_state_line(): void {
        global $OUTPUT;

        $this->resetAfterTest();

        $html = $OUTPUT->render_from_template('local_awareness/editor/audience_panel', $this->example());

        $this->assertSame(1, preg_match('/<span[^>]*data-slot="state"[^>]*>(.*?)<\/span>/s', $html, $state));
        $this->assertStringContainsString(get_string('audience:state:idle', 'local_awareness'), $state[1]);
    }

    /**
     * Every rule the estimate counts and the author can set has a row in the summary, in both editors.
     *
     * A rule without one narrows the number under a summary that says no rule is set. The rules the
     * scope decides by itself have none: there is nothing of the author's to count.
     */
    public function test_the_summary_has_a_row_for_every_rule_the_editor_offers(): void {
        global $PAGE;

        $this->resetAfterTest();

        $rows = [
            'cohorts' => 'cohorts',
            'filter_role' => 'role',
            'reqcourse' => 'reqcourse',
            'filter_category' => 'categories',
            'filter_course' => 'courses',
            'filter_groups' => 'groups',
            'filter_format' => 'formats',
            'filter_competency_rules' => 'competencies',
        ];
        $this->assertEqualsCanonicalizing(estimator::AUDIENCE_FIELDS, array_keys($rows), 'a counted rule this test does not name');

        $course = $this->getDataGenerator()->create_course();
        $hidden = [
            'site' => ['groups'],
            'course' => ['courses', 'categories', 'formats'],
        ];
        foreach (['site' => author_scope::site(), 'course' => author_scope::course((int) $course->id)] as $name => $scope) {
            $export = (new audience_panel(null, $scope))->export_for_template($PAGE->get_renderer('core'));
            $keys = array_column($export['audience']['summary'], 'key');
            $this->assertEqualsCanonicalizing(array_diff($rows, $hidden[$name]), $keys, "the {$name} editor");
            foreach ($export['audience']['summary'] as $row) {
                $this->assertStringNotContainsString('[[', $row['label']);
            }
        }

        // The numbers are the module's: each row is counted from its own rule, in the source and in what Moodle serves.
        $root = dirname(__DIR__, 2);
        $source = (string) file_get_contents($root . '/amd/src/audience_estimator.js');
        $built = (string) file_get_contents($root . '/amd/build/audience_estimator.min.js');
        foreach ($rows as $field => $key) {
            $this->assertMatchesRegularExpression("/\b{$key}: criteria\.{$field} \?/", $source);
            $this->assertMatchesRegularExpression("/\b{$key}:criteria\.{$field}\?/", $built);
        }
    }
}
