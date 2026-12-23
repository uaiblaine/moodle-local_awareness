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

use local_awareness\local\author_scope;
use local_awareness\local\unoffered_values;
use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A stored audience value the editor could not offer is never lost by saving the notice.
 *
 * An empty rule is the widest one, so a value dropped because the author cannot see it, or because
 * what it named is gone, would open the notice to people it was kept from. Each case goes through
 * editnotice.php, run as a script: the form is opened, its own fields are read back from the page
 * and posted, as a browser does. The same rule is then asked of helper::update_notice() directly,
 * past the form.
 *
 * Every refusal compares the whole stored row and what an outsider is served, before and after, and
 * carries its control in the same test: the same save with the removal ticked.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\local\unoffered_values::class)]
#[CoversClass(\local_awareness\local\author_scope::class)]
#[CoversClass(\local_awareness\helper::class)]
#[CoversClass(\local_awareness\form\notice_form::class)]
final class unoffered_values_test extends \advanced_testcase {
    /** @var \stdClass The course whose page the outsider opens. */
    private \stdClass $course;

    /** @var \stdClass A student of the course whom every rule in this suite keeps out. */
    private \stdClass $outsider;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('allow_update', 1, 'local_awareness');

        $this->course = $this->getDataGenerator()->create_course();
        $this->outsider = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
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
     * A notice stored with the given fields.
     *
     * @param array $filters The filtervalues, by field name.
     * @param array $record Other columns.
     * @return awareness
     */
    private function notice(array $filters, array $record = []): awareness {
        return $this->getDataGenerator()->get_plugin_generator('local_awareness')
            ->create_notice(['title' => 'Before', 'filtervalues' => json_encode($filters)] + $record);
    }

    /**
     * A user holding the authoring capability at the site and nothing else.
     *
     * @return \stdClass
     */
    private function site_author(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/awareness:manage', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        role_assign($roleid, (int) $user->id, \context_system::instance()->id);

        return $user;
    }

    /**
     * A cohort in a category of its own, which only a holder of a cohort capability there can list.
     *
     * @return \stdClass
     */
    private function category_cohort(): \stdClass {
        $category = $this->getDataGenerator()->create_category();

        return $this->getDataGenerator()->create_cohort([
            'contextid' => \context_coursecat::instance($category->id)->id,
            'name' => 'Restricted staff',
        ]);
    }

    /**
     * Let a user list the cohorts of a cohort's own category.
     *
     * @param \stdClass $user The user.
     * @param \stdClass $cohort The cohort.
     */
    private function let_list(\stdClass $user, \stdClass $cohort): void {
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/cohort:view', CAP_ALLOW, $roleid, (int) $cohort->contextid, true);
        role_assign($roleid, (int) $user->id, (int) $cohort->contextid);
        accesslib_clear_all_caches_for_unit_testing();
    }

    /**
     * Run editnotice.php as one request.
     *
     * @param array $params The request parameters.
     * @param string $method GET or POST.
     * @return array{0: string, 1: ?\moodle_exception} The page output, and the exception it ended with.
     */
    private function run_page(array $params, string $method): array {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        // The admin tree is cached for the process and says who may open the page.
        admin_get_root(true, false);

        $_SERVER['REQUEST_METHOD'] = $method;
        $_GET = $method === 'GET' ? $params : [];
        $_POST = $method === 'POST' ? $params : [];
        $_REQUEST = $params;

        $thrown = null;
        ob_start();
        try {
            require(__DIR__ . '/fixtures/editnotice_request.php');
        } catch (\moodle_exception $e) {
            $thrown = $e;
        } finally {
            $output = (string) ob_get_clean();
        }

        return [$output, $thrown];
    }

    /**
     * A page as a queryable document.
     *
     * @param string $html The page.
     * @return \DOMXPath
     */
    private function xpath(string $html): \DOMXPath {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($dom);
    }

    /**
     * Open the notice in the editor, and return what its form would post untouched.
     *
     * @param awareness $notice The notice.
     * @return array The fields of the form, as PHP reads a post.
     */
    private function open(awareness $notice): array {
        [$html, $thrown] = $this->run_page(['noticeid' => (int) $notice->get('id'), 'action' => 'edit'], 'GET');
        $this->assertNull($thrown, 'the editor opens: ' . ($thrown ? $thrown->getMessage() : ''));

        return $this->fields($html);
    }

