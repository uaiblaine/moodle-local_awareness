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

namespace local_awareness\local;

use local_awareness\persistent\noticelink;

/**
 * What is wrong with a text its column cannot hold.
 *
 * Asked by the form, which shows the answer on the field, and by the save, which refuses before it
 * writes: core\persistent checks a property's type and never its length, so the database is the next to
 * answer. The limits are read from the columns, in characters, and so cannot differ from them.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class text_limit {
    /** How much of a link's words or address names it in a message. */
    private const NAME_LENGTH = 60;

    /**
     * What is wrong with the length of one text, or null when nothing is.
     *
     * @param string $table The table.
     * @param string $column A column of it.
     * @param string $text The text, as it would be stored.
     * @return string|null The message to show.
     */
    public static function problem(string $table, string $column, string $text): ?string {
        $over = self::over($table, $column, $text);

        return $over === null ? null : get_string('notice:text:toolong', 'local_awareness', $over);
    }

    /**
     * Every value longer than the column of its name.
     *
     * @param string $table The table.
     * @param array $values Column name => value; what is not a text of the table is not judged.
     * @return array Column name => message.
     */
    public static function problems(string $table, array $values): array {
        global $DB;

        $problems = [];
        foreach (array_intersect_key($values, $DB->get_columns($table)) as $column => $value) {
            $problem = is_string($value) ? self::problem($table, $column, $value) : null;
            if ($problem !== null) {
                $problems[$column] = $problem;
            }
        }

        return $problems;
    }

    /**
     * What is wrong with the first link of a notice's text that cannot be stored, or null when all can.
     *
     * @param string $content The text, its files named as they are stored.
     * @return string|null The message to show, as HTML: it names the link by its author's words, escaped.
     */
    public static function link_problem(string $content): ?string {
        foreach (content_links::all($content) as $link) {
            $name = $link->text === '' ? $link->link : $link->text;
            if (\core_text::strlen($name) > self::NAME_LENGTH) {
                $name = \core_text::substr($name, 0, self::NAME_LENGTH) . '…';
            }
            $over = self::over(noticelink::TABLE, 'link', $link->link);
            if ($over !== null) {
                return get_string('notice:content:linktoolong', 'local_awareness', (object) (['name' => s($name)] + $over));
            }
            $over = self::over(noticelink::TABLE, 'text', $link->text);
            if ($over !== null) {
                return get_string('notice:content:linktexttoolong', 'local_awareness', (object) (['name' => s($name)] + $over));
            }
        }

        return null;
    }

    /**
     * How long a text is and how long it may be, when it is too long.
     *
     * @param string $table The table.
     * @param string $column A column of it.
     * @param string $text The text.
     * @return array|null The length and the max; null for a text that fits, or a column with no limit.
     */
    private static function over(string $table, string $column, string $text): ?array {
        global $DB;

        $info = $DB->get_columns($table)[$column];
        $length = \core_text::strlen($text);
        if ($info->meta_type !== 'C' || $length <= (int) $info->max_length) {
            return null;
        }

        return ['length' => $length, 'max' => (int) $info->max_length];
    }
}
