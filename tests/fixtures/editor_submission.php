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
use local_awareness\local\notice_save;
use local_awareness\persistent\awareness;

/**
 * The notice editor as a person uses it: opened, changed and posted, with what core's form makes of it.
 *
 * A save tested with data put together by hand is tested with data the page never sends. Core's form
 * drops the content's draft area, adds the persistent's id and names the rows its own way; a test that
 * reaches helper::create_new_notice() or helper::update_notice() through here gets all of it.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait editor_submission {
    /** @var string A picture of one pixel. */
    private static string $pixel = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ'
        . 'AAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    /**
     * Open the editor, and read from its page every field a person finds in it.
     *
     * @param awareness|null $notice The notice to edit, or null for a new one.
     * @param author_scope|null $scope The scope; the notice's own, or the site, when not given.
     * @return array Field name => value.
     */
    protected function open_editor(?awareness $notice = null, ?author_scope $scope = null): array {
        global $PAGE;

        [$_GET, $_POST, $_REQUEST] = [[], [], []];
        $PAGE->set_url('/local/awareness/editnotice.php');
        $id = $notice ? (int) $notice->get('id') : 0;
        $form = new notice_form(null, $this->editor_customdata($notice, $scope));
        // As editnotice.php opens it.
        [$cover] = notice_save::open_area('bgimage', 0, $id);
        $form->set_data(['bgimage' => $cover]);

        return $this->fields_of($form->render());
    }

    /**
     * Post the editor as a browser does, and return what the page hands to the save.
     *
     * @param array $fields The fields, as {@see self::open_editor()} gives them, changed.
     * @param awareness|null $notice The notice edited, or null for a new one.
     * @param author_scope|null $scope The scope; the notice's own, or the site, when not given.
     * @return \stdClass
     */
    protected function post_editor(array $fields, ?awareness $notice = null, ?author_scope $scope = null): \stdClass {
        notice_form::mock_submit($this->enabled_fields($fields, $notice, $scope));
        // The draft areas are read from the request itself.
        $_REQUEST = $_POST;
        $form = new notice_form(null, $this->editor_customdata($notice, $scope));
        $data = $form->get_data();
        $mform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
        $this->assertNotNull($data, 'the form refused it: ' . json_encode(array_map('strval', $mform->_errors)));
        if (!empty($data->perpetual)) {
            // As editnotice.php reads the choice.
            $data->timestart = 0;
            $data->timeend = 0;
        }

        return $data;
    }

    /**
     * Press a button of the editor that saves nothing, such as the Delete of a slide's row.
     *
     * @param string $button The button's name, as in slide_delete[0].
     * @param array $fields The fields of the page it is on.
     * @param awareness|null $notice The notice edited, or null for a new one.
     * @param author_scope|null $scope The scope; the notice's own, or the site, when not given.
     * @return array Every field of the page that comes back.
     */
    protected function press_button(
        string $button,
        array $fields,
        ?awareness $notice = null,
        ?author_scope $scope = null
    ): array {
        parse_str(rawurlencode($button) . '=Pressed', $press);
        notice_form::mock_submit(array_replace_recursive($this->enabled_fields($fields, $notice, $scope), $press));
        $_REQUEST = $_POST;
        $form = new notice_form(null, $this->editor_customdata($notice, $scope));
        $mform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
        $this->assertContains($button, $mform->_noSubmitButtons, "{$button} would save the form");

        return $this->fields_of($form->render());
    }

    /**
     * The fields a browser posts of those in the page: the ones the form's own hideIf() rules leave enabled.
     *
     * Core's form.js disables what it hides, and a disabled field is not posted. The rules are read from the
     * form and applied to the values in it, as form.js does, those of disabled fields included.
     *
     * @param array $fields Every field in the page.
     * @param awareness|null $notice The notice edited, or null for a new one.
     * @param author_scope|null $scope The scope; the notice's own, or the site, when not given.
     * @return array
     */
    protected function enabled_fields(array $fields, ?awareness $notice = null, ?author_scope $scope = null): array {
        global $PAGE;

        $PAGE->set_url('/local/awareness/editnotice.php');
        // Submitted, so that the form has the rows the page has.
        notice_form::mock_submit($fields);
        $_REQUEST = $_POST;
        $form = new notice_form(null, $this->editor_customdata($notice, $scope));
        $mform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);

        $disabled = [];
        foreach ($mform->getLockOptionObject()[1] as $on => $conditions) {
            $value = self::field($fields, $on);
            foreach ($conditions as $condition => $values) {
                foreach ($values as $wanted => $kinds) {
                    $locks = match ((string) $condition) {
                        'eq' => $value !== null && in_array((string) $value, explode('|', (string) $wanted), true),
                        'neq' => $value !== null && !in_array((string) $value, explode('|', (string) $wanted), true),
                        'checked' => !empty($value),
                        'notchecked' => empty($value),
                    };
                    if ($locks) {
                        $disabled = array_merge($disabled, ...array_values($kinds));
                    }
                }
            }
        }
        foreach ($disabled as $name) {
            $keys = explode('[', str_replace(']', '', $name));
            if (count($keys) === 1) {
                unset($fields[$keys[0]]);
            } else {
                unset($fields[$keys[0]][$keys[1]]);
            }
        }

        return $fields;
    }

    /**
     * The value of a field by the name it has in the page.
     *
     * @param array $fields The fields.
     * @param string $name The name, as in title or slide_media[1].
     * @return mixed Null when there is none.
     */
    private static function field(array $fields, string $name): mixed {
        $keys = explode('[', str_replace(']', '', $name));

        return count($keys) === 1 ? ($fields[$keys[0]] ?? null) : ($fields[$keys[0]][$keys[1]] ?? null);
    }

    /**
     * Every field of the editor's form in a page, hidden ones included.
     *
     * @param string $html The page.
     * @return array Field name => value, without its buttons.
     */
    protected function fields_of(string $html): array {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);
        $form = $xpath->query('//form[contains(concat(" ", @class, " "), " mform ")]')->item(0);
        $this->assertNotNull($form, 'the page has no editor form');

        $pairs = [];
        foreach ($xpath->query('.//input[@name] | .//textarea[@name] | .//select[@name]', $form) as $field) {
            $name = $field->getAttribute('name');
            $type = $field->nodeName === 'input' ? strtolower($field->getAttribute('type')) : $field->nodeName;
            if (in_array($type, ['submit', 'button', 'image', 'file', 'reset'], true)) {
                continue;
            }
            if (in_array($type, ['checkbox', 'radio'], true) && !$field->hasAttribute('checked')) {
                continue;
            }
            if ($type !== 'select') {
                $pairs[] = [$name, $type === 'textarea' ? $field->textContent : $field->getAttribute('value')];
                continue;
            }
            $options = $xpath->query('.//option[@selected]', $field);
            if ($options->length === 0 && !$field->hasAttribute('multiple')) {
                $options = $xpath->query('(.//option)[1]', $field);
            }
            foreach ($options as $option) {
                $pairs[] = [$name, $option->getAttribute('value')];
            }
        }
        parse_str(implode('&', array_map(
            static fn(array $pair): string => rawurlencode($pair[0]) . '=' . rawurlencode($pair[1]),
            $pairs
        )), $fields);

        return $fields;
    }

    /**
     * Make a draft area of the current user hold exactly these files, as a person would leave it.
     *
     * A file that is there with the same content is left alone; one with another content is taken out and
     * uploaded again under its name. Each is a real picture, which the pickers measure, with its text
     * after it ({@see self::text_of()}).
     *
     * @param int $draftid The draft area.
     * @param array $files Path => text; a path with no folder is in the root one.
     */
    protected function fill_draft(int $draftid, array $files): void {
        global $USER;

        $fs = get_file_storage();
        $contextid = \context_user::instance($USER->id)->id;
        foreach ($fs->get_area_files($contextid, 'user', 'draft', $draftid, 'id', false) as $file) {
            $path = ltrim($file->get_filepath() . $file->get_filename(), '/');
            if (isset($files[$path]) && self::text_of($file) === $files[$path]) {
                unset($files[$path]);
            } else {
                $file->delete();
            }
        }
        foreach ($files as $path => $content) {
            $folder = trim(dirname($path), './');
            $fs->create_file_from_string([
                'contextid' => $contextid,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => $folder === '' ? '/' : "/{$folder}/",
                'filename' => basename($path),
            ], base64_decode(self::$pixel) . $content);
        }
    }

    /**
     * What tells one picture of these tests from another.
     *
     * @param \stored_file $file A file {@see self::fill_draft()} made, or a copy of one.
     * @return string
     */
    protected static function text_of(\stored_file $file): string {
        return substr($file->get_content(), strlen(base64_decode(self::$pixel)));
    }

    /**
     * The names in a draft area of the current user.
     *
     * @param int $draftid The draft area.
     * @return string[] Sorted.
     */
    protected function draft_names(int $draftid): array {
        global $USER;

        $contextid = \context_user::instance($USER->id)->id;
        $files = get_file_storage()->get_area_files($contextid, 'user', 'draft', $draftid, 'id', false);
        $names = array_values(array_map(static fn(\stored_file $file): string => $file->get_filename(), $files));
        sort($names);

        return $names;
    }

    /**
     * What editnotice.php builds the form with.
     *
     * @param awareness|null $notice The notice, or null for a new one.
     * @param author_scope|null $scope The scope, when it is not the notice's own.
     * @return array
     */
    private function editor_customdata(?awareness $notice, ?author_scope $scope): array {
        return [
            'persistent' => $notice,
            'id' => $notice ? (int) $notice->get('id') : 0,
            'scope' => $scope ?? ($notice ? author_scope::of($notice) : author_scope::site()),
        ];
    }
}