    /**
     * What a page's notice form would post untouched.
     *
     * @param string $html The page.
     * @return array The fields of the form, as PHP reads a post.
     */
    private function fields(string $html): array {
        $xpath = $this->xpath($html);
        $form = '//form[.//input[@name="_qf__local_awareness_form_notice_form"]]';
        $this->assertSame(1, $xpath->query($form)->length, 'the page carries the notice form');

        $pairs = [];
        foreach ($xpath->query("{$form}//*[(self::input or self::select or self::textarea) and @name]") as $element) {
            $name = $element->getAttribute('name');
            $type = strtolower($element->getAttribute('type'));
            if ($element->nodeName === 'input') {
                if (in_array($type, ['submit', 'button', 'image', 'file'], true)) {
                    continue;
                }
                if (in_array($type, ['checkbox', 'radio'], true) && !$element->hasAttribute('checked')) {
                    continue;
                }
                $pairs[] = [$name, $element->getAttribute('value')];
            } else if ($element->nodeName === 'textarea') {
                $pairs[] = [$name, $element->textContent];
            } else {
                $selected = $xpath->query('.//option[@selected]', $element);
                if ($selected->length === 0 && !$element->hasAttribute('multiple')) {
                    $selected = $xpath->query('(.//option)[1]', $element);
                }
                foreach ($selected as $option) {
                    $pairs[] = [$name, $option->getAttribute('value')];
                }
            }
        }

        $query = implode('&', array_map(static function (array $pair): string {
            return urlencode($pair[0]) . '=' . urlencode($pair[1]);
        }, $pairs));
        parse_str($query, $fields);

        return $fields;
    }

    /**
     * Post the editor's form.
     *
     * @param awareness $notice The notice.
     * @param array $fields The fields, as open() returned them, with the test's changes.
     * @return string|null The page the save was refused with, or null when it was saved.
     */
    private function save(awareness $notice, array $fields): ?string {
        $params = ['noticeid' => (int) $notice->get('id'), 'action' => 'edit', 'submitbutton' => 'Save'] + $fields;
        [$html, $thrown] = $this->run_page($params, 'POST');
        if ($thrown !== null) {
            $this->assertSame('redirecterrordetected', $thrown->errorcode, 'the save ended with: ' . $thrown->getMessage());

            return null;
        }

        return $html;
    }

    /**
     * The errors a page shows on its fields.
     *
     * @param string $html The page.
     * @return array Element name => message.
     */
    private function errors(string $html): array {
        $errors = [];
        foreach ($this->xpath($html)->query('//*[starts-with(@id, "id_error_")]') as $element) {
            $text = trim(preg_replace('/\s+/u', ' ', $element->textContent));
            if ($text !== '') {
                $errors[substr($element->getAttribute('id'), strlen('id_error_'))] = $text;
            }
        }

        return $errors;
    }

    /**
     * The stored row, whole.
     *
     * @param awareness $notice The notice.
     * @return array
     */
    private function row(awareness $notice): array {
        global $DB;

        return (array) $DB->get_record('local_awareness', ['id' => $notice->get('id')], '*', MUST_EXIST);
    }

    /**
     * The values a stored notice names in a field.
     *
     * @param awareness $notice The notice.
     * @param string $field The field.
     * @return array
     */
    private function stored(awareness $notice, string $field): array {
        $row = $this->row($notice);
        if ($field === 'cohorts') {
            return $row['cohorts'] === '' || $row['cohorts'] === null ? [] : array_map('intval', explode(',', $row['cohorts']));
        }
        if ($field === 'reqcourse') {
            return (int) $row['reqcourse'] > 0 ? [(int) $row['reqcourse']] : [];
        }
        $filters = json_decode((string) $row['filtervalues'], true);
        $values = $filters[$field] ?? [];

        return $field === 'filter_competency_rules' ? array_map('intval', array_column($values, 'id')) : $values;
    }

    /**
     * How many notices the outsider is served on the course page.
     *
     * @return int
     */
    private function served(): int {
        global $USER;

        $author = clone $USER;
        $this->setUser($this->outsider);
        $count = count(helper::retrieve_user_notices('/course/view.php?id=' . $this->course->id, (int) $this->course->id));
        $this->setUser($author);

        return $count;
    }

