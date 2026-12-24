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

namespace local_awareness;

use local_awareness\persistent\awareness;
use local_awareness\persistent\slide;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/failing_database.php');

/**
 * A deletion that stops half way can be asked for again.
 *
 * The notice's row goes last: while it is there its author still has something to delete, and what is
 * left of its history, its slides and its files goes with it. Without it nothing in the plugin names
 * those rows any more.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\helper::class)]
final class interrupted_deletion_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('allow_delete', 1, 'local_awareness');
        set_config('cleanup_deleted_notice', 1, 'local_awareness');
    }

    /**
     * The tables a deletion empties of a notice, the notice's own last.
     *
     * @return array Table => [table].
     */
    public static function table_provider(): array {
        return [
            'acknowledgements' => ['local_awareness_ack'],
            'views' => ['local_awareness_lastview'],
            'clicks' => ['local_awareness_hlinks_his'],
            'links' => ['local_awareness_hlinks'],
            'slides' => ['local_awareness_slides'],
            'the notice' => ['local_awareness'],
        ];
    }

    /**
     * A notice with a row in every table and a picture in every area.
     *
     * @param string $title The title.
     * @param int $userid The reader its rows are about.
     * @return awareness
     */
    private function seed(string $title, int $userid): awareness {
        global $DB;

        helper::create_new_notice((object) [
            'title' => $title,
            'content' => '<p><a href="https://example.com/policy">Policy</a></p>',
            'template' => 'carousel',
            'slide_caption' => ['First'],
            'slide_id' => [0],
        ]);
        $notice = awareness::get_record(['title' => $title]);
        $id = (int) $notice->get('id');
        $row = ['noticeid' => $id, 'userid' => $userid, 'action' => 1, 'timecreated' => time(), 'timemodified' => time()];
        $DB->insert_record('local_awareness_ack', (object) ($row + ['username' => 'reader', 'noticetitle' => $title]));
        $DB->insert_record('local_awareness_lastview', (object) $row);
        $linkid = (int) $DB->get_field('local_awareness_hlinks', 'id', ['noticeid' => $id], MUST_EXIST);
        $DB->insert_record('local_awareness_hlinks_his', (object) ($row + ['hlinkid' => $linkid]));
        $slides = slide::for_notice($id);
        foreach (['content' => $id, 'bgimage' => $id, slide::FILEAREA => (int) $slides[0]->get('id')] as $area => $itemid) {
            get_file_storage()->create_file_from_string([
                'contextid' => \context_system::instance()->id,
                'component' => 'local_awareness',
                'filearea' => $area,
                'itemid' => $itemid,
                'filepath' => '/',
                'filename' => 'picture.png',
            ], $title . $area);
        }

        return $notice;
    }

    /**
     * How much the site keeps of all notices, by table, and how many of their files.
     *
     * @return array Table => count.
     */
    private function kept(): array {
        global $DB;

        $kept = [];
        foreach (self::table_provider() as [$table]) {
            $kept[$table] = $DB->count_records($table);
        }
        $kept['files'] = $DB->count_records_select('files', "component = 'local_awareness' AND filename <> '.'");

        return $kept;
    }

    /**
     * Whatever write a deletion stops at, the notice is off, still there, and deleting it again leaves nothing of it.
     *
     * @param string $table The table whose deletion does not happen.
     */
    #[DataProvider('table_provider')]
    public function test_a_deletion_that_stopped_can_be_finished(string $table): void {
        global $DB;

        $reader = $this->getDataGenerator()->create_user();
        $kept = $this->seed('Kept', (int) $reader->id);
        $onlykept = $this->kept();
        // Control: the fixture has something in every place a deletion empties.
        $this->assertNotContains(0, $onlykept);
        $author = $this->getDataGenerator()->create_user();
        $doomed = $this->seed('Doomed', (int) $reader->id);
        $id = (int) $doomed->get('id');
        $DB->set_field('local_awareness', 'usermodified', $author->id, ['id' => $id]);
        $doomed->read();
        $live = static fn(): array => array_values(array_map(
            static fn(awareness $notice): string => $notice->get('title'),
            awareness::get_enabled_notices()
        ));
        // Control, and what readers are shown is cached from here on.
        $this->assertSame(['Kept', 'Doomed'], $live());

        $sink = $this->redirectEvents();
        $stopped = failing_database::stops('delete', $table, fn() => helper::delete_notice($doomed));
        $this->assertTrue($stopped, 'nothing stopped it');

        $row = $DB->get_record('local_awareness', ['id' => $id]);
        $this->assertNotFalse($row, 'the notice is gone and what hangs off it is not');
        $this->assertSame('0', (string) $row->enabled, 'readers are shown a notice that is half deleted');
        $this->assertSame(['Kept'], $live(), 'readers are still shown the notice from the cache');

        // What is left of the reader's rows is still theirs to ask for.
        if ($table === 'local_awareness_ack') {
            $contexts = privacy\provider::get_contexts_for_userid((int) $reader->id);
            $this->assertContains((int) \context_user::instance($reader->id)->id, array_map('intval', $contexts->get_contextids()));
        }

        helper::delete_notice(new awareness($id));
        $this->assertSame($onlykept, $this->kept(), 'the second deletion left something behind, or took from another notice');
        $this->assertTrue($DB->record_exists('local_awareness', ['id' => $kept->get('id')]));

        // One deletion and, from the first attempt, one switching off, both by whoever deleted it and not by its last author.
        $actor = "The user with id '" . get_admin()->id . "' ";
        foreach ([event\awareness_disabled::class => 'disabled', event\awareness_deleted::class => 'deleted'] as $class => $did) {
            $logged = array_values(array_filter(
                $sink->get_events(),
                static fn(\core\event\base $event): bool => $event instanceof $class
            ));
            $this->assertCount(1, $logged, $class);
            $this->assertSame($id, (int) $logged[0]->objectid);
            $this->assertStringStartsWith($actor . $did, $logged[0]->get_description());
            $this->assertNull($logged[0]->relateduserid, 'the last author is named in a deletion they had no part in');
        }
    }

    /**
     * A slide an interrupted save had parked goes with its notice.
     */
    public function test_a_parked_slide_goes_with_its_notice(): void {
        global $DB;

        $doomed = $this->seed('Doomed', (int) $this->getDataGenerator()->create_user()->id);
        (new slide(0, (object) ['noticeid' => -(int) $doomed->get('id'), 'caption' => 'Parked']))->create();
        $this->assertCount(1, slide::for_notice((int) $doomed->get('id')), 'Control: a parked slide is not one of the notice\'s');

        helper::delete_notice($doomed);
        $this->assertSame(0, $DB->count_records('local_awareness_slides'));
    }

    /**
     * With the history kept, the files and slides still go before the notice, and the rows of readers stay.
     */
    public function test_a_kept_history_does_not_keep_the_files(): void {
        global $DB;

        set_config('cleanup_deleted_notice', 0, 'local_awareness');
        $reader = $this->getDataGenerator()->create_user();
        $doomed = $this->seed('Doomed', (int) $reader->id);
        $id = (int) $doomed->get('id');

        $delete = fn() => helper::delete_notice($doomed);
        $this->assertTrue(failing_database::stops('delete', 'local_awareness_slides', $delete));
        $this->assertTrue($DB->record_exists('local_awareness', ['id' => $id]), 'the slides cannot be reached any more');

        helper::delete_notice(new awareness($id));
        $kept = $this->kept();
        $this->assertSame([0, 0, 0], [$kept['local_awareness'], $kept['local_awareness_slides'], $kept['files']]);
        $this->assertSame([1, 1, 1], [
            $kept['local_awareness_ack'], $kept['local_awareness_lastview'], $kept['local_awareness_hlinks_his'],
        ]);
    }
}
