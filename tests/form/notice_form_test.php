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

namespace local_awareness\form;

use local_awareness\helper;
use local_awareness\local\author_scope;
use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the notice editing form.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\form\notice_form::class)]
final class notice_form_test extends \advanced_testcase {
    /**
     * Create a notice carrying one file in its content file area.
     *
     * @return array{0: awareness, 1: string} The notice and the stored file name.
     */
    private function create_notice_with_embedded_file(): array {
        $notice = new awareness(0, (object) [
            'title' => 'Policy update',
            'content' => '<p>See the diagram below.</p>',
        ]);
        $notice->create();

        get_file_storage()->create_file_from_string(
            [
                'contextid' => \context_system::instance()->id,
                'component' => 'local_awareness',
                'filearea' => 'content',
                'itemid' => $notice->get('id'),
                'filepath' => '/',
                'filename' => 'diagram.png',
            ],
            'not really a png'
        );

        return [$notice, 'diagram.png'];
    }

    /**
     * The option texts of one named select in the rendered form.
     *
     * Scoped to the element rather than matched across the whole page on purpose: a bare
     * str_contains() over the rendered form matches the wanted text anywhere downstream — including
     * a legitimate occurrence in a different element — and so passes while the select under test is
     * wrong.
     *
     * @param string $html The rendered form.
     * @param string $name The select's name attribute.
     * @return array The option texts, in document order.
     */
    private function option_texts(string $html, string $name): array {
        $matched = preg_match('/<select[^>]*name="' . preg_quote($name, '/') . '\[?\]?"[^>]*>(.*?)<\/select>/s', $html, $m);
        $this->assertSame(1, $matched, "the form rendered no select named {$name}");

        preg_match_all('/<option[^>]*>(.*?)<\/option>/s', $m[1], $options);
        return array_map('trim', $options[1]);
    }

    /**
     * Read the form's default data, which is protected.
     *
     * @param notice_form $form Form instance.
     * @return \stdClass
     */
    private function default_data(notice_form $form): \stdClass {
        $method = new \ReflectionMethod($form, 'get_default_data');
        $method->setAccessible(true);
        return $method->invoke($form);
    }

    /**
     * Editing a notice must hand the editor a draft area holding the notice's own files.
     *
     * Without an itemid, MoodleQuickForm_editor mints an empty draft area and the save path
     * syncs that empty area over local_awareness/content/<noticeid>, deleting every embedded
     * file. Asserting the draft is populated is what catches a regression: an itemid alone
     * would still be present if the area were prepared from item 0 again.
     */
    public function test_editing_a_notice_loads_its_files_into_the_content_draft_area(): void {
        global $USER;

        $this->resetAfterTest();
        $this->setAdminUser();

        [$notice, $filename] = $this->create_notice_with_embedded_file();

        $form = new notice_form(null, ['persistent' => $notice, 'id' => $notice->get('id')]);
        $data = $this->default_data($form);

        $this->assertIsArray($data->content);
        $this->assertArrayHasKey('itemid', $data->content);
        $draftitemid = (int) $data->content['itemid'];
        $this->assertGreaterThan(0, $draftitemid);

        $draftfiles = get_file_storage()->get_area_files(
            \context_user::instance((int) $USER->id)->id,
            'user',
            'draft',
            $draftitemid,
            'filename',
            false
        );

        $names = array_map(static function (\stored_file $file): string {
            return $file->get_filename();
        }, $draftfiles);
        $this->assertContains($filename, array_values($names));
    }

    /**
     * Creating a notice must start from an empty draft area.
     *
     * The control for the test above: it proves the population comes from the notice's own
     * item id rather than from every file the plugin holds.
     */
    public function test_creating_a_notice_starts_from_an_empty_content_draft_area(): void {
        global $USER;

        $this->resetAfterTest();
        $this->setAdminUser();

        $this->create_notice_with_embedded_file();

        $form = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $data = $this->default_data($form);

        $draftitemid = (int) $data->content['itemid'];
        $this->assertGreaterThan(0, $draftitemid);

        $draftfiles = get_file_storage()->get_area_files(
            \context_user::instance((int) $USER->id)->id,
            'user',
            'draft',
            $draftitemid,
            'filename',
            false
        );

        $this->assertEmpty($draftfiles);
    }