    /**
     * Assert that saving the notice as the editor opens it is refused on a field, and changes nothing.
     *
     * @param awareness $notice The notice.
     * @param string $field The audience field.
     * @param string $element The form element the refusal is read on.
     * @return string The page of the refusal.
     */
    private function assert_refused(awareness $notice, string $field, string $element): string {
        $row = $this->row($notice);
        $this->assertSame(0, $this->served(), 'precondition: the rule keeps the outsider out');

        $fields = $this->open($notice);
        $this->assertSame('0', $fields["removeunoffered_{$field}"] ?? null, 'the editor shows the removal, unticked');
        $this->assert_no_value_posted($fields[$field] ?? null);
        $html = $this->save($notice, ['title' => 'After'] + $fields);

        $this->assertNotNull($html, "the save must be refused for {$field}");
        $this->assertSame([$element => get_string('scope:unoffered', 'local_awareness')], $this->errors($html));
        $this->assertEquals($row, $this->row($notice), 'a refused save changes nothing');
        $this->assertSame(0, $this->served(), 'the outsider is still kept out');

        return $html;
    }

    /**
     * Assert that the form posts nothing the author could not be offered.
     *
     * @param mixed $value What a field of the form would post.
     */
    private function assert_no_value_posted($value): void {
        $this->assertContains($value, [null, '', '0', '[]', '_qf__force_multiselect_submission'], 'the field is empty');
    }

    /**
     * Tick a removal on the editor's form and save.
     *
     * @param awareness $notice The notice.
     * @param string $field The audience field.
     */
    private function save_confirmed(awareness $notice, string $field): void {
        $fields = ['title' => 'After', "removeunoffered_{$field}" => '1'] + $this->open($notice);
        $html = $this->save($notice, $fields);
        $this->assertSame([], $html === null ? [] : $this->errors($html), 'a confirmed removal saves');
        $this->assertSame('After', $this->row($notice)['title']);
    }

    /**
     * An author who cannot list the notice's only cohort cannot open the notice to everyone by saving it.
     *
     * Two controls: an administrator, who can list the cohort, saves with no question and keeps it;
     * and the same author saves once the removal is ticked, which is what opens it.
     */
    public function test_a_cohort_the_author_cannot_list_is_not_lost_on_save(): void {
        $cohort = $this->category_cohort();
        $notice = $this->notice([], ['cohorts' => (string) $cohort->id]);
        $author = $this->site_author();

        $this->setUser($author);
        $this->assertArrayNotHasKey((int) $cohort->id, author_scope::site()->cohort_options(), 'precondition: not offered');
        $html = $this->assert_refused($notice, 'cohorts', 'cohorts');
        $this->assertStringNotContainsString('Restricted staff', $html);
        $this->assertStringContainsString(get_string('scope:unoffered:remove:everyone:site', 'local_awareness'), $html);

        $this->setAdminUser();
        $fields = $this->open($notice);
        $this->assertArrayNotHasKey('removeunoffered_cohorts', $fields, 'nothing is unavailable to the administrator');
        $this->assertNull($this->save($notice, ['title' => 'By the administrator'] + $fields));
        $this->assertSame('By the administrator', $this->row($notice)['title']);
        $this->assertSame([(int) $cohort->id], $this->stored($notice, 'cohorts'));
        $this->assertSame(0, $this->served());

        $this->setUser($author);
        $this->save_confirmed($notice, 'cohorts');
        $this->assertSame([], $this->stored($notice, 'cohorts'));
        $this->assertSame(1, $this->served());
    }

    /**
     * The refusal and the control read alike for a hidden cohort and for a deleted one.
     */
    public function test_a_hidden_cohort_and_a_deleted_one_read_alike(): void {
        global $DB;

        $hidden = $this->category_cohort();
        $deleted = $this->category_cohort();
        $author = $this->site_author();
        $first = $this->notice([], ['cohorts' => (string) $hidden->id]);
        $second = $this->notice([], ['cohorts' => (string) $deleted->id]);
        cohort_delete_cohort($deleted);
        $this->assertTrue($DB->record_exists('cohort', ['id' => $hidden->id]));
        $this->assertFalse($DB->record_exists('cohort', ['id' => $deleted->id]));

        $this->setUser($author);
        $shown = [];
        foreach ([$first, $second] as $notice) {
            $xpath = $this->xpath($this->assert_refused($notice, 'cohorts', 'cohorts'));
            $rows = '';
            foreach (['select[@name="cohorts[]"]', 'input[@type="checkbox" and @name="removeunoffered_cohorts"]'] as $control) {
                $row = $xpath->query("//{$control}/ancestor::*[contains(concat(' ', @class, ' '), ' fitem ')][1]");
                $this->assertSame(1, $row->length, "the page carries a row for {$control}");
                $rows .= trim(preg_replace('/\s+/u', ' ', $row->item(0)->textContent)) . "\n";
            }
            $shown[] = $rows;
        }
        $this->assertSame($shown[0], $shown[1]);
    }

