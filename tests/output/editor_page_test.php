<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_awareness\output;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * What the head of the editor says about whether anybody is being shown the notice.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\output\editor_page::class)]
#[CoversClass(\local_awareness\output\delivery_off::class)]
final class editor_page_test extends \advanced_testcase {
    /**
     * With delivery switched off for the site, a published notice is not called live, and the page says why.
     */
    public function test_the_editor_does_not_call_a_notice_shown_while_delivery_is_off(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $published = $generator->create_notice(['enabled' => 1]);
        $draft = $generator->create_notice(['enabled' => 0]);
        $live = get_string('editor:status:live', 'local_awareness');
        $blocked = get_string('editor:status:blocked', 'local_awareness');
        $message = s(get_string('manage:deliveryoff', 'local_awareness'));
        $output = $PAGE->get_renderer('core');
        $render = static fn($notice): string => $output->render_from_template(
            'local_awareness/editor/shell',
            (new editor_page($notice, ''))->export_for_template($output)
        );

        set_config('enabled', 0, 'local_awareness');
        $html = $render($published);
        $this->assertStringNotContainsString($live, $html, 'a notice nobody is shown is called live');
        $this->assertStringContainsString($blocked, $html);
        $this->assertStringNotContainsString('local-awareness-status-badge--live', $html);
        $this->assertSame(1, substr_count($html, $message), 'the page does not say why');
        $this->assertStringContainsString('section=awarenesssettings#admin-enabled', $html);

        // A draft is a draft either way, and a new notice has the same reason to be told.
        $html = $render($draft);
        $this->assertStringContainsString(get_string('editor:status:draft', 'local_awareness'), $html);
        $this->assertStringNotContainsString($blocked, $html);
        $this->assertSame(1, substr_count($render(null), $message));

        // Control: with delivery on, the same notice is live and the page says nothing more.
        set_config('enabled', 1, 'local_awareness');
        $html = $render($published);
        $this->assertStringContainsString($live, $html);
        $this->assertStringNotContainsString($message, $html);
    }
}
