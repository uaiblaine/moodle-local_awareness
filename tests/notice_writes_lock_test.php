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

/**
 * The actions of the manage list wait for a save of the same notice, and keep what it wrote.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_awareness;

use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Enable, disable, reset and delete take the lock helper::update_notice() holds, and re-read the row.
 *
 * Each of them writes the whole row, so one that wrote the copy it was handed would put back the
 * title and the audience rule a save had just changed.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\helper::class)]
final class notice_writes_lock_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('allow_delete', 1, 'local_awareness');
        $this->setAdminUser();
    }

    #[\Override]
    protected function tearDown(): void {
        $_GET = [];
        $_POST = [];
        $_REQUEST = [];
        parent::tearDown();
    }

    /**
     * Run one action of editnotice.php as a request.
     *
     * @param awareness $notice The notice acted on.
     * @param string $action The page's action.
     * @return string|null The code of the exception the page ended with; a redirect is one too.
     */
    private function act(awareness $notice, string $action): ?string {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        // The admin tree is cached for the process and says who may open the page.
        admin_get_root(true, false);

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = ['noticeid' => (int) $notice->get('id'), 'action' => $action, 'sesskey' => sesskey()];
        $_REQUEST = $_GET;

        ob_start();
        try {
            require(__DIR__ . '/fixtures/editnotice_request.php');
        } catch (\moodle_exception $e) {
            return $e->errorcode;
        } finally {
            ob_end_clean();
        }

        return null;
    }

    /**
     * The actions that write a notice's row, with the state the notice starts in.
     *
     * @return array Label => [action, enabled].
     */
    public static function action_provider(): array {
        return [
            'disable' => ['disable', 1],
            'enable' => ['enable', 0],
            'reset' => ['confirmedreset', 1],
            'delete' => ['confirmeddelete', 1],
        ];
    }

    /**
     * An action does not run while another write holds the notice, and runs once it is free.
     *
     * @param string $action The page's action.
     * @param int $enabled The notice's state before it.
     */
    #[DataProvider('action_provider')]
    public function test_an_action_waits_for_a_save_of_the_same_notice(string $action, int $enabled): void {
        global $CFG, $DB;

        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        $notice = $this->getDataGenerator()->get_plugin_generator('local_awareness')
            ->create_notice(['title' => 'Before', 'enabled' => $enabled]);
        $id = (int) $notice->get('id');
        // An old stamp, so a write in this same second shows.
        $DB->set_field('local_awareness', 'timemodified', time() - DAYSECS, ['id' => $id]);
        $row = $DB->get_record('local_awareness', ['id' => $id], '*', MUST_EXIST);

        $other = \core\lock\lock_config::get_lock_factory('local_awareness_notice')->get_lock('notice' . $id, 0);
        $this->assertNotFalse($other, 'precondition: a save holds the notice');
        $this->assertSame('locktimeout', $this->act($notice, $action));
        $this->assertEquals($row, $DB->get_record('local_awareness', ['id' => $id], '*', MUST_EXIST));
        $other->release();

        $this->assertSame('redirecterrordetected', $this->act($notice, $action), 'the control: the page ran to its redirect');
        $this->assertNotEquals($row, $DB->get_record('local_awareness', ['id' => $id]), 'and the notice changed');

        $again = \core\lock\lock_config::get_lock_factory('local_awareness_notice')->get_lock('notice' . $id, 0);
        $this->assertNotFalse($again, 'the action left the lock free');
        $again->release();
    }

    /**
     * An action on a copy loaded before a save keeps what the save wrote.
     *
     * The page loads the notice before it can hold the lock, so this is the row it carries when a
     * save ends in between.
     */
    public function test_an_action_keeps_what_a_save_wrote_since_the_notice_was_loaded(): void {
        global $DB;

        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $actions = [
            'enable_notice' => [0, 1],
            'disable_notice' => [1, 0],
            'reset_notice' => [1, 1],
        ];
        foreach ($actions as $method => [$before, $after]) {
            $id = (int) $generator->create_notice(['title' => 'Before', 'enabled' => $before])->get('id');
            $loaded = new awareness($id);
            $DB->update_record('local_awareness', (object) [
                'id' => $id,
                'title' => 'After',
                'filtervalues' => json_encode(['filter_theme' => ['boost']]),
                'timemodified' => time() - DAYSECS,
            ]);

            helper::$method($loaded);

            $row = $DB->get_record('local_awareness', ['id' => $id], '*', MUST_EXIST);
            $this->assertSame('After', $row->title, "{$method} put the old title back");
            $this->assertSame('{"filter_theme":["boost"]}', $row->filtervalues, "{$method} put the old audience back");
            $this->assertSame($after, (int) $row->enabled, $method);
            $this->assertGreaterThan(time() - HOURSECS, (int) $row->timemodified, "the control: {$method} did write");
            $this->assertSame('After', $loaded->get('title'), 'the caller holds the row as it is now');
        }
    }

    /**
     * The group reach is judged on the row as it is now.
     *
     * A confined teacher holds a notice for their own group while a save turns it to another one.
     */
    public function test_an_action_judges_the_group_reach_on_the_stored_row(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $own = $generator->create_group(['courseid' => $course->id]);
        $foreign = $generator->create_group(['courseid' => $course->id]);
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $generator->create_group_member(['groupid' => $own->id, 'userid' => $teacher->id]);
        $context = \context_course::instance($course->id);
        $roleid = $generator->create_role();
        assign_capability('local/awareness:managecourse', CAP_ALLOW, $roleid, $context->id, true);
        role_assign($roleid, $teacher->id, $context->id);

        $aimedat = static fn(\stdClass $group): string => json_encode(['filter_groups' => [(int) $group->id]]);
        $notice = $generator->get_plugin_generator('local_awareness')->create_notice([
            'title' => 'Before',
            'enabled' => 1,
            'courseid' => (int) $course->id,
            'filtervalues' => $aimedat($own),
        ]);
        $id = (int) $notice->get('id');
        $this->setUser($teacher);

        foreach (['disable_notice', 'reset_notice', 'enable_notice', 'delete_notice'] as $method) {
            $DB->set_field('local_awareness', 'filtervalues', $aimedat($own), ['id' => $id]);
            $loaded = new awareness($id);
            $DB->set_field('local_awareness', 'filtervalues', $aimedat($foreign), ['id' => $id]);
            $row = $DB->get_record('local_awareness', ['id' => $id], '*', MUST_EXIST);

            try {
                helper::$method($loaded);
                $this->fail("{$method} acted on a notice for a group the teacher may not reach");
            } catch (\required_capability_exception $e) {
                $this->assertStringContainsString('nopermissions', $e->errorcode);
            }
            $this->assertEquals($row, $DB->get_record('local_awareness', ['id' => $id], '*', MUST_EXIST));
        }

        // The control: the same teacher, the same notice, once it is for their group again.
        $DB->set_field('local_awareness', 'filtervalues', $aimedat($own), ['id' => $id]);
        helper::disable_notice(new awareness($id));
        $this->assertSame(0, (int) $DB->get_field('local_awareness', 'enabled', ['id' => $id], MUST_EXIST));
    }

    /**
     * A notice deleted after the page looked it up is answered as one that does not exist.
     *
     * Every write answers so, and the page returns to its list as it does for any id that names
     * nothing. With the ordinary lock the same actions run, which is the control.
     */
    public function test_a_notice_deleted_before_the_lock_does_not_exist(): void {
        global $CFG, $DB;
        require_once(__DIR__ . '/fixtures/deleting_lock_factory.php');

        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $save = static fn(awareness $notice) => helper::update_notice($notice, (object) [
            'title' => 'After',
            'content' => '<p>After</p>',
            'contentformat' => FORMAT_HTML,
            'perpetual' => 1,
        ]);
        $writes = [
            'update_notice' => $save,
            'enable_notice' => helper::enable_notice(...),
            'disable_notice' => helper::disable_notice(...),
            'reset_notice' => helper::reset_notice(...),
            'delete_notice' => helper::delete_notice(...),
        ];
        set_config('allow_update', 1, 'local_awareness');

        foreach ($writes as $name => $write) {
            $write($generator->create_notice(['title' => 'Before']));

            $gone = $generator->create_notice(['title' => 'Before']);
            $CFG->lock_factory = '\\local_awareness\\deleting_lock_factory';
            try {
                $write($gone);
                $this->fail("{$name} wrote a notice that is gone");
            } catch (\moodle_exception $e) {
                $this->assertSame('notification:noticedoesnotexist', $e->errorcode, $name);
            }
            unset($CFG->lock_factory);
            $this->assertFalse($DB->record_exists('local_awareness', ['id' => $gone->get('id')]), "{$name} brought it back");
        }

        $CFG->lock_factory = '\\local_awareness\\deleting_lock_factory';
        foreach (array_keys(self::action_provider()) as $label) {
            $action = self::action_provider()[$label][0];
            $gone = $generator->create_notice(['title' => 'Before']);
            $this->assertSame('redirecterrordetected', $this->act($gone, $action), "{$action} did not return to the list");
        }
    }
}