    /**
     * The values a notice can name that its editor then cannot offer, one per filter.
     *
     * @return array Each: the field, and the form element that reports it.
     */
    public static function lost_referent_provider(): array {
        return [
            'a deleted category' => ['filter_category', 'filter_category'],
            'a deleted course' => ['filter_course', 'filter_course'],
            'a course format no longer installed' => ['filter_format', 'filter_format'],
            'a theme no longer installed' => ['filter_theme', 'filter_theme'],
            'a deleted role' => ['filter_role', 'filter_role'],
            'a deleted competency' => ['filter_competency_rules', 'filter_competency_label'],
            'a deleted required course' => ['reqcourse', 'reqcourse'],
            'a deleted cohort' => ['cohorts', 'cohorts'],
        ];
    }

    /**
     * Store a site notice naming, in one field, a value whose referent is gone.
     *
     * @param string $field The field.
     * @return awareness
     */
    private function notice_naming_the_gone(string $field): awareness {
        global $DB;

        $table = [
            'filter_category' => 'course_categories',
            'filter_course' => 'course',
            'filter_role' => 'role',
            'filter_competency_rules' => 'competency',
            'reqcourse' => 'course',
            'cohorts' => 'cohort',
        ][$field] ?? null;
        $gone = $table === null ? 'retired' : (int) $DB->get_field_sql("SELECT MAX(id) FROM {{$table}}") + 1000;

        if ($field === 'filter_competency_rules') {
            set_config('enabled', 1, 'core_competency');
            return $this->notice([$field => [['id' => $gone, 'proficient' => 1, 'name' => 'Gone']]]);
        }
        if ($field === 'reqcourse' || $field === 'cohorts') {
            return $this->notice([], [$field => $gone]);
        }

        return $this->notice([$field => [$gone]]);
    }

    /**
     * A site notice naming something that no longer exists is not opened to everyone by saving it.
     *
     * @param string $field The field.
     * @param string $element The form element that reports it.
     */
    #[DataProvider('lost_referent_provider')]
    public function test_a_value_whose_referent_is_gone_is_not_lost_on_save(string $field, string $element): void {
        $notice = $this->notice_naming_the_gone($field);

        $this->assert_refused($notice, $field, $element);

        $this->save_confirmed($notice, $field);
        $this->assertSame([], $this->stored($notice, $field));
        $this->assertSame(1, $this->served());
    }

    /**
     * The save itself refuses, whoever calls it and whatever the form answered.
     *
     * @param string $field The field.
     */
    #[DataProvider('lost_referent_provider')]
    public function test_the_save_refuses_without_the_form(string $field): void {
        $notice = $this->notice_naming_the_gone($field);
        $row = $this->row($notice);
        $data = ['id' => $notice->get('id'), 'title' => 'After', 'content' => '<p>Body</p>', 'reqcourse' => 0];

        $thrown = null;
        try {
            helper::update_notice($notice, (object) $data);
        } catch (\invalid_parameter_exception $e) {
            $thrown = $e;
        }
        $this->assertNotNull($thrown, 'the save must be refused');
        $this->assertStringContainsString($field, $thrown->debuginfo);
        $this->assertEquals($row, $this->row($notice), 'a refused save changes nothing');
        $this->assertSame(0, $this->served());

        helper::update_notice($notice, (object) ($data + ["removeunoffered_{$field}" => 1]));
        $this->assertSame('After', $this->row($notice)['title']);
        $this->assertSame([], $this->stored($notice, $field));
        $this->assertSame(1, $this->served());
    }