    /**
     * Editing a notice shows the insistence level it actually has.
     *
     * The level is derived from reqack and outsideclick, so the form has to load it on the way in
     * as well as map it back on save. A form that offered "Informational" for a Blocking notice
     * would demote it the moment the author saved any other change, such as a title fix.
     *
     * The three rows are each other's controls: a mapping stuck on any single value satisfies one
     * of them and fails the other two.
     *
     * @return void
     */
    public function test_editing_a_notice_offers_the_level_it_actually_has(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $cases = [
            [0, 1, awareness::INSISTENCE_INFORMATIONAL],
            [0, 0, awareness::INSISTENCE_BLOCKING],
            [1, 0, awareness::INSISTENCE_ACKNOWLEDGE],
        ];

        foreach ($cases as [$reqack, $outsideclick, $expected]) {
            $notice = new awareness(0, (object) [
                'title' => 'Level ' . $expected,
                'content' => '<p>Body</p>',
                'enabled' => 1,
                'reqack' => $reqack,
                'outsideclick' => $outsideclick,
            ]);
            $notice->create();

            $form = new notice_form(null, ['persistent' => $notice, 'id' => $notice->get('id')]);
            $data = $this->default_data($form);

            $this->assertSame(
                $expected,
                $data->insistence,
                "a notice stored as reqack={$reqack}, outsideclick={$outsideclick} must open at level {$expected}"
            );
        }
    }

