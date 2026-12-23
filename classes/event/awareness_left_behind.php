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

namespace local_awareness\event;

/**
 * A course was deleted and one of its notices could not be.
 *
 * Logged for an administrator: the notice is shown to nobody any more, and only a site manager can still
 * delete it, from the site's list.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *
 *      - int courseid: the course that was deleted.
 *      - string reason: what stopped the deletion.
 * }
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class awareness_left_behind extends \core\event\base {
    /**
     * Init.
     */
    #[\Override]
    protected function init() {
        $this->data['objecttable'] = 'local_awareness';
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Gets description.
     *
     * @return string
     */
    #[\Override]
    public function get_description() {
        return "The notice with id '$this->objectid' was not deleted with its course, which had the id "
            . "'{$this->other['courseid']}': {$this->other['reason']}. Delete it from the site's list of notices.";
    }

    /**
     * Gets name.
     *
     * @return \lang_string|string
     */
    #[\Override]
    public static function get_name() {
        return get_string('event:leftbehind', 'local_awareness');
    }

    /**
     * Gets URL: the site's list, because the course's went with it.
     *
     * @return \moodle_url
     */
    #[\Override]
    public function get_url() {
        return new \moodle_url('/local/awareness/managenotice.php');
    }

    /**
     * Refuse an event that does not say which course went and why the notice stayed.
     *
     * @return void
     * @throws \coding_exception
     */
    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['courseid'], $this->other['reason'])) {
            throw new \coding_exception('The \'courseid\' and \'reason\' values must be set in other.');
        }
    }

    /**
     * No mapping: the event is logged in the system context, which no course restore reads.
     *
     * @return bool
     */
    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
