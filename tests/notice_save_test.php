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

require_once(__DIR__ . '/fixtures/editor_submission.php');
require_once(__DIR__ . '/fixtures/failing_database.php');

/**
 * A notice is whole at every moment of its save: the old one until the rows change, the new one after.
 *
 * Both halves of that are tested at each write of a save: what is stored when the save ends there, and
 * what another request is told when it comes in there. Every save here is one the editor's form made.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\local\notice_save::class)]
#[CoversClass(\local_awareness\helper::class)]
final class notice_save_test extends \advanced_testcase {
    use editor_submission;

    /** @var string The layout of the notices saved: no layout shows both the slides and the background picture. */
    private string $layout = 'carousel';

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
        [$_GET, $_POST, $_REQUEST] = [[], [], []];
        parent::tearDown();
    }

    /**
     * A notice as an author leaves it in the editor, posted.
     *
     * @param string $name The title; the link, the captions and the new files carry it too.
     * @param array $files File name => content, of the pictures in the text.
     * @param awareness|null $notice The notice edited, or null for a new one.
     * @param array $changes Fields to post with another value than these.
     * @param author_scope|null $scope The scope, for a new notice of a course.
     * @return \stdClass What the page hands to the save.
     */
    private function submission(
        string $name,
        array $files,
        ?awareness $notice = null,
        array $changes = [],
        ?author_scope $scope = null
    ): \stdClass {
        $fields = $this->open_editor($notice, $scope);
        $draftid = (int) $fields['content']['itemid'];
        $this->fill_draft($draftid, $files);
        $this->fill_draft((int) $fields['bgimage'], ["{$name}-cover.png" => "{$name} cover"]);
        $this->fill_draft((int) $fields['slide_image'][0], ['slide.png' => "{$name} slide"]);
        $pictures = '';
        foreach (array_keys($files) as $file) {
            $pictures .= '<img src="' . \moodle_url::make_draftfile_url($draftid, '/', $file)->out(false) . '" alt="">';
        }
        $fields = array_replace_recursive($fields, [
            'title' => $name,
            'content' => ['text' => "<p>{$pictures}<a href=\"https://example.com/{$name}\">Policy</a></p>"],
            'template' => $this->layout,
            'enabled' => 1,
            'insistence' => awareness::INSISTENCE_ACKNOWLEDGE,
            'slide_media' => [slide::MEDIA_IMAGE, slide::MEDIA_IMAGE],
            'slide_caption' => ["{$name} one", "{$name} two"],
        ], $changes);

        return $this->post_editor($fields, $notice, $scope);
    }

    /**
     * A live notice, saved once.
     *
     * @param author_scope|null $scope The scope; the site when not given.
     * @return awareness
     */
    private function stored(?author_scope $scope = null): awareness {
        $data = $this->submission('Old', ['same.png' => 'Old same', 'old.png' => 'Old only'], null, [], $scope);
        helper::create_new_notice($data, $scope);

        return awareness::get_record(['title' => 'Old']);
    }

    /**
     * The next save: one picture uploaded again under its name, one taken out, one new, and another cover.
     *
     * @param awareness $notice The notice.
     * @param array $changes Fields to post with another value.
     * @return \stdClass
     */
    private function next(awareness $notice, array $changes = []): \stdClass {
        return $this->submission('New', ['same.png' => 'New same', 'new.png' => 'New only'], $notice, $changes);
    }

    /**
     * A save by a person who opens the editor and presses Save, changing nothing.
     *
     * @param int $id The notice.
     */
    private function save_untouched(int $id): void {
        $notice = new awareness($id);
        helper::update_notice($notice, $this->post_editor($this->open_editor($notice), $notice));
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
            $pictures[$name] = $file ? self::text_of($file) : null;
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
            'cover' => (int) $live[$id]->get('bgimage') === 1 && $coverfile ? self::text_of($coverfile) : null,
            'slides' => array_map(
                static fn(slide $slide): array => [
                    $slide->get('caption'),
                    $slide->get_image() ? self::text_of($slide->get_image()) : null,
                ],
                slide::for_notice($id)
            ),
        ];
    }

    /**
     * What readers are served of a whole notice.
     *
     * @param string $name 'Old' or 'New'.
     * @return array
     */
    private function whole(string $name): array {
        return [
            'live' => true,
            'title' => $name,
            'drafts' => 0,
            'pictures' => ['same.png' => "{$name} same", strtolower($name) . '.png' => "{$name} only"],
            'links' => ["https://example.com/{$name}"],
            'cover' => $this->layout === 'hero' ? "{$name} cover" : null,
            'slides' => $this->layout === 'carousel' ? [["{$name} one", "{$name} slide"], ["{$name} two", null]] : [],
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
        $this->assertEquals($this->whole('Old'), $this->served($id), 'precondition: the notice is live and whole');
        $rows = $this->stored_rows();
        $next = $this->next($notice);

        $sink = $this->redirectEvents();
        $stopped = failing_database::stops($verb, $table, fn() => helper::update_notice($notice, $next));
        $this->assertTrue($stopped, 'nothing stopped it');
        $this->assertEquals($this->whole('Old'), $this->served($id));
        $this->assertSame($rows, $this->stored_rows(), 'the save left something behind');
        $logged = array_filter($sink->get_events(), static fn($event): bool => $event->component === 'local_awareness');
        $this->assertSame([], $logged, 'a save that changed nothing is logged');

        // Control: the same author saves again, and it is the new notice that is live and whole.
        helper::update_notice(new awareness($id), $this->next(new awareness($id)));
        $this->assertEquals($this->whole('New'), $this->served($id));
        $this->assertSame(['new.png', 'same.png', 'slide.png'], $this->stored_rows()['files']);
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
        $this->assert_whole_but_for_the_picture_kept_in_place('New', $this->served($id));
        $logged = array_filter($sink->get_events(), static fn($event): bool => $event instanceof event\awareness_updated);
        $this->assertCount(1, $logged, 'the notice changed and nothing says so');

        // The author uploads it all again, and nothing is left of what this save did not get to.
        helper::update_notice(new awareness($id), $this->next(new awareness($id)));
        $this->assertEquals($this->whole('New'), $this->served($id));
        $this->assertSame(self::ROWS_OF_ONE, $this->stored_rows());
    }

    /** @var array What is stored of one whole notice named 'New'. */
    private const ROWS_OF_ONE = [
        'local_awareness' => 1,
        'local_awareness_slides' => 2,
        'local_awareness_hlinks' => 1,
        'files' => ['new.png', 'same.png', 'slide.png'],
    ];

    /**
     * Assert that readers are served a whole notice, whose picture uploaded again under its name may still be the old one.
     *
     * @param string $name 'Old' or 'New'.
     * @param array $served What {@see self::served()} answered.
     */
    private function assert_whole_but_for_the_picture_kept_in_place(string $name, array $served): void {
        $this->assertContains($served['pictures']['same.png'] ?? null, ['Old same', 'New same']);
        $served['pictures']['same.png'] = "{$name} same";
        $this->assertEquals($this->whole($name), $served);
    }

    /**
     * Every write of an update, and the notice that is live when it is killed there, under a layout with
     * slides and under one with a background picture.
     *
     * @return array Label => [verb, table, name, layout].
     */
    public static function every_write_provider(): array {
        $writes = [];
        foreach (['Old' => self::before_the_rows_provider(), 'New' => self::after_the_rows_provider()] as $name => $provided) {
            foreach ($provided as $label => [$verb, $table]) {
                $writes["{$label}, with slides"] = [$verb, $table, $name, 'carousel'];
                if ($table !== 'local_awareness_slides') {
                    $writes["{$label}, with a background"] = [$verb, $table, $name, 'hero'];
                }
            }
        }

        return $writes;
    }

    /**
     * What a killed save left is given to nobody, not even to the editor, and the next save takes it away.
     *
     * @param string $verb The write it is killed at.
     * @param string $table And its table.
     * @param string $name The notice that is live then.
     * @param string $layout The notice's layout.
     */
    #[DataProvider('every_write_provider')]
    public function test_what_a_killed_save_left_is_nobody_s(string $verb, string $table, string $name, string $layout): void {
        $this->layout = $layout;
        // A save rolls its own transaction back, which the one PHPUnit resets with cannot hold.
        $this->preventResetByRollback();
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $next = $this->next($notice);

        $killed = failing_database::dies($verb, $table, fn() => helper::update_notice($notice, $next));
        $this->assertTrue($killed, 'nothing killed it');
        // The save could not take back what it had added, and says so to a developer.
        $this->resetDebugging();
        $this->assert_whole_but_for_the_picture_kept_in_place($name, $this->served($id));

        $opened = $this->open_editor(new awareness($id));
        $picture = strtolower($name) . '.png';
        $this->assertSame([$picture, 'same.png'], $this->draft_names((int) $opened['content']['itemid']));
        $covers = $layout === 'hero' ? ["{$name}-cover.png"] : [];
        $this->assertSame($covers, $this->draft_names((int) $opened['bgimage']));
        $captions = $layout === 'carousel' ? ["{$name} one", "{$name} two"] : ['', ''];
        $this->assertSame($captions, array_values($opened['slide_caption']));

        // Opened and saved with nothing changed, it is the same notice and the only thing stored.
        $served = $this->served($id);
        $this->save_untouched($id);
        $this->assertEquals($served, $this->served($id));
        $rows = $this->stored_rows();
        $slides = $layout === 'carousel' ? ['slide.png'] : [];
        $this->assertEqualsCanonicalizing([$picture, 'same.png', ...$covers, ...$slides], $rows['files']);
        $this->assertSame([1, $layout === 'carousel' ? 2 : 0, 1], [
            $rows['local_awareness'], $rows['local_awareness_slides'], $rows['local_awareness_hlinks'],
        ]);
    }

    /**
     * A file a save has parked is refused at its address, to anybody.
     */
    public function test_a_parked_file_is_not_served(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/awareness/lib.php');

        $id = (int) $this->stored()->get('id');
        $contextid = \context_system::instance()->id;
        // The entry of the folder stands for a file: serving a real one ends the process.
        $entry = get_file_storage()->get_file($contextid, 'local_awareness', 'content', $id, '/', '.');
        $ask = static fn() => local_awareness_pluginfile(
            null,
            null,
            \context_system::instance(),
            'content',
            [$id, '.'],
            false,
            ['dontdie' => true]
        );
        $entry->set_sortorder(-1);
        $this->assertFalse($ask());
        $entry->set_sortorder(0);
        $this->assertNull($ask(), 'Control: the same entry is reached when it is the notice\'s.');
    }

    /**
     * What an area does not take is not added to it, not even for a moment, and the notice does not count on it.
     */
    public function test_what_an_area_does_not_take_is_not_added(): void {
        global $CFG, $DB;

        $author = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/awareness:manage', CAP_ALLOW, $role, \context_system::instance()->id, true);
        role_assign($role, $author->id, \context_system::instance()->id);
        $this->setUser($author);
        $CFG->maxbytes = 200;
        $this->layout = 'hero';
        $notice = $this->stored();
        $id = (int) $notice->get('id');

        $data = $this->submission('New', ['same.png' => 'New same', 'new.png' => str_repeat('Too long ', 30)], $notice);
        // The only background picture is in a folder, which the field does not offer and a request can still post.
        $this->fill_draft((int) $_REQUEST['bgimage'], ['folder/cover.png' => 'In a folder']);
        $stored = null;
        $met = failing_database::meets('insert', 'local_awareness_hlinks', function () use (&$stored): void {
            $stored = $this->stored_rows()['files'];
        }, fn() => helper::update_notice($notice, $data));

        $this->assertTrue($met);
        $this->assertNotContains('new.png', $stored, 'a file over the limit was stored');
        $this->assertNotContains('cover.png', $stored);
        $this->assertSame(0, (int) $DB->get_field('local_awareness', 'bgimage', ['id' => $id]), 'the notice counts on no picture');
        $this->assertSame('', helper::get_bgimage_url($id));
        $this->assertNotContains('new.png', $this->stored_rows()['files']);

        // Control: the same pictures within the limits are taken.
        $this->setAdminUser();
        helper::update_notice(new awareness($id), $this->next(new awareness($id)));
        $this->assertEquals($this->whole('New'), $this->served($id));
    }

    /**
     * The page creates a notice and updates it: what the editor posts, up to the redirect after the save.
     *
     * The form is opened beside the page, because the page ends the process once it has printed it.
     */
    public function test_the_page_creates_and_updates_a_notice(): void {
        $fields = $this->open_editor();
        $fields['title'] = 'From the page';
        $fields['content']['text'] = '<p><a href="https://example.com/">Policy</a></p>';
        $this->post_page(['noticeid' => 0, 'action' => 'create'], $fields);
        $notices = array_values(awareness::get_records());
        $this->assertCount(1, $notices);
        $this->assertSame('From the page', $notices[0]->get('title'));
        $this->assertSame(1, (int) $notices[0]->get('enabled'), 'the notice was left a draft');
        $this->assertStringContainsString('data-linkid', $notices[0]->get('content'));

        $id = (int) $notices[0]->get('id');
        $fields = $this->open_editor(new awareness($id));
        $this->assertSame('From the page', $fields['title']);
        $fields['title'] = 'Changed';
        $this->post_page(['noticeid' => $id, 'action' => 'edit'], $fields);
        $this->assertSame(['Changed'], array_map(
            static fn(awareness $notice): string => $notice->get('title'),
            array_values(awareness::get_records())
        ));
    }

    /**
     * A banner created through the page has no background picture, and its column says so with a 0.
     *
     * The layout hides the field, so nothing is posted of it, and the form answers with the draft area it
     * had prepared: a number that is no answer to whether there is a picture.
     */
    public function test_a_layout_without_a_background_stores_no_draft_id(): void {
        global $DB;

        $fields = $this->open_editor();
        $fields['title'] = 'A banner';
        $fields['content']['text'] = '<p>Read it.</p>';
        $fields['template'] = 'banner';
        $fields['position'] = 'top';
        $this->post_page(['noticeid' => 0, 'action' => 'create'], $fields);
        $id = (int) $DB->get_field('local_awareness', 'id', ['title' => 'A banner'], MUST_EXIST);
        $this->assertSame(0, (int) $DB->get_field('local_awareness', 'bgimage', ['id' => $id]));

        // Control: a layout with one stores 1, and keeps it through a layout that hides it.
        foreach (['hero' => 1, 'banner' => 1] as $template => $stored) {
            $fields = $this->open_editor(new awareness($id));
            $fields['template'] = $template;
            $fields['position'] = 'top';
            if ($template === 'hero') {
                $this->fill_draft((int) $fields['bgimage'], ['cover.png' => 'Cover']);
            }
            $this->post_page(['noticeid' => $id, 'action' => 'edit'], $fields);
            $this->assertSame($stored, (int) $DB->get_field('local_awareness', 'bgimage', ['id' => $id]), $template);
        }
        $this->assertStringContainsString('cover.png', helper::get_bgimage_url($id));
    }

    /**
     * A stored video slide opens as a video, and a save that changes nothing keeps its link.
     */
    public function test_an_untouched_save_keeps_a_video_slide(): void {
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $fields = $this->open_editor($notice);
        $fields['slide_media'][1] = slide::MEDIA_VIDEO;
        $fields['slide_videourl'][1] = 'https://example.com/v.mp4';
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        $slides = static fn(): array => array_map(static fn(slide $slide): array => [
            (int) $slide->get('id'), $slide->get_mediatype(), (string) $slide->get('videourl'), $slide->get('caption'),
        ], slide::for_notice($id));
        $stored = $slides();
        $this->assertSame([slide::MEDIA_VIDEO, 'https://example.com/v.mp4'], array_slice($stored[1], 1, 2), 'precondition');

        $opened = $this->open_editor(new awareness($id));
        $this->assertSame([slide::MEDIA_IMAGE, slide::MEDIA_VIDEO], $opened['slide_media'], 'the video opens as an image');
        $this->save_untouched($id);
        $this->assertSame($stored, $slides(), 'pressing Save changed a slide nobody touched');

        // Control: a row nobody has filled opens on the image.
        $this->assertSame([slide::MEDIA_IMAGE, slide::MEDIA_IMAGE], $this->open_editor()['slide_media']);
    }

    /**
     * An editor whose layout hides the slides leaves them as they are, whatever another tab did to them meanwhile.
     */
    public function test_a_layout_that_hides_the_slides_leaves_them_alone(): void {
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $slides = fn(): array => $this->served($id)['slides'];
        $second = $this->open_editor(new awareness($id));

        // The first tab gives a slide another picture, and with it another id.
        helper::update_notice($notice, $this->next($notice));
        $saved = $slides();
        $this->assertSame($this->whole('New')['slides'], $saved);

        // The second one, opened before, goes to a layout without slides.
        $second['template'] = 'classic';
        $second['slide_caption'] = ['Typed', 'and hidden'];
        $notice = new awareness($id);
        helper::update_notice($notice, $this->post_editor($second, $notice));
        $this->assertSame('classic', (new awareness($id))->get('template'));
        $this->assertSame($saved, $slides(), 'slides the author could not see were removed');

        // Back to the carousel they are all there.
        $fields = $this->open_editor(new awareness($id));
        $this->assertSame(['New one', 'New two'], $fields['slide_caption']);
        $fields['template'] = 'carousel';
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        $this->assertSame($saved, $slides());

        // Under the layout that hides them they still go with the notice.
        $fields = $this->open_editor(new awareness($id));
        $fields['template'] = 'classic';
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        set_config('allow_delete', 1, 'local_awareness');
        helper::delete_notice(new awareness($id));
        $rows = $this->stored_rows();
        $this->assertSame([0, []], [$rows['local_awareness_slides'], $rows['files']], 'a deleted notice left its slides');
    }

    /**
     * A slide taken out before the author leaves the carousel does not come back, and nothing else goes with it.
     */
    public function test_a_slide_removed_before_the_layout_changed_is_removed(): void {
        // A save rolls its own transaction back, which the one PHPUnit resets with cannot hold.
        $this->preventResetByRollback();
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $captions = static fn(): array => array_map(
            static fn(slide $slide): ?string => $slide->get('caption'),
            slide::for_notice($id)
        );

        $fields = $this->press_button('slide_delete[0]', $this->open_editor($notice), $notice);
        $this->assertArrayNotHasKey(0, $fields['slide_id'], 'precondition: the row is gone from the page');
        $fields['template'] = 'classic';
        $data = $this->post_editor($fields, $notice);
        $stopped = failing_database::stops('update', 'local_awareness', fn() => helper::update_notice($notice, clone $data));
        $this->assertTrue($stopped, 'nothing stopped it');
        $this->assertSame(['Old one', 'Old two'], $captions(), 'a slide went and the notice did not change');

        $notice->read();
        $this->post_editor($fields, $notice);
        helper::update_notice($notice, $data);
        $this->assertSame('classic', (new awareness($id))->get('template'));
        $this->assertSame(['Old two'], $captions(), 'the slide the author removed is still there');
        $this->assertNotContains('slide.png', $this->stored_rows()['files'], 'and so is its picture');

        // Two presses, one after the other, and the first is still remembered.
        $notice->read();
        $fields = $this->open_editor($notice);
        $fields['template'] = 'carousel';
        $fields['slide_caption'][1] = 'Another';
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        $this->assertSame(['Old two', 'Another'], $captions());
        $fields = $this->press_button('slide_delete[0]', $this->open_editor($notice), $notice);
        $fields = $this->press_button('slide_delete[1]', $fields, $notice);
        $fields['template'] = 'classic';
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        $this->assertSame([], $captions());
        $this->assertSame(0, $this->stored_rows()['local_awareness_slides']);
    }

    /**
     * The ids of removed slides choose among the notice's own slides, whatever is posted as one.
     */
    public function test_the_ids_of_removed_slides_reach_no_other_notice(): void {
        $other = $this->stored();
        $others = array_map(static fn(slide $slide): int => (int) $slide->get('id'), slide::for_notice((int) $other->get('id')));
        helper::create_new_notice($this->submission('Mine', []));
        $notice = awareness::get_record(['title' => 'Mine']);
        $id = (int) $notice->get('id');
        $mine = array_map(static fn(slide $slide): int => (int) $slide->get('id'), slide::for_notice($id));

        // Through the form: a row that says it is removed, under the id of another notice's slide.
        $fields = $this->press_button('slide_delete[0]', $this->open_editor($notice), $notice);
        $this->assertSame((string) $mine[0], $fields['slide_removed'][0], 'precondition: the page keeps the id');
        $fields['slide_removed'][0] = $others[0];
        $fields['template'] = 'classic';
        helper::update_notice($notice, $this->post_editor($fields, $notice));

        // And from a caller with no form: another's, none, no number, a list, and one of its own twice.
        $data = $this->post_editor($this->open_editor($notice), $notice);
        $data->slide_removed = [$others[1], 0, -$mine[0], 'all', [$mine[0]], $mine[1], $mine[1]];
        helper::update_notice($notice, $data);

        $ids = static fn(int $noticeid): array => array_map(
            static fn(slide $slide): int => (int) $slide->get('id'),
            slide::for_notice($noticeid)
        );
        $this->assertSame($others, $ids((int) $other->get('id')), 'a slide of another notice went');
        $this->assertSame([$mine[0]], $ids($id), 'only the slide of its own that was named goes');
    }

    /**
     * A slide an earlier version left with a picture and a link is the video its author chose last, everywhere.
     */
    public function test_a_slide_with_both_media_is_its_video(): void {
        global $DB;

        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $link = 'https://example.com/v.mp4';
        $DB->set_field('local_awareness_slides', 'videourl', $link, ['id' => slide::for_notice($id)[0]->get('id')]);
        $this->assertNotNull(slide::for_notice($id)[0]->get_image(), 'precondition: it has the picture too');

        $shown = external\render_notice::execute($id)['slides'];
        $this->assertSame('video', $shown[0]['type']);
        $this->assertStringContainsString($link, $shown[0]['html']);
        $this->assertSame(slide::MEDIA_VIDEO, $this->open_editor(new awareness($id))['slide_media'][0]);

        $this->save_untouched($id);
        $slide = slide::for_notice($id)[0];
        $this->assertSame([$link, 'Old one', null], [$slide->get('videourl'), $slide->get('caption'), $slide->get_image()]);
    }

    /**
     * Post the editor to editnotice.php, which must save and redirect.
     *
     * @param array $get The address's parameters.
     * @param array $fields The form's fields.
     */
    private function post_page(array $get, array $fields): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        // The admin tree is cached for the process and says who may open the page.
        admin_get_root(true, false);

        $notice = $get['noticeid'] > 0 ? new awareness($get['noticeid']) : null;
        // A form the page refused would be printed again, and end the process: asked here first.
        $this->post_editor($fields, $notice);
        $fields = $this->enabled_fields($fields, $notice);
        notice_form::mock_submit($fields);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET = $get;
        $_REQUEST = $_POST + $get;
        $ended = null;
        ob_start();
        try {
            require(__DIR__ . '/fixtures/editnotice_request.php');
        } catch (\moodle_exception $e) {
            $ended = $e->errorcode;
        } finally {
            ob_end_clean();
        }
        $this->assertSame('redirecterrordetected', $ended, 'the page did not save');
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
        $this->assertSame('New same', self::text_of($file('same.png')));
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
        $this->assertEquals($this->whole($name), $served);
        $this->assertNotEmpty($answer['status'], 'the reader accepted a live notice and was told it was not recorded');
        $this->assertTrue($DB->record_exists('local_awareness_ack', [
            'noticeid' => $id, 'userid' => $reader->id, 'action' => acknowledgement::ACTION_ACKNOWLEDGED,
        ]));
        // Control: the save went on to its end.
        $this->assertEquals($this->whole('New'), $this->served($id));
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
        $notice = $this->stored();
        $id = (int) $notice->get('id');
        $next = $this->next($notice);
        $shown = null;
        $met = failing_database::meets($verb, $table, function () use ($id, &$shown): void {
            $posted = [$_POST, $_REQUEST];
            $shown = $this->open_editor(new awareness($id));
            [$_POST, $_REQUEST] = $posted;
        }, fn() => helper::update_notice($notice, $next));

        $this->assertTrue($met, 'nobody opened the editor');
        $this->assertSame([$name, '1'], [$shown['title'], $shown['enabled']], 'the editor says the notice is off');
        $later = new awareness($id);
        helper::update_notice($later, $this->next($later, ['enabled' => $shown['enabled']]));
        $this->assertTrue($this->served($id)['live'], 'a notice nobody switched off is off');
    }

    /**
     * A course deleted while one of its notices is saved: the deletion waits, and then nothing of the notice stays.
     */
    public function test_a_course_deletion_waits_for_a_save_of_its_notice(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $scope = author_scope::course((int) $course->id);
        $notice = $this->stored($scope);
        $beside = $this->post_editor(array_replace_recursive($this->open_editor(null, $scope), [
            'title' => 'Beside',
            'content' => ['text' => '<p>Read it.</p>'],
        ]), null, $scope);
        helper::create_new_notice($beside, $scope);
        $next = $this->next($notice);
        $sink = $this->redirectEvents();
        $purged = null;
        $met = failing_database::meets('insert', 'files', static function () use ($course, &$purged): void {
            $purged = helper::purge_course_notices((int) $course->id);
        }, fn() => helper::update_notice($notice, $next));

        $this->assertTrue($met, 'the course was not deleted meanwhile');
        $this->assertSame(1, $purged, 'the notice was deleted under the save');
        $left = array_values(array_filter(
            $sink->get_events(),
            static fn($event): bool => $event instanceof event\awareness_left_behind
        ));
        $this->assertCount(1, $left, 'an administrator is not told of the notice that stayed');
        $this->assertSame((int) $notice->get('id'), (int) $left[0]->objectid);
        $this->assertSame(['courseid' => (int) $course->id, 'reason' => 'locktimeout'], $left[0]->other);
        $this->assertStringContainsString((string) $course->id, $left[0]->get_description());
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
        $data = $this->submission('New', ['same.png' => 'New same', 'new.png' => 'New only']);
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
        }, fn() => helper::create_new_notice($data));

        $this->assertTrue($met, 'nobody came in');
        $this->assertFalse($live, 'readers are shown a half-written notice');
        $this->assertSame('locktimeout', $refused, 'a half-written notice was acted on');
        $notice = awareness::get_record(['title' => 'New']);
        $this->assertEquals($this->whole('New'), $this->served((int) $notice->get('id')));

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
        helper::update_notice($notice, $this->next($notice));
        $this->assertEquals($this->whole('New'), $this->served((int) $notice->get('id')));
    }

    /**
     * A notice asked to be off is off, and a save that says nothing of it keeps the state.
     */
    public function test_the_state_is_the_author_s(): void {
        helper::create_new_notice($this->submission('Off', [], null, ['enabled' => 0]));
        $notice = awareness::get_record(['title' => 'Off']);
        $this->assertSame(0, (int) $notice->get('enabled'));

        // The form always says; a caller without one may not.
        foreach ([0, 1] as $state) {
            $state === 1 ? helper::enable_notice($notice) : helper::disable_notice($notice);
            $silent = $this->submission("Still {$state}", [], $notice);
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
        $other = file_get_unused_draft_itemid();
        $this->fill_draft($other, ['pasted.png' => 'Pasted']);
        $address = \moodle_url::make_draftfile_url($other, '/', 'pasted.png')->out(false);
        $make = fn(string $title): \stdClass => $this->submission($title, [], null, [
            'content' => ['text' => '<p><img src="' . $address . '" alt=""></p>'],
        ]);

        // Stopped right after its first write, a creation has stored the text once.
        $half = $make('Half');
        $this->assertTrue(failing_database::stops(
            'insert',
            'local_awareness_slides',
            fn() => helper::create_new_notice($half)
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

        // The captions alone, in an editor whose pictures nobody touched.
        $fields = $this->open_editor($notice);
        $fields['slide_caption'] = ['New one', 'New two'];
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        $this->assertSame($before, $ids(), 'a slide whose picture stayed was replaced');
        $captions = array_map(static fn(slide $slide): ?string => $slide->get('caption'), slide::for_notice($id));
        $this->assertSame(['New one', 'New two'], $captions);

        // Switched to a video whose link is still to come: the picture is not what the author chose.
        $notice->read();
        $fields = $this->open_editor($notice);
        $fields['slide_media'][0] = slide::MEDIA_VIDEO;
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        $shows = slide::for_notice($id)[0]->get_mediatype();
        $this->assertSame(slide::MEDIA_TEXT, $shows, 'the slide still shows the picture it had');

        helper::update_notice($notice, $this->next($notice));
        $before = $ids();
        $fields = $this->open_editor($notice);
        $fields['slide_media'][0] = slide::MEDIA_VIDEO;
        $fields['slide_videourl'][0] = 'https://example.com/v.mp4';
        helper::update_notice($notice, $this->post_editor($fields, $notice));
        $slides = slide::for_notice($id);
        $this->assertSame(slide::MEDIA_VIDEO, $slides[0]->get_mediatype(), 'the slide still shows the picture it had');
        $this->assertSame($before[1], (int) $slides[1]->get('id'), 'the slide beside it was replaced');
    }
}