    /**
     * Every field with a help string offers the help button on its own row.
     *
     * A help string with no addHelpButton() call is translated and maintained but never shown, and
     * no linter reports it. Driven from the language pack rather than a hand-kept list, so a help
     * string added later without its button fails this test. A field's help is keyed
     * notice:<field>_help, or <field>_help for the audience and page filters, and both are read.
     *
     * The help text is looked for inside the field's own row (fitem_id_<name>, or fgroup_id_<name>
     * for a group), because a search of the whole page is satisfied by the same sentence on another
     * field or in a section description.
     */
    public function test_every_field_with_a_help_string_has_its_help_button(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        /*
         * Rendering the form reaches MoodleQuickForm_editor, which asks TinyMCE for its plugin
         * configuration, and tiny_autosave reads $PAGE->url. Without a URL that emits a
         * debugging() call, and an unasserted debugging() fails the test.
         */
        $PAGE->set_url(new \moodle_url('/local/awareness/editnotice.php'));

        $form = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $html = $form->render();

        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        $strings = get_string_manager()->load_component_strings('local_awareness', 'en');
        $plain = static function (string $text): string {
            return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8')));
        };

        $missing = [];
        $checked = [];
        foreach (array_keys($strings) as $key) {
            if (!str_ends_with($key, '_help')) {
                continue;
            }
            $element = substr($key, 0, -strlen('_help'));
            if (str_starts_with($element, 'notice:')) {
                $element = substr($element, strlen('notice:'));
            }

            // Only fields the form renders are checked.
            if (!str_contains($html, 'name="' . $element . '"')) {
                continue;
            }
            $checked[] = $element;

            /*
             * A group (a duration is one) has no input of that name: its row carries it as
             * data-groupname and its inputs are <name>[...], so the row is found by its id first.
             * Otherwise the row is the nearest ancestor carrying a row id: a grouped radio's own
             * label also carries the fitem class, but no id, and the group's help sits on its row.
             */
            $rows = $xpath->query('//*[@id="fitem_id_' . $element . '" or @id="fgroup_id_' . $element . '"]');
            if ($rows->length === 0) {
                $rows = $xpath->query('//*[@name="' . $element . '"]/ancestor::*'
                    . '[starts-with(@id, "fitem_id_") or starts-with(@id, "fgroup_id_")][1]');
            }
            $this->assertGreaterThan(0, $rows->length, "the rendered field {$element} sits in no form row");

            /*
             * Core's help_icon template carries no field identifier: it puts the formatted help into
             * the popover's data-content attribute (data-bs-content on 5.x), so that is what is read.
             */
            $needle = $plain(shorten_text(strip_tags($strings[$key]), 40, true, ''));
            $found = false;
            foreach ($xpath->query('.//*[@data-content or @data-bs-content]', $rows->item(0)) as $icon) {
                $text = $icon->getAttribute('data-bs-content') ?: $icon->getAttribute('data-content');
                if ($needle !== '' && str_contains($plain($text), $needle)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $missing[] = $element;
            }
        }

        $this->assertSame([], $missing, 'these fields define a help string but never show it on their own row: '
            . implode(', ', $missing));

        /*
         * The loop must have examined some fields, perpetual and a grouped one among them;
         * otherwise a rename would leave the assertion above passing over an empty set.
         */
        $this->assertNotEmpty($checked, 'no rendered field carried a help string — the scan is broken');
        $this->assertContains(
            'perpetual',
            $checked,
            'the field this test was written for must be among those examined'
        );
        $this->assertContains('template', $checked, 'a grouped field must be among those examined');
        $this->assertContains('filter_role_context', $checked, 'a filter keyed without notice: must be among those examined');
    }

    /**
     * Admin-set names reach the pickers in the escaped spelling.
     *
     * Both option lists are rendered by core's element-autocomplete.mustache, which emits every
     * option text through a triple stash, and lib/form/select.php passes the text through
     * untouched. The pre-loaded options must match what the search_courses web service returns
     * ({@see notice_form::course_label()}).
     *
     * A bare ampersand is the fixture because tag-shaped input is stripped identically in both
     * spellings and would prove nothing.
     */
    public function test_admin_set_names_reach_the_pickers_escaped(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url(new \moodle_url('/local/awareness/editnotice.php'));

        $category = $this->getDataGenerator()->create_category(['name' => 'Science & Tech']);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Physics & Chemistry']);

        $notice = new awareness(0, (object) [
            'title' => 'Policy update',
            'content' => '<p>Read the policy.</p>',
            'reqcourse' => $course->id,
        ]);
        $notice->create();

        $form = new notice_form(null, ['persistent' => $notice, 'id' => $notice->get('id')]);
        $html = $form->render();

        $categories = $this->option_texts($html, 'filter_category');
        $courses = $this->option_texts($html, 'reqcourse');

        // Non-vacuity: the scan found the options at all, so the assertions below can fail.
        $this->assertNotEmpty($categories);
        $this->assertNotEmpty($courses);

        $this->assertContains('Science &amp; Tech', $categories);
        $this->assertContains('Physics &amp; Chemistry', $courses);

        // Control: the unescaped spelling is not what was rendered.
        $this->assertNotContains('Science & Tech', $categories);
        $this->assertNotContains('Physics & Chemistry', $courses);

        // Precondition: the fixtures really do carry the character under test.
        $this->assertStringContainsString('&', $category->name);
        $this->assertStringContainsString('&', $course->fullname);
    }

    /**
     * The form refuses a course that no longer exists, on the field the author can see.
     *
     * \core\form\persistent::validation() is final, so the check lives in extra_validation(),
     * exercised here with the submitted-data shape the form hands it. The real course is the
     * control: no error for it, or the hook would refuse every course filter.
     */
    public function test_the_form_refuses_a_course_that_no_longer_exists(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 1000;
        $this->assertFalse($DB->record_exists('course', ['id' => $missing]));

        $form = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $method = new \ReflectionMethod($form, 'extra_validation');
        $method->setAccessible(true);
        $errors = [];

        // The default layout requires a text, so the payload carries one the way the form would.
        $body = ['content' => ['text' => '<p>Body</p>', 'format' => FORMAT_HTML]];
        $clean = $method->invokeArgs($form, [(object) (['filter_course' => [(int) $course->id]] + $body), [], &$errors]);
        $this->assertSame([], $clean);

        $refused = $method->invokeArgs(
            $form,
            [(object) (['filter_course' => [(int) $course->id, $missing]] + $body), [], &$errors]
        );
        $this->assertSame(
            ['filter_course' => get_string('scope:problem:filter_course', 'local_awareness')],
            $refused
        );
    }

    /**
     * Every field the site scope can report has a message, and a field without one fails loudly.
     *
     * Pinned against author_scope::RULES rather than a list of names, so a field added to the
     * scope without a message here fails instead of reaching an author as the wrong message.
     */
    public function test_every_field_the_scope_can_report_has_a_message(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $form = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $method = new \ReflectionMethod($form, 'problem_message');
        $method->setAccessible(true);

        foreach (array_keys(author_scope::RULES) as $field) {
            if (author_scope::site()->rule_for($field) !== author_scope::RULE_EXISTS) {
                continue;
            }
            $this->assertStringStartsNotWith('[[', $method->invoke(null, $field), "{$field} has no message");
        }

        $this->expectException(\coding_exception::class);
        $method->invoke(null, 'cohorts');
    }

    /**
     * A rule for a competency that no longer exists is left out of the page, and its loss is asked about.
     *
     * No picker shows a dead referent, and this field is a hidden JSON value, so a dead rule left in
     * it would travel in the page although nothing shows it. Leaving it out is not removing it: the
     * form carries the removal beside the field, and refuses the post it would itself send. The
     * surviving rule is the control for the first, and the removal ticked for the second. The
     * element's value is read after core has set the default data over it, which is the value the
     * page actually carries.
     */
    public function test_a_rule_for_a_deleted_competency_is_left_out_and_asked_about(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabled', 1, 'core_competency');

        $generator = $this->getDataGenerator()->get_plugin_generator('core_competency');
        $framework = $generator->create_framework();
        $kept = (int) $generator->create_competency(['competencyframeworkid' => $framework->get('id')])->get('id');
        $gone = (int) $generator->create_competency(['competencyframeworkid' => $framework->get('id')])->get('id');

        $notice = $this->getDataGenerator()->get_plugin_generator('local_awareness')->create_notice([
            'filtervalues' => json_encode(['filter_competency_rules' => [
                ['id' => $kept, 'proficient' => 1, 'name' => 'Kept'],
                ['id' => $gone, 'proficient' => 1, 'name' => 'Gone'],
            ]]),
        ]);
        $DB->delete_records('competency', ['id' => $gone]);

        $form = new notice_form(null, ['persistent' => $notice, 'id' => $notice->get('id')]);
        $property = new \ReflectionProperty(\moodleform::class, '_form');
        $property->setAccessible(true);
        $value = json_decode($property->getValue($form)->getElement('filter_competency_rules')->getValue(), true);

        $this->assertSame([$kept], array_column($value, 'id'));
        $this->assertTrue($property->getValue($form)->elementExists('removeunoffered_filter_competency_rules'));

        $validate = new \ReflectionMethod($form, 'extra_validation');
        $post = [
            'content' => ['text' => '<p>Body</p>', 'format' => FORMAT_HTML],
            'filter_competency_rules' => json_encode($value),
        ];
        $errors = [];
        $this->assertSame(
            ['filter_competency_label' => get_string('scope:unoffered', 'local_awareness')],
            $validate->invokeArgs($form, [(object) $post, [], &$errors])
        );
        $confirmed = $post + ['removeunoffered_filter_competency_rules' => '1'];
        $this->assertSame([], $validate->invokeArgs($form, [(object) $confirmed, [], &$errors]));
    }

    /**
     * A fresh course enrolling from the cohort named "Wired cohort", beside one named "Unwired cohort".
     *
     * @return \stdClass The course.
     */
    private function course_with_cohorts(): \stdClass {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $wired = $this->getDataGenerator()->create_cohort(['name' => 'Wired cohort']);
        $this->getDataGenerator()->create_cohort(['name' => 'Unwired cohort']);
        $studentroleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        enrol_get_plugin('cohort')->add_instance($course, ['customint1' => $wired->id, 'roleid' => $studentroleid]);

        return $course;
    }

    /**
     * Under a course scope the form offers only what the scope admits; under the site, everything.
     *
     * Read from the rendered page, the only place that answers "did the author see this", and with
     * the bracketed names the multi-selects emit. The site form in the same test is the control
     * for every absence: a field missing from both is a broken selector, not a scoped form.
     */
    public function test_the_form_under_a_course_scope_offers_only_what_the_scope_admits(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url(new \moodle_url('/local/awareness/editnotice.php'));
        $course = $this->course_with_cohorts();

        $site = (new notice_form(null, ['persistent' => null, 'id' => 0]))->render();
        $mine = (new notice_form(null, [
            'persistent' => null,
            'id' => 0,
            'scope' => author_scope::course((int) $course->id),
        ]))->render();

        // Forbidden and forced fields: rendered for the site, absent for the course.
        foreach (['filter_category[]', 'filter_theme[]', 'filter_format[]', 'filter_course[]', 'filter_role_context'] as $name) {
            $this->assertStringContainsString('name="' . $name . '"', $site, "the site form renders {$name}");
            $this->assertStringNotContainsString('name="' . $name . '"', $mine, "the course form must not render {$name}");
        }
        $this->assertStringContainsString(get_string('notice:scope:thiscourse', 'local_awareness'), $mine);
        $this->assertStringNotContainsString(get_string('notice:scope:thiscourse', 'local_awareness'), $site);

        // The required course: a search on the site, a two-way choice in the course.
        $this->assertSame(
            1,
            preg_match('/<select[^>]*name="reqcourse"[^>]*>(.*?)<\/select>/s', $mine, $select),
            'reqcourse is a select'
        );
        $this->assertSame(2, substr_count($select[1], '<option'), 'no course, or this course');
        $this->assertStringContainsString('value="' . $course->id . '"', $select[1]);

        // The cohorts: only the wired one is offered in the course; both on the site.
        $this->assertSame(1, preg_match('/<select[^>]*name="cohorts\[\]"[^>]*>(.*?)<\/select>/s', $mine, $cohorts));
        $this->assertStringContainsString('Wired cohort', $cohorts[1]);
        $this->assertStringNotContainsString('Unwired cohort', $cohorts[1]);
        $this->assertSame(1, preg_match('/<select[^>]*name="cohorts\[\]"[^>]*>(.*?)<\/select>/s', $site, $sitecohorts));
        $this->assertStringContainsString('Unwired cohort', $sitecohorts[1]);

        // The estimate beside them counts the groups in the course's editor, the only one that offers them.
        $this->assertStringContainsString('data-summary-key="groups"', $mine);
        $this->assertStringNotContainsString('data-summary-key="groups"', $site);

        // The competency picker is told its course.
        $this->assertStringContainsString('data-courseid="' . $course->id . '"', $mine);
        $this->assertStringContainsString('data-courseid="0"', $site);
    }

    /**
     * extra_validation() applies the form's own scope: a category is refused in a course and accepted at the site.
     *
     * The submission names a real category, so the refusal is the FORBID rule and not existence;
     * the site form accepting it in the same test is what proves the scope was read at all.
     */
    public function test_extra_validation_applies_the_form_s_scope(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $data = (object) [
            'filter_category' => [(int) $course->category],
            'content' => ['text' => '<p>Body</p>', 'format' => FORMAT_HTML],
        ];

        $site = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $method = new \ReflectionMethod($site, 'extra_validation');
        $method->setAccessible(true);
        $errors = [];
        $this->assertSame([], $method->invokeArgs($site, [$data, [], &$errors]), 'the site accepts a real category');

        $mine = new notice_form(null, ['persistent' => null, 'id' => 0, 'scope' => author_scope::course((int) $course->id)]);
        $this->assertSame(
            ['filter_category' => get_string('scope:problem:filter_category', 'local_awareness')],
            $method->invokeArgs($mine, [$data, [], &$errors]),
            'the course refuses it, with the field\'s own message'
        );
    }

    /**
     * Every field the course scope can report — forbidden or restricted — has a message too.
     */
    public function test_every_field_the_course_scope_can_report_has_a_message(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $form = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $method = new \ReflectionMethod($form, 'problem_message');
        $method->setAccessible(true);

        $course = $this->getDataGenerator()->create_course();
        $scope = author_scope::course((int) $course->id);
        $checked = 0;
        foreach (array_keys(author_scope::RULES) as $field) {
            $rule = $scope->rule_for($field);
            if ($rule !== author_scope::RULE_FORBID && $rule !== author_scope::RULE_RESTRICT) {
                continue;
            }
            if ($field === 'cohorts') {
                continue; // Narrowed silently, by design: no message, and the site test pins the exception.
            }
            $this->assertStringStartsNotWith('[[', $method->invoke(null, $field), "{$field} has no message");
            $checked++;
        }
        $this->assertGreaterThanOrEqual(5, $checked, 'the course scope forbids or restricts several fields');
    }

    /**
     * The audience estimate is rendered inside the audience section, not after the whole form.
     *
     * It answers that section's question, so it sits beside the rules it estimates. The assertion is
     * containment rather than order, because an order check would still pass with the panel in a
     * later section.
     */
    public function test_the_audience_estimate_sits_inside_the_audience_section(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/local/awareness/editnotice.php');

        $html = (new notice_form(null, ['persistent' => null, 'id' => 0]))->render();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $panels = $xpath->query('//*[@data-region="local-awareness-audience"]');
        $this->assertSame(1, $panels->length, 'the estimate panel is not in the form');

        $inside = $xpath->query('//*[@id="id_header_audience"]//*[@data-region="local-awareness-audience"]');
        $this->assertSame(1, $inside->length, 'the estimate is not inside the audience section');

        // Control: not inside the appearance section, where an order check alone would also pass.
        $this->assertSame(
            0,
            $xpath->query('//*[@id="id_header_appearance"]//*[@data-region="local-awareness-audience"]')->length
        );
    }

    /**
     * The sections are read in the order the author decides things.
     *
     * What it says, who gets it, where it shows, how it looks, when it runs. Nothing but the order
     * in which definition() adds the headers records this, so it is pinned here: an accidental
     * reordering should fail.
     *
     * The course form is the same list without the display restrictions, which a course notice
     * does not have: its page reach is written by the scope.
     */
    public function test_the_sections_come_in_the_order_the_author_decides_things(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/local/awareness/editnotice.php');
        $course = $this->getDataGenerator()->create_course();

        $headers = function (notice_form $form): array {
            preg_match_all('/id="id_header_([a-z]+)"/', $form->render(), $found);

            return array_values(array_filter($found[1], static function (string $name): bool {
                return !str_ends_with($name, 'container');
            }));
        };

        $this->assertSame(
            ['content', 'audience', 'filters', 'appearance', 'behavior'],
            $headers(new notice_form(null, ['persistent' => null, 'id' => 0]))
        );
        $this->assertSame(
            ['content', 'audience', 'appearance', 'behavior'],
            $headers(new notice_form(null, [
                'persistent' => null,
                'id' => 0,
                'scope' => author_scope::course((int) $course->id),
            ]))
        );
    }

    /**
     * Preview, Save and Cancel come after every field, in both scopes.
     *
     * Core wraps the sticky footer around the button group where the group is added, so a group
     * added before the last section puts the buttons ahead of that section's fields in the DOM: the
     * keyboard reaches Save before the schedule, and where the footer is not fixed the bar sits
     * between two sections. The behaviour section is the last one, and its fields are the control:
     * they exist, so the order check below has something to be out of order with.
     */
    public function test_the_buttons_come_after_every_field(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/local/awareness/editnotice.php');
        $course = $this->getDataGenerator()->create_course();

        $forms = [
            'site' => new notice_form(null, ['persistent' => null, 'id' => 0]),
            'course' => new notice_form(null, [
                'persistent' => null,
                'id' => 0,
                'scope' => author_scope::course((int) $course->id),
            ]),
        ];
        // The last section's header and fields, the last date field included.
        $behaviour = ['id="id_header_behavior"', 'name="enabled"', 'name="insistence"', 'name="perpetual"', 'name="timeend['];

        foreach ($forms as $label => $form) {
            $html = $form->render();

            $buttons = strpos($html, 'data-action="preview"');
            $this->assertNotFalse($buttons, "the {$label} form renders no Preview button");
            $this->assertNotFalse(strpos($html, 'name="submitbutton"'), "the {$label} form renders no Save button");

            foreach ($behaviour as $field) {
                $position = strrpos($html, $field);
                $this->assertNotFalse($position, "the {$label} form renders no {$field}");
                $this->assertLessThan($buttons, $position, "the {$label} form puts {$field} after its buttons");
            }
        }
    }

    /**
     * The values a form's group picker offers, or null when the form has no picker.
     *
     * @param notice_form $form The form.
     * @return int[]|null
     */
    private function offered_groups(notice_form $form): ?array {
        $property = new \ReflectionProperty(\moodleform::class, '_form');
        $property->setAccessible(true);
        $mform = $property->getValue($form);
        if (!$mform->elementExists('filter_groups')) {
            return null;
        }
        $values = [];
        foreach ($mform->getElement('filter_groups')->_options as $option) {
            $values[] = (int) $option['attr']['value'];
        }
        sort($values);

        return $values;
    }

    /**
     * The group picker offers exactly what the author may reach, and only while groups are in use.
     *
     * Separate groups: a teacher without accessallgroups is offered their own group, an editing
     * teacher every group. The course's group mode does not gate the field — only having groups to
     * offer does. The site form never has the picker.
     */
    public function test_the_group_picker_offers_the_author_s_reach(): void {
        global $DB;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $red = $generator->create_group(['courseid' => $course->id]);
        $blue = $generator->create_group(['courseid' => $course->id]);
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $editor = $generator->create_and_enrol($course, 'editingteacher');
        $generator->create_group_member(['groupid' => $red->id, 'userid' => $teacher->id]);
        $scope = author_scope::course((int) $course->id);
        $every = [(int) $red->id, (int) $blue->id];
        sort($every);

        $this->setUser($teacher);
        $form = new notice_form(null, ['persistent' => null, 'id' => 0, 'scope' => $scope]);
        $this->assertSame([(int) $red->id], $this->offered_groups($form));

        $this->setUser($editor);
        $form = new notice_form(null, ['persistent' => null, 'id' => 0, 'scope' => $scope]);
        $this->assertSame($every, $this->offered_groups($form));
        $site = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $this->assertNull($this->offered_groups($site), 'the site has no groups');

        /*
         * The mode governs how activities separate participants, and a course can hold groups with
         * the mode left at "No groups", core's default, so it must not hide the picker.
         */
        $DB->set_field('course', 'groupmode', NOGROUPS, ['id' => $course->id]);
        $form = new notice_form(null, ['persistent' => null, 'id' => 0, 'scope' => $scope]);
        $this->assertSame($every, $this->offered_groups($form), 'the group mode does not hide the picker');

        // What does decide it is having something to pick.
        $bare = $generator->create_course();
        $form = new notice_form(null, ['persistent' => null, 'id' => 0, 'scope' => author_scope::course((int) $bare->id)]);
        $this->assertNull($this->offered_groups($form), 'a course with no groups offers no picker');

        $notice = new awareness(0, (object) [
            'title' => 'Briefing',
            'content' => '<p>Body</p>',
            'courseid' => (int) $course->id,
            'filtervalues' => json_encode(['filter_groups' => [(int) $red->id]]),
        ]);
        $notice->create();
        $form = new notice_form(null, ['persistent' => $notice, 'id' => (int) $notice->get('id'), 'scope' => $scope]);
        $this->assertSame($every, $this->offered_groups($form), 'a notice naming groups keeps its picker');
    }

    /**
     * The competency picker is handed the course context, from which only 'parents' reaches a framework.
     *
     * Frameworks live at the system or a category context, never at a course, so a listing that
     * walked 'children' from the course context would be empty on every site. notice_form.js asks
     * for 'parents' when it has a course; this pins the pairing on the server side: the same seeded
     * framework is found from the course context one way and not the other.
     */
    public function test_the_picker_s_course_context_reaches_a_framework_only_through_its_parents(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url(new \moodle_url('/local/awareness/editnotice.php'));
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->get_plugin_generator('core_competency')->create_framework();

        $scope = author_scope::course((int) $course->id);
        $html = (new notice_form(null, ['persistent' => null, 'id' => 0, 'scope' => $scope]))->render();
        $context = \context_course::instance($course->id);
        $this->assertStringContainsString(
            'data-contextid="' . $context->id . '"',
            $html,
            'the picker is handed the course context'
        );

        $parents = \core_competency\api::list_frameworks('shortname', 'ASC', 0, 0, $context, 'parents', true);
        $children = \core_competency\api::list_frameworks('shortname', 'ASC', 0, 0, $context, 'children', true);
        $this->assertNotEmpty($parents, 'walking up from the course reaches the framework');
        $this->assertEmpty($children, 'walking down from the course reaches nothing, on any site');
    }

    /**
     * Two dates that no moment can satisfy are refused on the expiry, and only when they count.
     *
     * The equal case is refused too, because the window is open from the start up to, and not
     * including, the end. A perpetual notice posts the dates it hides, so they are not judged; a
     * date in order, or no date on one side, is accepted.
     */
    public function test_an_expiry_that_is_not_after_the_start_is_refused(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $now = time();
        $scopes = [
            'site' => author_scope::site(),
            'course' => author_scope::course((int) $this->getDataGenerator()->create_course()->id),
        ];
        $refused = ['timeend' => get_string('notice:expiry:notafterstart', 'local_awareness')];
        $cases = [
            'the end before the start' => [0, $now + DAYSECS, $now + HOURSECS, $refused],
            'the end at the start' => [0, $now + DAYSECS, $now + DAYSECS, $refused],
            'the end after the start' => [0, $now + DAYSECS, $now + DAYSECS + MINSECS, []],
            'no end' => [0, $now + DAYSECS, 0, []],
            'perpetual, whatever the hidden dates say' => [1, $now + DAYSECS, $now + HOURSECS, []],
        ];
        foreach ($scopes as $where => $scope) {
            $form = new notice_form(null, ['persistent' => null, 'id' => 0, 'scope' => $scope]);
            $method = new \ReflectionMethod($form, 'extra_validation');
            foreach ($cases as $label => [$perpetual, $timestart, $timeend, $expected]) {
                $errors = [];
                $data = (object) [
                    'content' => ['text' => '<p>Body</p>', 'format' => FORMAT_HTML],
                    'perpetual' => $perpetual,
                    'timestart' => $timestart,
                    'timeend' => $timeend,
                ];
                $this->assertSame($expected, $method->invokeArgs($form, [$data, [], &$errors]), "{$where}: {$label}");
            }
        }
    }

    /**
     * The category picker names where each category sits, so two of one name are told apart.
     *
     * A hidden category is still offered, and the options follow the category tree. The rule chip
     * of the audience panel spells the same name.
     */
    public function test_the_category_picker_shows_the_full_path(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url(new \moodle_url('/local/awareness/editnotice.php'));

        $generator = $this->getDataGenerator();
        $science = $generator->create_category(['name' => 'Science & Tech']);
        $arts = $generator->create_category(['name' => 'Arts', 'visible' => 0]);
        $inscience = $generator->create_category(['name' => 'Year 1', 'parent' => $science->id]);
        $inarts = $generator->create_category(['name' => 'Year 1', 'parent' => $arts->id]);

        $html = (new notice_form(null, ['persistent' => null, 'id' => 0]))->render();
        $options = $this->option_texts($html, 'filter_category');
        $expected = ['Science &amp; Tech', 'Science &amp; Tech / Year 1', 'Arts', 'Arts / Year 1'];
        $this->assertSame($expected, array_values(array_intersect($options, $expected)));
        $this->assertNotContains('Year 1', $options);

        $ids = [(int) $inscience->id, (int) $inarts->id];
        $this->assertSame(
            ['Science &amp; Tech / Year 1', 'Arts / Year 1'],
            array_values(array_intersect_key(helper::get_category_options(), array_flip($ids)))
        );
        $rules = \local_awareness\audience\rule_describer::describe('filter_category', $ids);
        $this->assertStringContainsString('Science & Tech / Year 1', $rules, 'the module escapes the chip');
        $this->assertStringNotContainsString('&amp;', $rules);
        $this->assertStringContainsString('Arts / Year 1', $rules);
    }

    /**
     * What the form does with a submission: the title it would save, and what it says on the title.
     *
     * @param string $title The title as typed.
     * @return array The title saved or null, its error or null, the value shown again, and every error of the form.
     */
    private function submit_title(string $title): array {
        global $PAGE;

        $PAGE->set_url('/local/awareness/editnotice.php');
        notice_form::mock_submit([
            'title' => $title,
            'content' => ['text' => '<p>Read it.</p>', 'format' => FORMAT_HTML, 'itemid' => file_get_unused_draft_itemid()],
            'template' => 'classic',
            'positiongroup' => ['position' => 'center'],
            'position' => 'center',
            'perpetual' => 1,
            'reqcourse' => 0,
        ]);
        $form = new notice_form(null, ['persistent' => null, 'id' => 0]);
        $data = $form->get_data();
        $mform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);

        return [
            $data === null ? null : $data->title,
            $mform->getElementError('title') ?: null,
            (string) $mform->getElement('title')->getValue(),
            array_map('strval', $mform->_errors),
        ];
    }

