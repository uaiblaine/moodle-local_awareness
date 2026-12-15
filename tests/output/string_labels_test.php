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

use local_awareness\table\all_notices;
use local_awareness\table\all_notices_filterset;
use core_table\local\filter\filter;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Sink tests for the labels the templates print with a double stash instead of a string helper.
 *
 * The carousel labels are built by modal_notice.js with getString() from the slide number and the
 * slide count; that test renders the template with the context the module builds, each label as
 * get_string() makes it. carousel.js builds the status line from the same key and the same two
 * numbers. The result count line is built by the notice table.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class string_labels_test extends \advanced_testcase {
    /**
     * The carousel prints the slide, dot and status labels the module builds, escaped once.
     *
     * @return void
     */
    public function test_the_carousel_prints_the_labels_the_module_builds(): void {
        global $PAGE;
        $this->resetAfterTest();
        $slideof = fn(int $index): string => get_string(
            'carousel:slideof',
            'local_awareness',
            ['index' => $index, 'total' => 2]
        );
        $goto = fn(int $number): string => get_string('carousel:goto', 'local_awareness', $number);
        $html = $PAGE->get_renderer('core')->render_from_template('local_awareness/notice/carousel', [
            'total' => 2,
            'statuslabel' => $slideof(1),
            'slides' => [
                ['type' => 'text', 'html' => '', 'caption' => 'One', 'index' => 0, 'number' => 1, 'first' => true,
                    'gotolabel' => $goto(1), 'slideoflabel' => $slideof(1)],
                ['type' => 'text', 'html' => '', 'caption' => 'Two', 'index' => 1, 'number' => 2, 'first' => false,
                    'gotolabel' => $goto(2), 'slideoflabel' => $slideof(2)],
            ],
        ]);

        foreach ([1, 2] as $number) {
            $pattern = '~aria-roledescription="[^"]*" aria-label="' . preg_quote(s($slideof($number)), '~') . '"~';
            $this->assertSame(1, preg_match_all($pattern, $html));
        }
        $this->assertStringContainsString('data-index="0" aria-label="' . s($goto(1)) . '"', $html);
        $this->assertStringContainsString('data-index="1" aria-label="' . s($goto(2)) . '"', $html);
        $this->assertStringContainsString('data-region="carousel-status">' . s($slideof(1)) . '</p>', $html);
    }

    /**
     * The notice list prints its result line built from the formatted total.
     *
     * @return void
     */
    public function test_the_result_count_is_printed_as_the_table_builds_it(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('local_awareness')->create_notice(['title' => 'Counted']);
        $table = new all_notices('count', new \moodle_url('/local/awareness/managenotice.php'));
        $filterset = new all_notices_filterset();
        $filterset->set_join_type(filter::JOINTYPE_ALL);
        $table->set_filterset($filterset);
        $table->query_db(all_notices::PER_PAGE, false);

        ob_start();
        $table->wrap_html_start();
        $html = ob_get_clean();

        $label = get_string('manage:resultcount', 'local_awareness', number_format($table->get_total_rows()));
        $this->assertGreaterThan(0, $table->get_total_rows());
        $pattern = '~<p class="local-awareness-resultcount"[^>]*>\s*' . preg_quote(s($label), '~') . '\s*</p>~';
        $this->assertMatchesRegularExpression($pattern, $html);
    }
}
