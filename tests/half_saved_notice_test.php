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

namespace local_awareness;

use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/failing_database.php');

/**
 * A save that fails half way leaves no notice being shown.
 *
 * A save writes the notice, its files, its links and its slides, one after the other and outside a
 * transaction. The notice is therefore off from the first write to the last, and its text never
 * points at the author's draft files, which nobody else can open.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\helper::class)]
final class half_saved_notice_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('allow_update', 1, 'local_awareness');
        $this->setAdminUser();
    }

    #[\Override]
    protected function tearDown(): void {
        $_POST = [];
        $_REQUEST = [];
        parent::tearDown();
    }

    /**
     * What the form hands over for a carousel notice with a picture in its text.
     *
     * @param string $title The title.
     * @param string|null $fails 'slides' for a submission whose slides cannot be stored; the links fail by
     *                           {@see self::fail_half_way()}.
     * @param string $address Where the link of the text goes; one the notice has already is not stored again.
     * @return \stdClass
     */
    private function submission(string $title, ?string $fails, string $address = 'https://example.com/policy'): \stdClass {
        global $USER;

        $draftid = file_get_unused_draft_itemid();
        $context = \context_user::instance($USER->id);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'photo.png',
        ], 'not really a png');
        $_POST = ['content' => ['itemid' => $draftid], 'sesskey' => sesskey()];
        $_REQUEST = $_POST;

        $picture = \moodle_url::make_draftfile_url($draftid, '/', 'photo.png')->out(false);

        return (object) [
            'title' => $title,
            'content' => '<p><img src="' . $picture . '" alt=""><a href="' . $address . '">Policy</a></p>',
            'template' => 'carousel',
            'slide_caption' => ['First'],
            'slide_videourl' => [$fails === 'slides' ? 'https://exa mple.com/' : ''],
            'slide_id' => [0],
        ];
    }

    /**
     * The steps of a save that come after the notice's own row.
     *
     * @return array Label => [step].
     */
    public static function step_provider(): array {
        return ['the links of the text' => ['links'], 'the slides' => ['slides']];
    }

    /**
     * Run a save that must fail.
     *
     * @param string $step The step that fails.
     * @param \Closure $save The save.
     */
    private function fail_half_way(string $step, \Closure $save): void {
        if ($step === 'links') {
            $this->assertTrue(failing_database::stops('insert', 'local_awareness_hlinks', $save), 'the save stored no link');
            return;
        }
        try {
            $save();
        } catch (\moodle_exception $e) {
            return;
        }
        $this->fail('the save did not fail, so it says nothing about a half-saved notice');
    }

    /**
     * Assert that a notice is off, for the readers' list too, and that its text names no draft file.
     *
     * @param string $title The notice's title.
     */
    private function assert_off_and_readable(string $title): void {
        global $DB;

        $row = $DB->get_record('local_awareness', ['title' => $title], '*', MUST_EXIST);
        $this->assertSame('0', (string) $row->enabled, 'a half-saved notice is being shown');
        $this->assertArrayNotHasKey((int) $row->id, $this->live(), 'the readers\' list still holds it');
        $this->assertStringNotContainsString('draftfile.php', $row->content);
        $this->assertStringContainsString('@@PLUGINFILE@@/photo.png', $row->content);
    }

    /**
     * The notices the readers' cached list holds.
     *
     * @return array Notice id => title.
     */
    private function live(): array {
        $titles = [];
        foreach (awareness::get_enabled_notices() as $notice) {
            $titles[(int) $notice->get('id')] = $notice->get('title');
        }

        return $titles;
    }

    /**
     * A new notice whose save fails is kept as a draft; one whose save ends is on.
     *
     * @param string $step The step that fails.
     */
    #[DataProvider('step_provider')]
    public function test_a_new_notice_is_not_shown_until_it_is_whole(string $step): void {
        $this->fail_half_way($step, fn() => helper::create_new_notice($this->submission('Half', $step)));
        $this->assert_off_and_readable('Half');

        // Control: the same submission with nothing wrong in it is on, with its picture and its slide.
        helper::create_new_notice($this->submission('Whole', null));
        $whole = awareness::get_record(['title' => 'Whole']);
        $this->assertSame(1, (int) $whole->get('enabled'));
        $this->assertContains('Whole', $this->live());
        $this->assertStringContainsString('@@PLUGINFILE@@/photo.png', $whole->get('content'));
        $this->assertCount(1, persistent\slide::for_notice((int) $whole->get('id')));

        // And one the author asked to keep off stays off.
        $off = $this->submission('Off', null);
        $off->enabled = 0;
        helper::create_new_notice($off);
        $this->assertSame(0, (int) awareness::get_record(['title' => 'Off'])->get('enabled'));
    }

    /**
     * A live notice whose update fails is off until a save of it ends.
     *
     * @param string $step The step that fails.
     */
    #[DataProvider('step_provider')]
    public function test_an_updated_notice_is_not_shown_until_it_is_whole(string $step): void {
        helper::create_new_notice($this->submission('Before', null));
        $notice = awareness::get_record(['title' => 'Before']);
        $this->assertContains('Before', $this->live());

        $half = $this->submission('Half', $step, 'https://example.com/new');
        $this->fail_half_way($step, fn() => helper::update_notice($notice, $half));
        $this->assert_off_and_readable('Half');

        // Control: the author saves again, asking for it to be on as the form does, and it is.
        $again = $this->submission('Whole', null);
        $again->enabled = 1;
        helper::update_notice($notice, $again);
        $this->assertContains('Whole', $this->live());

        // A save that says nothing about the state keeps the stored one, on and off.
        helper::update_notice($notice, $this->submission('Still on', null));
        $this->assertContains('Still on', $this->live());
        helper::disable_notice($notice);
        helper::update_notice($notice, $this->submission('Still off', null));
        $this->assertSame(0, (int) awareness::get_record(['title' => 'Still off'])->get('enabled'));
    }
}