    /**
     * A title Moodle would cut short is refused with the reason, and shown again as it was typed.
     *
     * Everything from a "<" joined to the next character reads as a tag: cleaned on the way in, the
     * title lost its end, and the error, when there was one, was about the space left behind.
     *
     * @return void
     */
    public function test_a_title_that_would_lose_its_end_is_refused_with_the_reason(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $reason = get_string('notice:text:tag', 'local_awareness');

        foreach (['Labs with <5 places', 'Labs<5', 'Labs <b>today</b>'] as $title) {
            [$saved, $error, $shown] = $this->submit_title($title);
            $this->assertNull($saved, "{$title} was saved");
            $this->assertSame($reason, $error);
            $this->assertSame($title, $shown, 'the author lost what they typed');
        }

        // The controls: the way out the message gives, a multilang title, and spaces nobody sees.
        $multilang = '<span lang="en" class="multilang">Labs</span><span lang="pt_br" class="multilang">Aulas</span>';
        foreach (['Labs with < 5 places', 'R&D > 5', $multilang] as $title) {
            [$saved, $error, , $errors] = $this->submit_title($title);
            $this->assertNull($error, $title);
            $this->assertSame($title, $saved, json_encode($errors));
        }
        $this->assertSame('Labs', $this->submit_title(' Labs ')[0], 'a space at the end refused the save');

        [$saved, $error] = $this->submit_title('   ');
        $this->assertNull($saved, 'a notice with no title was saved');
        $this->assertSame(get_string('required'), $error);
    }
}
