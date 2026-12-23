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

use local_awareness\persistent\awareness;

/**
 * The values a stored notice names that its editor cannot offer the author saving it.
 *
 * A cohort the author may not list, a deleted category, a competency rule while competencies are
 * off: the editor cannot show such a value, so the form posts the rule without it, and an empty rule
 * is the widest one there is. A save that took the post at its word would open the notice to people
 * it was kept from, by an author who never touched the rule.
 *
 * So a save that would lose one is refused until the author ticks its removal, on the control the
 * editor shows beside the field for as long as there is such a value. The rule is one function,
 * {@see self::refusals()}, asked by notice_form::extra_validation() for the message on the field and
 * by helper::update_notice() before anything is written. Both hand it the notice read from the
 * database at that moment, never the one the form was built from.
 *
 * Neither the refusal nor the control says which value it is, how many there are, or whether it is
 * hidden or gone: the author may not be allowed to know that a hidden cohort exists.
 *
 * What the author posts and may not target is another question, answered by {@see author_scope::apply()}.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class unoffered_values {
    /**
     * The fields compared: every one whose values name something, and so can stop being offered.
     *
     * The ones left out of author_scope::RULES are the choices between fixed values, the page
     * pattern, which the editor always shows, and the switch that only combines competency rules.
     */
    public const FIELDS = [
        'cohorts',
        'filter_groups',
        'filter_role',
        'filter_competency_rules',
        'reqcourse',
        'filter_category',
        'filter_course',
        'filter_format',
        'filter_theme',
    ];

    /** Refusal: the notice names a value the author is not offered, and its removal was not ticked. */
    public const UNCONFIRMED = 'unconfirmed';

    /** Refusal: a value the form did not show when it opened is offered by now, and the post lacks it. */
    public const CHANGED = 'changed';

    /** The fields that say who receives the notice; the others say on which pages it shows. */
    private const PEOPLE = ['cohorts', 'filter_groups', 'filter_role', 'filter_competency_rules', 'reqcourse'];

    /**
     * The form element that confirms the removal of a field's unavailable values.
     *
     * @param string $field One of FIELDS.
     * @return string
     */
    public static function control(string $field): string {
        return 'removeunoffered_' . $field;
    }

    /**
     * The values a stored notice names and this author is not offered, by field.
     *
     * @param awareness $stored The notice as the database has it.
     * @param author_scope $scope The scope of the notice.
     * @return array Field name => values, only for the fields that have any.
     */
    public static function of(awareness $stored, author_scope $scope): array {
        $unoffered = [];
        foreach (author_scope::stored_values($stored) as $field => $values) {
            $missing = array_diff($values, $scope->offered($field, $values));
            if ($missing !== []) {
                $unoffered[$field] = array_values($missing);
            }
        }

        return $unoffered;
    }

    /**
     * Whether removing every unavailable value leaves no rule about who receives the notice.
     *
     * @param awareness $stored The notice as the database has it.
     * @param author_scope $scope The scope of the notice.
     * @return bool
     */
    public static function leave_everyone(awareness $stored, author_scope $scope): bool {
        $unoffered = self::of($stored, $scope);
        foreach (author_scope::stored_values($stored) as $field => $values) {
            if (in_array($field, self::PEOPLE, true) && array_diff($values, $unoffered[$field] ?? []) !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * The fields on which saving these criteria over the stored notice must be refused, and why.
     *
     * A confirmation counts only for the values found unavailable here, now. The control's presence
     * in the post, ticked or not, says that the form opened with values it could not show; when
     * there are none left and the post still lacks a stored one, the author was never shown what
     * they would be removing, so the notice has to be opened again.
     *
     * @param awareness $stored The notice as the database has it.
     * @param author_scope $scope The scope of the notice.
     * @param array $criteria The submitted criteria, as author_scope::apply() left them.
     * @param array $posted The whole submission, read for the controls alone.
     * @return array Field name => UNCONFIRMED or CHANGED.
     */
    public static function refusals(awareness $stored, author_scope $scope, array $criteria, array $posted): array {
        $unoffered = self::of($stored, $scope);
        $refusals = [];
        foreach (author_scope::stored_values($stored) as $field => $values) {
            $answer = $posted[self::control($field)] ?? null;
            if (isset($unoffered[$field])) {
                if ($answer !== 1 && $answer !== '1') {
                    $refusals[$field] = self::UNCONFIRMED;
                }
                continue;
            }
            $kept = author_scope::values_of($field, $criteria[$field] ?? null);
            if ($answer !== null && array_diff($values, $kept) !== []) {
                $refusals[$field] = self::CHANGED;
            }
        }

        return $refusals;
    }
}
