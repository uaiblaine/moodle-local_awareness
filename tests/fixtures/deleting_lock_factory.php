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

/**
 * A lock factory for tests: the notice a write is about to lock is deleted first, by somebody else.
 *
 * That is the moment between the page's lookup and the lock, which one process cannot reach otherwise.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deleting_lock_factory extends \core\lock\db_record_lock_factory {
    /**
     * Delete the notice the lock is for, then lock.
     *
     * @param string $resource The lock's name.
     * @param int $timeout Seconds to wait.
     * @param int $maxlifetime Seconds the lock may live.
     * @return \core\lock\lock|false
     */
    #[\Override]
    public function get_lock($resource, $timeout, $maxlifetime = 86400) {
        global $DB;

        if (preg_match('/^notice(\d+)$/', (string) $resource, $match)) {
            $DB->delete_records('local_awareness', ['id' => (int) $match[1]]);
        }

        return parent::get_lock($resource, $timeout, $maxlifetime);
    }
}
