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

/**
 * Every door, found in the tree, asks for its login and its capability.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_awareness\local;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every page, web service, form, table, system report and task is listed here with its gate.
 *
 * The doors are found by glob, so a new file fails until it is given its gate, or a reason for
 * having none. Each door's code is read with the comments taken out. What a gate refuses is pinned
 * by entering the door, in the tests that carry its name; this one says none was forgotten.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class every_door_test extends \basic_testcase {
    /** @var string[] The globs that list the doors. */
    private const GLOBS = [
        '*.php',
        'report/*.php',
        'classes/external/*.php',
        'classes/form/*.php',
        'classes/table/*.php',
        'classes/task/*.php',
        'classes/reportbuilder/local/systemreports/*.php',
    ];

    /** @var string A service of the editor: the context of the request's scope, then the manage verb in it. */
    private const EDITOR_SERVICE =
        '/function execute\(.*?self::validate_context\(\$scope->context\(\)\);\s*helper::require_author\(\$scope, \'manage\'\);/s';

    /** @var string A service of the reader: a session at the system context; the helper decides on the notice. */
    private const READER_SERVICE =
        '/function execute\(.*?self::validate_context\(\\\\context_system::instance\(\)\);.*?helper::%s\(/s';

    /** @var string A system report, which core's own services build from the client's parameters. */
    private const REPORT =
        '/function can_view\(\).*?helper::require_author\(author_scope::of\(\$notice\), \'viewreports\', false\)'
        . '\s*&& helper::may_reach_groups\(/s';

    /**
     * Every file the globs list, with the patterns its code must match, or null with the reason it is no door.
     *
     * @return array Path relative to the plugin root => list of patterns, or null.
     */
    private static function doors(): array {
        return [
            // Each branch of the two modes logs in before it answers, and the verb is asked with no "false" after it.
            'editnotice.php' => [
                "/admin_externalpage_setup\\('local_awareness_managenotice'\\);"
                    . "\\s*helper::require_author\\(\\\$requested, 'manage'\\);/",
                "/require_login\\(\\\$course\\);\\s*helper::require_author\\(\\\$requested, 'manage'\\);/",
                "/helper::resolve_notice_as_author\\(\\\$noticeid, 'manage'\\)/",
                '/require_sesskey\(\);/',
            ],
            'managenotice.php' => [
                "/admin_externalpage_setup\\('local_awareness_managenotice'\\);/",
                '/require_login\(\$course\);/',
                "/if \\(!helper::require_author\\(\\\$scope, 'manage', false\\)\\) \\{"
                    . "\\s*helper::require_author\\(\\\$scope, 'viewreports'\\);/",
            ],
            'lib.php' => [
                '/function local_awareness_pluginfile\(.*?require_login\(\$course, true, \$cm\);'
                    . '.*?helper::may_serve_files_of\(/s',
                "/function local_awareness_extend_navigation_course\\("
                    . ".*?helper::require_author\\(\\\$scope, 'viewreports', false\\)/s",
            ],
            'renderer.php' => null, // Builds markup for the two pages above.
            'settings.php' => null, // The admin tree; core asks each page's own capability.
            'version.php' => null, // Not an entry script.
            'report/acknowledged_systemreport.php' => [
                "/require_login\\(\\);.*?helper::resolve_notice_as_author\\(\\\$noticeid, 'viewreports'\\);/s",
            ],
            'report/course.php' => ["/require_login\\(\\\$course\\);\\s*\\\$scope = author_scope::course\\([^;]*;"
                    . "\\s*helper::require_author\\(\\\$scope, 'viewreports'\\);/"],
            'report/dismissed_systemreport.php' => [
                "/require_login\\(\\);.*?helper::resolve_notice_as_author\\(\\\$noticeid, 'viewreports'\\);/s",
            ],
            'classes/external/acknowledge_notice.php' => [sprintf(self::READER_SERVICE, 'acknowledge_notice')],
            'classes/external/check_collision.php' => [self::EDITOR_SERVICE],
            'classes/external/dismiss_notice.php' => [sprintf(self::READER_SERVICE, 'dismiss_notice')],
            'classes/external/estimate_audience.php' => [self::EDITOR_SERVICE],
            'classes/external/get_estimate.php' => [self::EDITOR_SERVICE],
            'classes/external/get_notices.php' => [sprintf(self::READER_SERVICE, 'retrieve_user_notices')],
            'classes/external/preview_notice.php' => [self::EDITOR_SERVICE],
            // The gate comes before validate_context(), so that every refusal is the same "no such notice".
            'classes/external/render_notice.php' => [
                "/helper::require_author\\(\\\$scope, 'manage', false\\)"
                    . " \\|\\| helper::require_author\\(\\\$scope, 'viewreports', false\\);"
                    . ".*?if \\(!\\\$authorised \\|\\| !helper::may_reach_groups\\(.*?throw new .*?self::validate_context\\(/s",
            ],
            'classes/external/search_courses.php' => [self::EDITOR_SERVICE],
            'classes/external/search_roles.php' => [self::EDITOR_SERVICE],
            'classes/external/track_link.php' => [sprintf(self::READER_SERVICE, 'track_link')],
            'classes/form/notice_form.php' => null, // A moodleform editnotice.php builds after its own gate; not a dynamic form.
            // Core's table service builds it from the client's filterset and asks these two.
            'classes/table/all_notices.php' => [
                "/function has_capability\\(\\): bool.*?helper::require_author\\(\\\$scope, 'manage', false\\)"
                    . " \\|\\| helper::require_author\\(\\\$scope, 'viewreports', false\\);/s",
                '/\$this->unreachable_notices_sql\(/',
            ],
            'classes/table/all_notices_filterset.php' => null, // Declares the filters; decides nothing.
            'classes/task/estimate_audience.php' => null, // Resolves a job a service or a save made after its own gate.
            'classes/task/purge_audience_jobs.php' => null, // Retention: acts for no user.
            'classes/task/purge_link_history.php' => null, // Retention: acts for no user.
            'classes/reportbuilder/local/systemreports/acknowledged_notice.php' => [self::REPORT],
            'classes/reportbuilder/local/systemreports/course_notices.php' => [
                "/function can_view\\(\\)"
                    . ".*?helper::require_author\\(author_scope::course\\(\\\$courseid\\), 'viewreports', false\\);/s",
            ],
            'classes/reportbuilder/local/systemreports/dismissed_notice.php' => [self::REPORT],
            'classes/reportbuilder/local/systemreports/identity_fields.php' => null, // A trait of the three reports.
        ];
    }

    /**
     * Every door with a gate.
     *
     * @return array Data sets of [path relative to the plugin root, list of patterns].
     */
    public static function door_provider(): array {
        $cases = [];
        foreach (self::doors() as $relative => $patterns) {
            if ($patterns !== null) {
                $cases[$relative] = [$relative, $patterns];
            }
        }
        return $cases;
    }

    /**
     * The list is the tree's: a new door fails here until it is given its gate, and a removed one is dropped.
     */
    public function test_every_door_is_listed(): void {
        $root = dirname(__DIR__, 2);
        $found = [];
        foreach (self::GLOBS as $glob) {
            foreach (glob($root . '/' . $glob) as $file) {
                $found[] = substr($file, strlen($root) + 1);
            }
        }
        $this->assertEqualsCanonicalizing(array_keys(self::doors()), $found);
    }

    /**
     * Each door asks for its login and its capability, in code.
     *
     * @param string $relative The door, relative to the plugin root.
     * @param array $patterns What its code must match.
     */
    #[DataProvider('door_provider')]
    public function test_every_door_asks_its_gate(string $relative, array $patterns): void {
        $code = self::code_of($relative);
        foreach ($patterns as $pattern) {
            $this->assertMatchesRegularExpression($pattern, $code, "{$relative} does not ask its gate");
        }
    }

    /**
     * No form of the plugin is one core builds from a class name the client posts.
     *
     * notice_form is listed as no door because only editnotice.php builds it.
     */
    public function test_no_form_is_reachable_by_its_class_name(): void {
        $forms = glob(dirname(__DIR__, 2) . '/classes/form/*.php');
        $this->assertNotEmpty($forms);
        foreach ($forms as $form) {
            $this->assertStringNotContainsString('dynamic_form', self::code_of('classes/form/' . basename($form)));
        }
    }

    /**
     * A file's PHP without its comments, so a gate named in a comment counts for nothing.
     *
     * @param string $relative The file, relative to the plugin root.
     * @return string The code.
     */
    private static function code_of(string $relative): string {
        $code = '';
        foreach (token_get_all(file_get_contents(dirname(__DIR__, 2) . '/' . $relative)) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= is_array($token) ? $token[1] : $token;
        }
        return $code;
    }
}
