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

namespace local_awareness\output;

use local_awareness\helper;

/**
 * What a page about notices says while the site shows none of them.
 *
 * Said once for the page, by the notice list and by the editor: a notice's own state is still what its
 * author chose, and is what readers get when delivery is switched on again.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class delivery_off {
    /**
     * The context of templates/deliveryoff.mustache, or null while notices are shown.
     *
     * The setting's page asks for moodle/site:config (settings.php), so only its holders are linked to it.
     *
     * @return array|null The message, the setting's address (empty when the viewer cannot open it) and
     *                    the text that goes with it.
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public static function export(): ?array {
        if (helper::is_delivery_enabled()) {
            return null;
        }
        $maychange = has_capability('moodle/site:config', \context_system::instance());

        return [
            'message' => get_string('manage:deliveryoff', 'local_awareness'),
            'settingurl' => $maychange
                ? (new \moodle_url('/admin/settings.php', ['section' => 'awarenesssettings'], 'admin-enabled'))->out(false)
                : '',
            'todo' => $maychange
                ? get_string('manage:deliveryoff:setting', 'local_awareness')
                : get_string('manage:deliveryoff:ask', 'local_awareness'),
        ];
    }
}