    /**
     * Competency rules stored while competencies were on are not lost by a save made while they are off.
     *
     * The editor renders no competency field then, so the refusal is read on the removal itself.
     * Switched back on, the rule is offered again and saves untouched: the control that it was kept.
     */
    public function test_competency_rules_are_not_lost_while_competencies_are_off(): void {
        set_config('enabled', 1, 'core_competency');
        $generator = $this->getDataGenerator()->get_plugin_generator('core_competency');
        $framework = $generator->create_framework();
        $competency = (int) $generator->create_competency(['competencyframeworkid' => $framework->get('id')])->get('id');
        $notice = $this->notice(['filter_competency_rules' => [['id' => $competency, 'proficient' => 1, 'name' => 'Live']]]);

        set_config('enabled', 0, 'core_competency');
        $this->assert_refused($notice, 'filter_competency_rules', 'removeunoffered_filter_competency_rules');

        set_config('enabled', 1, 'core_competency');
        $fields = $this->open($notice);
        $this->assertArrayNotHasKey('removeunoffered_filter_competency_rules', $fields);
        $this->assertNull($this->save($notice, ['title' => 'After'] + $fields));
        $this->assertSame('After', $this->row($notice)['title']);
        $this->assertSame([$competency], $this->stored($notice, 'filter_competency_rules'));

        set_config('enabled', 0, 'core_competency');
        $this->save_confirmed($notice, 'filter_competency_rules');
        $this->assertSame([], $this->stored($notice, 'filter_competency_rules'));
        $this->assertSame(1, $this->served());
    }

    /**
     * A course notice for a deleted group is not opened to the whole course by saving it.
     */
    public function test_a_deleted_group_is_not_lost_on_save(): void {
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $notice = $this->notice(['filter_groups' => [(int) $group->id]], ['courseid' => $this->course->id]);
        groups_delete_group($group);

        $html = $this->assert_refused($notice, 'filter_groups', 'filter_groups');
        $this->assertStringContainsString(get_string('scope:unoffered:remove:everyone:course', 'local_awareness'), $html);

        $this->save_confirmed($notice, 'filter_groups');
        $this->assertSame([], $this->stored($notice, 'filter_groups'));
        $this->assertSame(1, $this->served());
    }

    /**
     * A course notice for a cohort the course no longer enrols from is not opened to the whole course.
     */
    public function test_a_cohort_the_course_no_longer_enrols_from_is_not_lost_on_save(): void {
        global $DB;

        $cohort = $this->getDataGenerator()->create_cohort();
        $plugin = enrol_get_plugin('cohort');
        $instanceid = $plugin->add_instance($this->course, ['customint1' => $cohort->id, 'roleid' => 5]);
        $notice = $this->notice([], ['cohorts' => (string) $cohort->id, 'courseid' => $this->course->id]);
        $this->assertArrayNotHasKey('removeunoffered_cohorts', $this->open($notice), 'offered while the course enrols from it');

        $plugin->delete_instance($DB->get_record('enrol', ['id' => $instanceid]));
        $this->assert_refused($notice, 'cohorts', 'cohorts');

        $this->save_confirmed($notice, 'cohorts');
        $this->assertSame([], $this->stored($notice, 'cohorts'));
        $this->assertSame(1, $this->served());
    }

    /**
     * A rule the notice's scope never offers is still a rule, and is not lost either.
     *
     * No page writes a format rule on a course notice or a group rule on a site one; a row holding
     * one all the same keeps readers out, so dropping it would widen the notice like any other.
     */
    public function test_a_rule_outside_the_scope_of_the_notice_is_not_lost_on_save(): void {
        $course = $this->notice(['filter_format' => ['retired']], ['courseid' => $this->course->id]);
        $this->assert_refused($course, 'filter_format', 'removeunoffered_filter_format');
        $this->save_confirmed($course, 'filter_format');
        $this->assertSame(1, $this->served());
        helper::disable_notice($course);

        $site = $this->notice(['filter_groups' => [123456]]);
        $this->assert_refused($site, 'filter_groups', 'removeunoffered_filter_groups');
        $this->save_confirmed($site, 'filter_groups');
        $this->assertSame(1, $this->served());
    }

