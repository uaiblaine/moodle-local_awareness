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
 * Notice disabled event
 *
 * @package    local_awareness
 * @copyright  Catalyst IT
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class awareness_disabled extends \core\event\base {
    /**
     * Init.
     */
    #[\Override]
    protected function init() {
        $this->data['objecttable'] = 'local_awareness';
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Gets description: who did it is whoever acted, not the notice's author, who may be somebody else.
     *
     * @return string
     */
    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' disabled the notice with id '$this->objectid'";
    }

    /**
     * Gets name.
     * @return \lang_string|string
     */
    #[\Override]
    public static function get_name() {
        return get_string('event:disable', 'local_awareness');
    }

    /**
     * Gets URL: the list the notice belongs to, its course's for a course notice.
     *
     * @return \moodle_url
     */
    #[\Override]
    public function get_url() {
        $params = $this->contextlevel == CONTEXT_COURSE ? ['courseid' => $this->courseid] : [];
        return new \moodle_url('/local/awareness/managenotice.php', $params);
    }
}
