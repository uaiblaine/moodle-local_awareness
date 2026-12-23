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

use local_awareness\form\notice_form;
use local_awareness\local\author_scope;
use local_awareness\persistent\acknowledgement;
use local_awareness\persistent\awareness;
use local_awareness\persistent\noticelink;
use local_awareness\persistent\slide;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/failing_database.php');

/**
 * A notice is whole at every moment of its save: the old one until the rows change, the new one after.
 *
 * Both halves of that are tested at each write of a save: what is stored when the save ends there, and
 * what another request is told when it comes in there.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\local\notice_save::class)]
#[CoversClass(\local_awareness\helper::class)]
final class notice_save_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        $this->resetAfterTest();
        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        set_config('enabled', 1, 'local_awareness');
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
     * A draft area of the current user.
     *
     * @param array $files File name => content.
     * @return int The draft item id.
     */
    private function draft(array $files): int {
        global $USER;

        $draftid = file_get_unused_draft_itemid();
        foreach ($files as $name => $content) {
            get_file_storage()->create_file_from_string([
                'contextid' => \context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => '/',
                'filename' => $name,
            ], $content);
        }

        return $draftid;
    }

    /**
     * What the form hands over for a carousel notice, with its files posted.
     *
     * @param string $name The title; the link, the caption and every new file carry it too.
     * @param array $files File name => content, of the pictures in the text.
     * @param array $slides The ids of the slides the rows are about, the first with a new picture each time.
     * @return \stdClass
     */
    private function submission(string $name, array $files, array $slides = [0, 0]): \stdClass {
        $draftid = $this->draft($files);
        $_POST = [
            'content' => ['itemid' => $draftid],
            'bgimage' => $this->draft(["{$name}-cover.png" => "{$name} cover"]),
            'sesskey' => sesskey(),
        ];
        $_REQUEST = $_POST;
        $pictures = '';
        foreach (array_keys($files) as $file) {
            $pictures .= '<img src="' . \moodle_url::make_draftfile_url($draftid, '/', $file)->out(false) . '" alt="">';
        }

        return (object) [
            'title' => $name,
            'content' => "<p>{$pictures}<a href=\"https://example.com/{$name}\">Policy</a></p>",
            'template' => 'carousel',
            'enabled' => 1,
            'insistence' => awareness::INSISTENCE_ACKNOWLEDGE,
            'slide_caption' => ["{$name} one", "{$name} two"],
            'slide_videourl' => ['', ''],
            'slide_image' => [$this->draft(['slide.png' => "{$name} slide"]), 0],
            'slide_id' => $slides,
        ];
    }

    /**
     * A live notice, saved once.
     *
     * @return awareness
     */
    private function stored(): awareness {
        helper::create_new_notice($this->submission('Old', ['same.png' => 'Old same', 'old.png' => 'Old only']));

        return awareness::get_record(['title' => 'Old']);
    }

    /**
     * The submission of the next save: one picture replaced under its name, one gone, one new.
     *
     * @param awareness $notice The notice.
     * @return \stdClass
     */
    private function next(awareness $notice): \stdClass {
        $ids = array_map(static fn(slide $slide): int => (int) $slide->get('id'), slide::for_notice((int) $notice->get('id')));

        return $this->submission('New', ['same.png' => 'New same', 'new.png' => 'New only'], $ids);
    }

    /**
     * Everything a reader is served of the notice, from the readers' list down to the bytes of its files.
     *
     * @param int $id The notice.
     * @return array
     */
    private function served(int $id): array {
        $contextid = \context_system::instance()->id;
        $fs = get_file_storage();
        $live = [];
        foreach (awareness::get_enabled_notices() as $notice) {
            $live[(int) $notice->get('id')] = $notice;
        }
        if (!isset($live[$id])) {
            return ['live' => false];
        }
        $content = $live[$id]->get('content');
        preg_match_all('~@@PLUGINFILE@@/([^"]+)~', $content, $names);
        $pictures = [];
        foreach ($names[1] as $name) {
            $file = $fs->get_file($contextid, 'local_awareness', 'content', $id, '/', $name);
            $pictures[$name] = $file ? $file->get_content() : null;
        }
        preg_match_all('~data-linkid="(\d+)"~', $content, $links);
        $cover = basename(helper::get_bgimage_url($id));
        $coverfile = $fs->get_file($contextid, 'local_awareness', 'bgimage', $id, '/', $cover);

        return [
            'live' => true,
            'title' => $live[$id]->get('title'),
            'drafts' => substr_count($content, 'draftfile.php'),
            'pictures' => $pictures,
            'links' => array_map(static fn($link): string => noticelink::get_record(['id' => $link])->get('link'), $links[1]),
            'cover' => (int) $live[$id]->get('bgimage') === 1 && $coverfile ? $coverfile->get_content() : null,
            'slides' => array_map(
                static fn(slide $slide): array => [$slide->get('caption'), $slide->get_image()?->get_content()],
                slide::for_notice($id)
            ),
        ];
    }

    /**
     * What readers are served of a whole notice.
     *
     * @param string $name 'Old' or 'New'.
     * @param string|null $kept 'Old' while the files whose path stays still hold the old content.
     * @return array
     */
    private static function whole(string $name, ?string $kept = null): array {
        return [
            'live' => true,
            'title' => $name,
            'drafts' => 0,
            'pictures' => ['same.png' => ($kept ?? $name) . ' same', strtolower($name) . '.png' => "{$name} only"],
            'links' => ["https://example.com/{$name}"],
            'cover' => ($kept ?? $name) . ' cover',
            'slides' => [["{$name} one", "{$name} slide"], ["{$name} two", null]],
        ];
    }

    /**
     * How much is stored about notices, whoever it is shown to.
     *
     * @return array Table => rows, and the files' names.
     */
    private function stored_rows(): array {
        global $DB;

        $rows = [];
        foreach (['local_awareness', 'local_awareness_slides', 'local_awareness_hlinks'] as $table) {
            $rows[$table] = $DB->count_records($table);
        }
        $files = $DB->get_fieldset_select('files', 'filename', "component = 'local_awareness' AND filename <> '.'");
        sort($files);

        return $rows + ['files' => $files];
    }

    /**
     * The writes of an update that come before its rows are committed.
     *
     * @return array Label => [verb, table].
     */
    public static function before_the_rows_provider(): array {
        return [
            'a file' => ['insert', 'files'],
            'a new slide' => ['insert', 'local_awareness_slides'],
            'a link' => ['insert', 'local_awareness_hlinks'],
            'the slides' => ['update', 'local_awareness_slides'],
            'the notice' => ['update', 'local_awareness'],
        ];
    }

    /**
     * An update that stops before its rows leaves the notice of yesterday, live, whole and alone.
     *
     * @param string $verb The write it stops at.
     * @param string $table And its table.
     */
    #[DataProvider('before_the_rows_provider')]
    public function test_an_update_that_stops_early_leaves_the_old_notice_live(string $verb, string $table): void {
        // A save rolls its own transaction back, which the one PHPUnit resets with cannot hold.
        $this->preventResetByRollback();
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $this->assertEquals(self::whole('Old'), $this->served($id), 'precondition: the notice is live and whole');
        $rows = $this->stored_rows();
        $next = $this->next($notice);

        $sink = $this->redirectEvents();
        $stopped = failing_database::stops($verb, $table, fn() => helper::update_notice($notice, $next));
        $this->assertTrue($stopped, 'nothing stopped it');
        $this->assertEquals(self::whole('Old'), $this->served($id));
        $this->assertSame($rows, $this->stored_rows(), 'the save left something behind');
        $logged = array_filter($sink->get_events(), static fn($event): bool => $event->component === 'local_awareness');
        $this->assertSame([], $logged, 'a save that changed nothing is logged');

        // Control: the same author saves again, and it is the new notice that is live and whole.
        helper::update_notice(new awareness($id), $this->next($notice));
        $this->assertEquals(self::whole('New'), $this->served($id));
        $this->assertSame(['New-cover.png', 'new.png', 'same.png', 'slide.png'], $this->stored_rows()['files']);
        $this->assertSame(1, $this->stored_rows()['local_awareness_hlinks']);
    }

    /**
     * The writes of an update that come after its rows.
     *
     * @return array Label => [verb, table].
     */
    public static function after_the_rows_provider(): array {
        return [
            'the old files' => ['delete', 'files'],
            'the history of the old links' => ['delete', 'local_awareness_hlinks_his'],
            'the old links' => ['delete', 'local_awareness_hlinks'],
            'the old slides' => ['delete', 'local_awareness_slides'],
        ];
    }

    /**
     * An update that stops after its rows leaves the new notice live, and nothing old in it but a picture of the same name.
     *
     * @param string $verb The write it stops at.
     * @param string $table And its table.
     */
    #[DataProvider('after_the_rows_provider')]
    public function test_an_update_that_stops_late_leaves_the_new_notice_live(string $verb, string $table): void {
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $next = $this->next($notice);

        $sink = $this->redirectEvents();
        $stopped = failing_database::stops($verb, $table, fn() => helper::update_notice($notice, $next));
        $this->assertTrue($stopped, 'nothing stopped it');
        $served = $this->served($id);
        $this->assertContainsEquals($served['cover'], ['Old cover', 'New cover']);
        $this->assertContains($served['pictures']['same.png'], ['Old same', 'New same']);
        $served['cover'] = 'New cover';
        $served['pictures']['same.png'] = 'New same';
        $this->assertEquals(self::whole('New'), $served);
        $logged = array_filter($sink->get_events(), static fn($event): bool => $event instanceof event\awareness_updated);
        $this->assertCount(1, $logged, 'the notice changed and nothing says so');

        // The next save finds what this one left: no slide of a dead save stays, seen or unseen.
        helper::update_notice(new awareness($id), $this->next($notice));
        $this->assertEquals(self::whole('New'), $this->served($id));
        $this->assertSame(2, $this->stored_rows()['local_awareness_slides']);
    }

    /**
     * A picture uploaded again under its name is replaced in its place, so there is no moment without one.
     */
    public function test_a_picture_uploaded_again_is_replaced_in_place(): void {
        $notice = $this->stored();
        $file = static fn(string $name): \stored_file => get_file_storage()->get_file(
            \context_system::instance()->id,
            'local_awareness',
            'content',
            (int) $notice->get('id'),
            '/',
            $name
        );
        $before = (int) $file('same.png')->get_id();

        helper::update_notice($notice, $this->next($notice));
        $this->assertSame('New same', $file('same.png')->get_content());
        $this->assertSame($before, (int) $file('same.png')->get_id(), 'the picture was removed and added again');
    }

    /**
     * The moments of a save at which another request can come in, by the write that follows.
     *
     * The rows change in one transaction, which another connection sees none or all of.
     *
     * @return array Label => [verb, table, the notice served then].
     */
    public static function moment_provider(): array {
        return [
            'before a file is added' => ['insert', 'files', 'Old'],
            'before a slide is added' => ['insert', 'local_awareness_slides', 'Old'],
            'before the rows change' => ['start_delegated_transaction', '', 'Old'],
            'before the old links go' => ['delete', 'local_awareness_hlinks', 'New'],
        ];
    }

    /**
     * At every moment of a save a reader is served a whole notice, and their answer to it is recorded.
     *
     * @param string $verb The write the reader comes in before.
     * @param string $table And its table.
     * @param string $name The notice they are served.
     */
    #[DataProvider('moment_provider')]
    public function test_a_reader_during_a_save_is_served_and_heard(string $verb, string $table, string $name): void {
        global $DB, $USER;

        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $reader = $this->getDataGenerator()->create_user();
        $next = $this->next($notice);
        $author = $USER;
        $served = null;
        $answer = null;
        $met = failing_database::meets($verb, $table, function () use ($id, $reader, $author, &$served, &$answer): void {
            $served = $this->served($id);
            $this->setUser($reader);
            external\get_notices::execute('/my/');
            $answer = external\acknowledge_notice::execute($id);
            $this->setUser($author);
            // Another session here, and so another key; the author's own request never changes session.
            $_POST['sesskey'] = $_REQUEST['sesskey'] = sesskey();
        }, fn() => helper::update_notice($notice, $next));

        $this->assertTrue($met, 'no reader came in');
        $this->assertEquals(self::whole($name), $served);
        $this->assertNotEmpty($answer['status'], 'the reader accepted a live notice and was told it was not recorded');
        $this->assertTrue($DB->record_exists('local_awareness_ack', [
            'noticeid' => $id, 'userid' => $reader->id, 'action' => acknowledgement::ACTION_ACKNOWLEDGED,
        ]));
        // Control: the save went on to its end.
        $this->assertEquals(self::whole('New'), $this->served($id));
    }

    /**
     * An editor opened while another author saves says the notice is on, and saving it later leaves it on.
     *
     * @param string $verb The write the editor is opened before.
     * @param string $table And its table.
     * @param string $name The notice it shows.
     */
    #[DataProvider('moment_provider')]
    public function test_an_editor_opened_during_a_save_does_not_switch_the_notice_off(
        string $verb,
        string $table,
        string $name
    ): void {
        global $PAGE;

        $PAGE->set_url('/local/awareness/editnotice.php');
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $next = $this->next($notice);
        $shown = null;
        $met = failing_database::meets($verb, $table, function () use ($id, &$shown): void {
            $posted = [$_POST, $_REQUEST];
            [$_POST, $_REQUEST] = [[], []];
            $form = new notice_form(null, ['persistent' => new awareness($id), 'id' => $id]);
            $mform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
            $shown = [(string) $mform->getElement('title')->getValue(), (int) $mform->getElement('enabled')->getValue()[0]];
            [$_POST, $_REQUEST] = $posted;
        }, fn() => helper::update_notice($notice, $next));

        $this->assertTrue($met, 'nobody opened the editor');
        $this->assertSame([$name, 1], $shown, 'the editor says the notice is off');
        $later = $this->next($notice);
        $later->enabled = $shown[1];
        helper::update_notice(new awareness($id), $later);
        $this->assertTrue($this->served($id)['live'], 'a notice nobody switched off is off');
    }

    /**
     * A course deleted while one of its notices is saved: the deletion waits, and then nothing of the notice stays.
     */
    public function test_a_course_deletion_waits_for_a_save_of_its_notice(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $scope = author_scope::course((int) $course->id);
        helper::create_new_notice($this->submission('Old', ['same.png' => 'Old same', 'old.png' => 'Old only']), $scope);
        helper::create_new_notice((object) ['title' => 'Beside', 'content' => '<p>Read it.</p>'], $scope);
        $notice = awareness::get_record(['title' => 'Old']);
        $next = $this->next($notice);
        $refused = null;
        $met = failing_database::meets('insert', 'files', function () use ($course, &$refused): void {
            try {
                helper::purge_course_notices((int) $course->id);
            } catch (\moodle_exception $e) {
                $refused = $e->errorcode;
            }
        }, fn() => helper::update_notice($notice, $next));

        $this->assertTrue($met, 'the course was not deleted meanwhile');
        $this->assertSame('locktimeout', $refused, 'the notice was deleted under the save');
        $this->assertFalse($DB->record_exists('local_awareness', ['title' => 'Beside']), 'a busy notice kept the others');
        $this->assertSame('New', awareness::get_record(['id' => $notice->get('id')])->get('title'));

        // With the save over, the deletion that waited takes the notice and all of it.
        $this->assertSame(1, helper::purge_course_notices((int) $course->id));
        $this->assertSame(
            ['local_awareness' => 0, 'local_awareness_slides' => 0, 'local_awareness_hlinks' => 1, 'files' => []],
            $this->stored_rows(),
            'the link stays with its history, which this site keeps'
        );
    }

    /**
     * What another author may try on a notice from the list while it is being created.
     *
     * @return array Label => [the helper's verb].
     */
    public static function verb_provider(): array {
        return ['enable' => ['enable_notice'], 'delete' => ['delete_notice'], 'disable' => ['disable_notice']];
    }

    /**
     * Nobody acts on a notice before its creation has ended.
     *
     * @param string $verb What the other author does.
     */
    #[DataProvider('verb_provider')]
    public function test_a_notice_being_created_is_held(string $verb): void {
        set_config('allow_delete', 1, 'local_awareness');
        $refused = null;
        $live = null;
        $met = failing_database::meets('insert', 'local_awareness_slides', function () use ($verb, &$refused, &$live): void {
            $half = awareness::get_record(['title' => 'New']);
            $live = $this->served((int) $half->get('id'))['live'];
            try {
                helper::$verb($half);
            } catch (\moodle_exception $e) {
                $refused = $e->errorcode;
            }
        }, fn() => helper::create_new_notice($this->submission('New', ['same.png' => 'New same', 'new.png' => 'New only'])));

        $this->assertTrue($met, 'nobody came in');
        $this->assertFalse($live, 'readers are shown a half-written notice');
        $this->assertSame('locktimeout', $refused, 'a half-written notice was acted on');
        $notice = awareness::get_record(['title' => 'New']);
        $this->assertEquals(self::whole('New'), $this->served((int) $notice->get('id')));

        // Control: with the creation over, the same action goes through.
        helper::$verb($notice);
        $this->assertSame($verb === 'enable_notice', $this->served((int) $notice->get('id'))['live']);
    }

    /**
     * A creation that stops leaves a draft, logged, with no address of a draft file in it.
     *
     * @param string $verb The write it stops at.
     * @param string $table And its table.
     */
    #[DataProvider('before_the_rows_provider')]
    public function test_a_creation_that_stops_leaves_a_draft(string $verb, string $table): void {
        // A save rolls its own transaction back, which the one PHPUnit resets with cannot hold.
        $this->preventResetByRollback();
        $data = $this->submission('New', ['same.png' => 'New same', 'new.png' => 'New only']);
        $sink = $this->redirectEvents();
        $stopped = failing_database::stops($verb, $table, fn() => helper::create_new_notice($data));
        $this->assertTrue($stopped, 'nothing stopped it');

        $notice = awareness::get_record(['title' => 'New']);
        $this->assertSame(0, (int) $notice->get('enabled'));
        $this->assertStringNotContainsString('draftfile.php', $notice->get('content'));
        $this->assertStringContainsString('@@PLUGINFILE@@/new.png', $notice->get('content'));
        $created = array_filter($sink->get_events(), static fn($event): bool => $event instanceof event\awareness_created);
        $this->assertCount(1, $created, 'a draft is in the list and the log does not say whose');

        // Control: the author opens it and saves it.
        helper::update_notice($notice, $this->submission('New', ['same.png' => 'New same', 'new.png' => 'New only']));
        $this->assertEquals(self::whole('New'), $this->served((int) $notice->get('id')));
    }

    /**
     * A notice asked to be off is off, and a save that says nothing of it keeps the state.
     */
    public function test_the_state_is_the_author_s(): void {
        $off = $this->submission('Off', []);
        $off->enabled = 0;
        helper::create_new_notice($off);
        $notice = awareness::get_record(['title' => 'Off']);
        $this->assertSame(0, (int) $notice->get('enabled'));

        foreach ([0, 1] as $state) {
            $state === 1 ? helper::enable_notice($notice) : helper::disable_notice($notice);
            $silent = $this->submission("Still {$state}", []);
            unset($silent->enabled);
            helper::update_notice($notice, $silent);
            $this->assertSame($state, (int) (new awareness($notice->get('id')))->get('enabled'));
        }
        $silent = $this->submission('Said nothing', []);
        unset($silent->enabled);
        helper::create_new_notice($silent);
        $this->assertSame(1, (int) awareness::get_record(['title' => 'Said nothing'])->get('enabled'));
    }

    /**
     * A picture pasted from another editor is the notice's own, in the first text stored and in the last.
     */
    public function test_a_picture_pasted_from_another_editor_leaves_no_draft_address(): void {
        $other = $this->draft(['pasted.png' => 'Pasted']);
        $address = \moodle_url::make_draftfile_url($other, '/', 'pasted.png')->out(false);
        $make = function (string $title) use ($address): \stdClass {
            $data = $this->submission($title, []);
            $data->content = '<p><img src="' . $address . '" alt=""></p>';
            return $data;
        };

        // Stopped right after its first write, a creation has stored the text once.
        $this->assertTrue(failing_database::stops(
            'insert',
            'local_awareness_slides',
            fn() => helper::create_new_notice($make('Half'))
        ));
        $this->assertStringNotContainsString('draftfile.php', awareness::get_record(['title' => 'Half'])->get('content'));

        helper::create_new_notice($make('Whole'));
        $notice = awareness::get_record(['title' => 'Whole']);
        $this->assertSame(['pasted.png' => 'Pasted'], $this->served((int) $notice->get('id'))['pictures']);
    }

    /**
     * A slide keeps its id while its picture stays, and one switched to a video no longer has the picture.
     */
    public function test_a_slide_changes_its_picture_with_the_rest_of_the_notice(): void {
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $ids = static fn(): array => array_map(static fn(slide $slide): int => (int) $slide->get('id'), slide::for_notice($id));
        $before = $ids();

        $same = $this->next($notice);
        $same->slide_image[0] = $this->draft(['slide.png' => 'Old slide']);
        helper::update_notice($notice, $same);
        $this->assertSame($before, $ids(), 'a slide whose picture stayed was replaced');
        $captions = array_map(static fn(slide $slide): ?string => $slide->get('caption'), slide::for_notice($id));
        $this->assertSame(['New one', 'New two'], $captions);

        $video = $this->next($notice);
        $video->slide_media = [slide::MEDIA_VIDEO, slide::MEDIA_IMAGE];
        $video->slide_videourl = ['https://example.com/v.mp4', ''];
        helper::update_notice($notice, $video);
        $slides = slide::for_notice($id);
        $this->assertSame(slide::MEDIA_VIDEO, $slides[0]->get_mediatype(), 'the slide still shows the picture it had');
        $this->assertSame($before[1], (int) $slides[1]->get('id'), 'the slide beside it was replaced');
    }
}