    /**
     * What the author can see is edited as before, down to an empty rule, with no question asked.
     */
    public function test_ordinary_edits_ask_nothing(): void {
        $one = $this->getDataGenerator()->create_cohort();
        $two = $this->getDataGenerator()->create_cohort();
        $notice = $this->notice(
            ['filter_category' => [(int) $this->course->category]],
            ['cohorts' => $one->id . ',' . $two->id]
        );
        $this->setUser($this->site_author());

        $fields = $this->open($notice);
        $this->assertSame([], preg_grep('/^removeunoffered_/', array_keys($fields)), 'no removal is offered');
        $this->assertEqualsCanonicalizing([$one->id, $two->id], $fields['cohorts']);

        $this->assertNull($this->save($notice, ['cohorts' => [$two->id]] + $fields));
        $this->assertSame([(int) $two->id], $this->stored($notice, 'cohorts'));

        $this->assertNull($this->save($notice, ['cohorts' => [$one->id, $two->id]] + $this->open($notice)));
        $this->assertEqualsCanonicalizing([(int) $one->id, (int) $two->id], $this->stored($notice, 'cohorts'));

        $empty = ['cohorts' => '_qf__force_multiselect_submission', 'filter_category' => '_qf__force_multiselect_submission'];
        $this->assertNull($this->save($notice, $empty + $this->open($notice)));
        $this->assertSame([], $this->stored($notice, 'cohorts'));
        $this->assertSame([], $this->stored($notice, 'filter_category'));
        $this->assertSame(1, $this->served());
    }

    /**
     * A ticked removal takes the unavailable values of its own field and nothing else.
     */
    public function test_a_removal_takes_only_what_could_not_be_offered(): void {
        $visible = $this->getDataGenerator()->create_cohort();
        $hidden = $this->category_cohort();
        $notice = $this->notice(['filter_theme' => ['boost', 'retired']], ['cohorts' => $visible->id . ',' . $hidden->id]);
        $this->setUser($this->site_author());
        $row = $this->row($notice);

        $fields = $this->open($notice);
        $this->assertSame([(string) $visible->id], $fields['cohorts'], 'only what the author may see is selected');

        // One of the two confirmed: the other still refuses, and the confirmed one is not taken either.
        $html = $this->save($notice, ['removeunoffered_cohorts' => '1'] + $fields);
        $this->assertNotNull($html);
        $this->assertSame(['filter_theme'], array_keys($this->errors($html)));
        $this->assertEquals($row, $this->row($notice));
        $this->assertStringContainsString(get_string('scope:unoffered:remove:site', 'local_awareness'), $html);
        $this->assertStringNotContainsString(get_string('scope:unoffered:remove:everyone:site', 'local_awareness'), $html);

        $both = ['removeunoffered_cohorts' => '1', 'removeunoffered_filter_theme' => '1'];
        $this->assertNull($this->save($notice, $both + $fields));
        $this->assertSame([(int) $visible->id], $this->stored($notice, 'cohorts'));
        $this->assertSame(['boost'], $this->stored($notice, 'filter_theme'));

        // Posted by hand on a notice with nothing unavailable, it removes nothing.
        $this->assertNull($this->save($notice, $both + $this->open($notice)));
        $this->assertSame([(int) $visible->id], $this->stored($notice, 'cohorts'));
        $this->assertSame(['boost'], $this->stored($notice, 'filter_theme'));
    }

    /**
     * Only a ticked box confirms: anything else a request may carry in its place is not a yes.
     */
    public function test_only_a_ticked_box_confirms(): void {
        $notice = $this->notice_naming_the_gone('filter_theme');
        $row = $this->row($notice);
        $data = ['id' => $notice->get('id'), 'title' => 'After', 'content' => '<p>Body</p>'];

        foreach ([0, '0', '', 'no', '2', ['1'], null] as $value) {
            $refused = false;
            try {
                helper::update_notice($notice, (object) ($data + ['removeunoffered_filter_theme' => $value]));
            } catch (\invalid_parameter_exception $e) {
                $refused = true;
            }
            $this->assertTrue($refused, 'must not confirm: ' . json_encode($value));
            $this->assertEquals($row, $this->row($notice));
        }

        helper::update_notice($notice, (object) ($data + ['removeunoffered_filter_theme' => '1']));
        $this->assertSame([], $this->stored($notice, 'filter_theme'));
    }

    /**
     * A cohort deleted while the form was open is not lost, although the author posts it.
     */
    public function test_a_value_lost_while_the_form_was_open_is_refused(): void {
        $cohort = $this->getDataGenerator()->create_cohort();
        $notice = $this->notice([], ['cohorts' => (string) $cohort->id]);
        $fields = $this->open($notice);
        $this->assertSame([(string) $cohort->id], $fields['cohorts'], 'the form opened with the cohort selected');

        cohort_delete_cohort($cohort);
        $row = $this->row($notice);
        $html = $this->save($notice, $fields);

        $this->assertNotNull($html);
        $this->assertSame(['cohorts' => get_string('scope:unoffered', 'local_awareness')], $this->errors($html));
        $this->assertEquals($row, $this->row($notice));

        // The refused page carries the removal, and posting it ticked saves.
        $again = $this->fields($html);
        $this->assertSame('0', $again['removeunoffered_cohorts'] ?? null);
        $this->assertNull($this->save($notice, ['removeunoffered_cohorts' => '1'] + $again));
        $this->assertSame([], $this->stored($notice, 'cohorts'));
    }

    /**
     * A cohort the author came to see while the form was open is not lost either.
     *
     * The form never showed it, so its absence from the post is not the author's choice, ticked or
     * not; the page goes on refusing until the notice is opened again, where the cohort is selected.
     */
    public function test_a_value_that_became_visible_while_the_form_was_open_is_refused(): void {
        $cohort = $this->category_cohort();
        $notice = $this->notice([], ['cohorts' => (string) $cohort->id]);
        $author = $this->site_author();
        $this->setUser($author);
        $fields = $this->open($notice);
        $this->assertSame('0', $fields['removeunoffered_cohorts'] ?? null);

        $this->let_list($author, $cohort);
        reload_all_capabilities();
        $this->assertArrayHasKey((int) $cohort->id, author_scope::site()->cohort_options(), 'precondition: offered by now');
        $row = $this->row($notice);

        foreach (['0', '1'] as $ticked) {
            $html = $this->save($notice, ['removeunoffered_cohorts' => $ticked] + $fields);
            $this->assertNotNull($html, 'the save must be refused');
            $this->assertSame(['cohorts' => get_string('scope:unoffered:changed', 'local_awareness')], $this->errors($html));
            $this->assertNotNull($this->save($notice, $this->fields($html)), 'the refused page is refused again');
            $this->assertEquals($row, $this->row($notice));
        }

        $fields = $this->open($notice);
        $this->assertArrayNotHasKey('removeunoffered_cohorts', $fields);
        $this->assertNull($this->save($notice, ['title' => 'After'] + $fields));
        $this->assertSame('After', $this->row($notice)['title']);
        $this->assertSame([(int) $cohort->id], $this->stored($notice, 'cohorts'));
    }

    /**
     * The rule compared is the one stored when the save happens, not the one the caller loaded.
     */
    public function test_the_save_reads_the_stored_rule_again(): void {
        global $DB;

        $cohort = $this->category_cohort();
        $notice = $this->notice([]);
        $data = ['id' => $notice->get('id'), 'title' => 'After', 'content' => '<p>Body</p>'];
        $this->assertSame([], $notice->get('cohorts'), 'precondition: loaded with no rule');

        // Another author aims the notice at the cohort meanwhile.
        $DB->set_field('local_awareness', 'cohorts', (string) $cohort->id, ['id' => $notice->get('id')]);
        $this->setUser($this->site_author());
        $row = $this->row($notice);

        $refused = false;
        try {
            helper::update_notice($notice, (object) $data);
        } catch (\invalid_parameter_exception $e) {
            $refused = true;
        }
        $this->assertTrue($refused, 'the save must be refused');
        $this->assertEquals($row, $this->row($notice));

        $DB->set_field('local_awareness', 'cohorts', '', ['id' => $notice->get('id')]);
        helper::update_notice($notice, (object) $data);
        $this->assertSame('After', $this->row($notice)['title'], 'with no such rule stored, the same call saves');
    }

    /**
     * A save waits for another save of the same notice, and gives its turn back however it ends.
     *
     * The table's lock factory, because the database's own advisory locks admit the connection that
     * already holds them, which here is the only one there is.
     */
    public function test_two_saves_of_a_notice_do_not_overlap(): void {
        global $CFG;

        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        $notice = $this->notice_naming_the_gone('filter_theme');
        $row = $this->row($notice);
        $data = ['id' => $notice->get('id'), 'title' => 'After', 'content' => '<p>Body</p>'];
        $confirmed = $data + ['removeunoffered_filter_theme' => 1];
        $errorcode = static function (array $data) use ($notice): ?string {
            try {
                helper::update_notice($notice, (object) $data);
            } catch (\moodle_exception $e) {
                return $e->errorcode;
            }

            return null;
        };

        $other = \core\lock\lock_config::get_lock_factory('local_awareness_notice')
            ->get_lock('notice' . (int) $notice->get('id'), 0);
        $this->assertNotFalse($other, 'precondition: another save holds the notice');
        $this->assertSame('locktimeout', $errorcode($confirmed));
        $this->assertEquals($row, $this->row($notice));
        $other->release();

        $this->assertSame('invalidparameter', $errorcode($data), 'refused for its rule');
        $this->assertNull($errorcode($confirmed), 'a refused save left the lock free');
        $this->assertNull($errorcode($confirmed), 'and so did one that saved');
    }

    /**
     * A stored value the plugin cannot read is a rule nobody meets, not an absent rule.
     *
     * An empty picker used to store its own marker as a value, which delivery reads as a role
     * nobody holds. Saving must not turn that into no rule at all.
     */
    public function test_a_value_that_cannot_be_read_is_not_lost_on_save(): void {
        $notice = $this->notice(['filter_role' => ['_qf__force_multiselect_submission']]);

        $this->assert_refused($notice, 'filter_role', 'filter_role');

        $this->save_confirmed($notice, 'filter_role');
        $this->assertSame([], $this->stored($notice, 'filter_role'));
        $this->assertSame(1, $this->served());
    }

    /**
     * Switching a notice off and on and asking everyone again keep the rule, and ask nothing.
     */
    public function test_the_actions_that_do_not_rewrite_the_rule_keep_it(): void {
        $cohort = $this->category_cohort();
        $notice = $this->notice(['filter_theme' => ['retired']], ['cohorts' => (string) $cohort->id]);
        $this->setUser($this->site_author());

        helper::disable_notice($notice);
        $this->assertSame(0, (int) $this->row($notice)['enabled']);
        helper::enable_notice($notice);
        $this->assertSame(1, (int) $this->row($notice)['enabled']);
        helper::reset_notice($notice);

        $this->assertSame([(int) $cohort->id], $this->stored($notice, 'cohorts'));
        $this->assertSame(['retired'], $this->stored($notice, 'filter_theme'));
        $this->assertSame(0, $this->served());
    }

    /**
     * Every rule an author submits is compared, but for the ones the scope writes or leaves alone.
     *
     * Read from the scope's own table, so a rule added there without an answer here fails.
     */
    public function test_every_rule_of_the_scope_is_compared(): void {
        $expected = [];
        foreach (author_scope::RULES as $field => $rules) {
            if (array_diff($rules, [author_scope::RULE_FORCE, author_scope::RULE_LEAVE]) !== []) {
                $expected[] = $field;
            }
        }
        // A choice between four fixed contexts, which modifies the role rule: it names nothing that can go away.
        $expected = array_diff($expected, ['filter_role_context']);
        $this->assertNotEmpty($expected);

        $this->assertEqualsCanonicalizing($expected, unoffered_values::FIELDS);
        foreach (unoffered_values::FIELDS as $field) {
            $this->assertSame([], author_scope::site()->offered($field, []), "the scope answers for {$field}");
        }
    }

    /**
     * Editing a notice of another year keeps its dates.
     *
     * A year the date fields do not list is posted as the first one they do, so the start moved to this
     * year, in silence, or the save was refused for dates the author had not touched.
     */
    public function test_the_dates_of_a_notice_of_another_year_are_kept(): void {
        $now = time();
        $this->setAdminUser();
        $cases = [
            'started two years ago, still open' => [strtotime('-2 years', $now), strtotime('+1 month', $now)],
            'ended two years ago' => [strtotime('-3 years', $now), strtotime('-2 years', $now)],
            'ends beyond the ten years offered' => [strtotime('-2 years', $now), strtotime('+12 years', $now)],
        ];
        foreach ($cases as $label => [$start, $end]) {
            // The fields hold no seconds.
            [$start, $end] = [$start - $start % MINSECS, $end - $end % MINSECS];
            $notice = $this->notice([], ['timestart' => $start, 'timeend' => $end]);

            $fields = $this->open($notice);
            $refused = $this->save($notice, ['title' => 'After'] + $fields);

            $this->assertNull($refused, "{$label}: " . ($refused === null ? '' : json_encode($this->errors($refused))));
            $row = $this->row($notice);
            $this->assertSame('After', $row['title'], "{$label}, the control: the save was stored");
            $this->assertSame([$start, $end], [(int) $row['timestart'], (int) $row['timeend']], $label);
        }
    }
}
