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

use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Direct tests for the two page-targeting predicates.
 *
 * Called directly, not through their callers: page_probe reimplements the category/course/format
 * logic, so a test passing there guards a different copy of the rules. The false cases matter
 * most, since they decide whether a notice targeted at one course stays out of every other.
 *
 * The pairing convention throughout: every false assertion is accompanied by the same call with
 * one input changed so it returns true. A false on its own is satisfied by any early return, and
 * these methods have several.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversMethod(\local_awareness\helper::class, 'check_path_match')]
#[CoversMethod(\local_awareness\helper::class, 'check_filters')]
final class check_filters_test extends \advanced_testcase {
    /**
     * Path patterns, the URL they are tested against, and whether they should match.
     *
     * @return array
     */
    public static function path_match_provider(): array {
        return [
            'empty pattern admits everything' => ['', '/course/view.php?id=2', true],
            'suffix match' => ['/course/view.php', '/course/view.php?id=2', false],
            'exact tail match' => ['/mod/quiz/view.php', '/mod/quiz/view.php', true],
            'wildcard matches a tail' => ['/mod/%', '/mod/quiz/view.php', true],
            'wildcard does not match another tree' => ['/mod/%', '/course/view.php', false],
            'wildcard in the middle' => ['/mod/%/view.php', '/mod/quiz/view.php', true],
            'wildcard pieces in order' => ['/mod/%/view%id=7', '/mod/quiz/view.php?id=7&lang=en', true],
            'wildcard pieces out of order' => ['/mod/%id=7%/view', '/mod/quiz/view.php?id=7', false],
            'a piece is not found twice' => ['/a%ab%ab', '/a-ab', false],
            'pieces may touch' => ['/a%ab%ab', '/aabab', true],
            'repeated wildcards are one' => ['/mod/%%/view.php', '/mod/quiz/view.php', true],
            'leading wildcard' => ['%/view.php', '/mod/quiz/view.php?id=2', true],
            'leading wildcard still needs its piece' => ['%/edit.php', '/mod/quiz/view.php', false],
            'a lone wildcard admits everything' => ['%', '/anything', true],
            'the start is literal up to the wildcard' => ['/mod/quiz%', '/mod/qui', false],
            'regular expression characters are literal' => ['/mod/.+/view.php', '/mod/quiz/view.php', false],
            'FRONTPAGE token on the front page' => ['FRONTPAGE', '/', true],
            'FRONTPAGE token with redirect guard' => ['FRONTPAGE', '/?redirect=0', true],
            'FRONTPAGE token off the front page' => ['FRONTPAGE', '/my/', false],
            'MY token on the dashboard' => ['MY', '/my/', true],
            'MY token is not my/courses' => ['MY', '/my/courses.php', false],
            'MYCOURSES token' => ['MYCOURSES', '/my/courses.php', true],
            'MYCOURSES token on the dashboard' => ['MYCOURSES', '/my/', false],
            'combined token covers both' => ['FRONTPAGE_MY', '/my/', true],
            'combined token covers the other' => ['FRONTPAGE_MY', '/', true],
            'combined token excludes a third' => ['FRONTPAGE_MY', '/course/view.php', false],
        ];
    }

    /**
     * A wildcard pattern is matched in one pass, with no regular expression behind it.
     *
     * The page URL is the client's, and a pattern with several wildcards against a long URL that
     * almost matches is where an expression engine backtracks without end. With the engine allowed
     * no backtracking at all, both answers below still come out right.
     */
    public function test_a_wildcard_pattern_is_matched_without_backtracking(): void {
        $limit = ini_set('pcre.backtrack_limit', '1');
        $jit = ini_set('pcre.jit', '0');
        try {
            $long = '/mod/' . str_repeat('a/view', 2000);
            $this->assertTrue(helper::check_path_match('/mod/%/view%/view%.php%', $long . '.php?id=1'));
            $this->assertFalse(helper::check_path_match('/mod/%/view%/view%.php%', $long));
        } finally {
            ini_set('pcre.backtrack_limit', (string) $limit);
            ini_set('pcre.jit', (string) $jit);
        }
    }

    /**
     * The path predicate, called directly rather than through either caller.
     *
     * @param string $pathmatch The stored pattern.
     * @param string $pageurl The local URL being tested.
     * @param bool $expected Whether the notice should show.
     */
    #[DataProvider('path_match_provider')]
    public function test_check_path_match(string $pathmatch, string $pageurl, bool $expected): void {
        $this->resetAfterTest();

        $this->assertSame($expected, helper::check_path_match($pathmatch, $pageurl));
    }

    /**
     * A pattern without a wildcard is anchored at the end as well as the start.
     *
     * Pinned because it is surprising: '/course/view.php' does not match '/course/view.php?id=2',
     * because the pattern gets a '$' appended and the query string is part of the target. An author
     * writing a plain path therefore has to know to add '%'. The exact page is the control.
     */
    public function test_a_plain_pattern_is_anchored_at_the_end(): void {
        $this->resetAfterTest();

        $this->assertTrue(helper::check_path_match('/mod/forum/view.php', '/mod/forum/view.php'));
        $this->assertFalse(helper::check_path_match('/mod/forum/view.php', '/mod/forum/view.phpx'));
        $this->assertFalse(helper::check_path_match('/mod/forum/view.php', '/mod/forum/view.php/extra'));
        $this->assertFalse(helper::check_path_match('/course/view.php', '/course/view.php?id=2'));
        $this->assertTrue(helper::check_path_match('/course/view.php%', '/course/view.php?id=2'));
    }

    /**
     * A pattern with a '%' anywhere leaves the end open, not only one ending in '%'.
     *
     * The documented behaviour of pathmatch_help, kept so stored patterns keep their reach: a
     * wildcard in the middle still lets the page carry a query string or anything else after the
     * last literal part.
     */
    public function test_a_pattern_with_a_wildcard_anywhere_leaves_the_end_open(): void {
        $this->resetAfterTest();

        $this->assertTrue(helper::check_path_match('/mod/%/view.php', '/mod/forum/view.php?id=5'));
        $this->assertTrue(helper::check_path_match('/mod/%/view.php', '/mod/forum/view.phpx'));
        $this->assertTrue(helper::check_path_match('/mod/%/view.php', '/mod/forum/view.php/extra'));
        // Still anchored at the start, and the literal parts still have to be there.
        $this->assertFalse(helper::check_path_match('/mod/%/view.php', '/mod/forum/index.php'));
    }

    /**
     * A pattern is anchored at the START, so it cannot match a path that merely contains it.
     *
     * Without the leading anchor a rule scoping a notice to /mod/quiz/view.php would also fire on
     * /anything/mod/quiz/view.php. The control is the same pattern against the path it was
     * written for.
     */
    public function test_a_pattern_cannot_match_a_path_that_merely_ends_with_it(): void {
        $this->resetAfterTest();

        $this->assertTrue(helper::check_path_match('/mod/quiz/view.php', '/mod/quiz/view.php'));
        $this->assertFalse(helper::check_path_match('/mod/quiz/view.php', '/evil/mod/quiz/view.php'));
        $this->assertFalse(helper::check_path_match('/course/', '/local/awareness/course/'));
    }

    /**
     * A wildcard pattern is anchored at the start too.
     */
    public function test_a_wildcard_pattern_is_anchored_at_the_start(): void {
        $this->resetAfterTest();

        $this->assertTrue(helper::check_path_match('/mod/%', '/mod/quiz/view.php'));
        $this->assertFalse(helper::check_path_match('/mod/%', '/elsewhere/mod/quiz/view.php'));
    }

    /**
     * A Moodle installed in a subdirectory still matches the path the author typed.
     *
     * The anchor is what makes this necessary: on such a site the target arrives as
     * /moodle/mod/quiz/view.php while the author writes /mod/quiz/view.php, which is what they
     * see in the URL bar. Anchoring without allowing for the wwwroot segment would leave every path
     * rule dead on subdirectory installs.
     */
    public function test_a_subdirectory_install_still_matches_the_authored_path(): void {
        global $CFG;

        $this->resetAfterTest();

        $original = $CFG->wwwroot;
        $CFG->wwwroot = 'https://example.com/moodle';

        $this->assertTrue(helper::check_path_match('/mod/quiz/view.php', '/moodle/mod/quiz/view.php'));
        // Still anchored: the wwwroot segment is stripped, not treated as a free prefix.
        $this->assertFalse(helper::check_path_match('/mod/quiz/view.php', '/moodle/evil/mod/quiz/view.php'));

        $CFG->wwwroot = $original;
    }

    /**
     * The page tokens are found on a Moodle installed in a subdirectory too.
     *
     * The browser reports the subdirectory as part of the path, so a token compared with the
     * whole path never matched there. Each token is asked against a page that is not its own.
     */
    public function test_a_subdirectory_install_still_matches_the_page_tokens(): void {
        global $CFG;

        $this->resetAfterTest();
        $CFG->wwwroot = 'https://example.com/moodle';

        $pages = [
            'FRONTPAGE' => ['/moodle/', '/moodle', '/moodle/?redirect=0'],
            'MY' => ['/moodle/my/', '/moodle/my/index.php'],
            'MYCOURSES' => ['/moodle/my/courses.php'],
        ];
        foreach ($pages as $token => $own) {
            foreach ($pages as $owner => $urls) {
                foreach ($urls as $url) {
                    $this->assertSame($owner === $token, helper::check_path_match($token, $url), "{$token} on {$url}");
                }
            }
            $this->assertFalse(helper::check_path_match($token, '/moodle/course/view.php?id=2'), $token);
        }
        $this->assertTrue(helper::check_path_match('FRONTPAGE_MY', '/moodle/my/'));
        $this->assertFalse(helper::check_path_match('FRONTPAGE_MY', '/moodle/my/courses.php'));
    }

    /**
     * Encode filters the way the notice form stores them.
     *
     * @param array $filters Raw filter array.
     * @return string JSON payload.
     */
    private function filters(array $filters): string {
        return json_encode($filters);
    }

    /**
     * Create a user, enrol them in the given courses, and log them in.
     *
     * check_filters() resolves the course through can_access_course($course, null, '', true), which
     * an un-enrolled user fails on a course without guest access. $course is then null and every
     * branch below returns false for the "not on a course page" reason rather than the one under
     * test: the positive controls would fail and the negative ones would pass vacuously.
     *
     * @param array $courses Courses to enrol into.
     */
    private function login_enrolled_in(array $courses): void {
        $user = $this->getDataGenerator()->create_user();
        foreach ($courses as $course) {
            $this->getDataGenerator()->enrol_user($user->id, $course->id);
        }
        $this->setUser($user);
    }

    /**
     * A category-targeted notice is refused off a course, and on a course of another category.
     */
    public function test_the_category_branch_rejects(): void {
        $this->resetAfterTest();

        $wanted = $this->getDataGenerator()->create_category();
        $other = $this->getDataGenerator()->create_category();
        $incourse = $this->getDataGenerator()->create_course(['category' => $wanted->id]);
        $outcourse = $this->getDataGenerator()->create_course(['category' => $other->id]);
        $this->login_enrolled_in([$incourse, $outcourse]);

        $payload = $this->filters(['filter_category' => [$wanted->id]]);

        // Control: on a course in the targeted category it shows.
        $this->assertTrue(helper::check_filters($payload, (int) $incourse->id));
        // Off a course entirely.
        $this->assertFalse(helper::check_filters($payload, 0));
        // On a course in a different category.
        $this->assertFalse(helper::check_filters($payload, (int) $outcourse->id));
    }

    /**
     * A course-targeted notice is refused off a course, and on a different course.
     */
    public function test_the_course_branch_rejects(): void {
        $this->resetAfterTest();

        $wanted = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $this->login_enrolled_in([$wanted, $other]);

        $payload = $this->filters(['filter_course' => [$wanted->id]]);

        $this->assertTrue(helper::check_filters($payload, (int) $wanted->id));
        $this->assertFalse(helper::check_filters($payload, 0));
        $this->assertFalse(helper::check_filters($payload, (int) $other->id));
    }

    /**
     * A format-targeted notice is refused off a course, and on a course of another format.
     */
    public function test_the_format_branch_rejects(): void {
        $this->resetAfterTest();

        $topics = $this->getDataGenerator()->create_course(['format' => 'topics']);
        $weeks = $this->getDataGenerator()->create_course(['format' => 'weeks']);
        $this->login_enrolled_in([$topics, $weeks]);

        $payload = $this->filters(['filter_format' => ['topics']]);

        $this->assertTrue(helper::check_filters($payload, (int) $topics->id));
        $this->assertFalse(helper::check_filters($payload, 0));
        $this->assertFalse(helper::check_filters($payload, (int) $weeks->id));
    }

    /**
     * A competency-targeted notice is refused off a course.
     *
     * The competency subsystem is switched on first. Without that the branch returns false at
     * is_competency_filter_enabled() and the test would pass while proving nothing about the
     * course requirement it is written for.
     */
    public function test_the_competency_branch_rejects_off_a_course(): void {
        $this->resetAfterTest();

        // Through the core_competency config, which api::is_enabled() reads; $CFG->enablecompetencies
        // is not what it consults.
        set_config('enabled', 1, 'core_competency');
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertTrue(helper::is_competency_filter_enabled());

        $payload = $this->filters([
            'filter_competency_rules' => [['competencyid' => 1, 'proficiency' => 1]],
        ]);

        $this->assertFalse(helper::check_filters($payload, 0));
    }

    /**
     * With competencies switched off, a competency-targeted notice never shows.
     */
    public function test_the_competency_branch_rejects_when_the_subsystem_is_off(): void {
        $this->resetAfterTest();

        set_config('enabled', 0, 'core_competency');
        $this->assertFalse(helper::is_competency_filter_enabled());

        $course = $this->getDataGenerator()->create_course();
        $this->login_enrolled_in([$course]);
        $payload = $this->filters([
            'filter_competency_rules' => [['competencyid' => 1, 'proficiency' => 1]],
        ]);

        $this->assertFalse(helper::check_filters($payload, (int) $course->id));
    }

    /**
     * A theme rule the reader's theme cannot be resolved for is withheld, like every other rule.
     *
     * With category themes on, a course whose category row is gone has no theme to resolve: the
     * throwaway page current_theme_name() builds throws on the missing category. The precondition
     * asserts that throw, and the same course with its category back is the control that the rule
     * admits the theme it resolves.
     */
    public function test_an_unresolvable_theme_withholds_a_theme_notice(): void {
        global $CFG, $DB;

        $this->resetAfterTest();
        $CFG->theme = 'boost';
        $CFG->allowcategorythemes = 1;

        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $this->login_enrolled_in([$course]);
        $payload = $this->filters(['filter_theme' => ['boost']]);

        // Control: with its category in place the course resolves boost, and the rule admits.
        $this->assertTrue(helper::check_filters($payload, (int) $course->id));

        $missing = (int) $category->id + 1000;
        $this->assertFalse($DB->record_exists('course_categories', ['id' => $missing]));
        $DB->set_field('course', 'category', $missing, ['id' => $course->id]);
        $orphan = $DB->get_record('course', ['id' => $course->id]);
        $thrown = false;
        try {
            $page = new \moodle_page();
            $page->set_course($orphan);
            $this->assertNotEmpty($page->theme->name);
        } catch (\moodle_exception $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'the theme resolved, so the case below would not reach the failure it is about');

        $this->assertFalse(helper::check_filters($payload, (int) $course->id));
    }

    /**
     * A scalar payload admits, as an empty one does, and raises no warning on the way.
     *
     * json_decode() turns '123', '"text"' and 'true' into scalars, and a foreach over one warns
     * before anything is decided. The warnings are collected rather than left to PHPUnit, whose
     * handling of them differs between the versions Moodle 4.5 and 5.x ship. The rejecting course
     * payload is the control that the function is not admitting everything.
     */
    public function test_a_scalar_payload_admits_without_a_warning(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $warnings = [];
        set_error_handler(static function (int $errno, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        });
        try {
            $answers = [];
            foreach (['123', '"text"', 'true'] as $payload) {
                $answers[$payload] = helper::check_filters($payload, 0);
            }
            $control = helper::check_filters($this->filters(['filter_course' => [SITEID + 1000]]), 0);
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings);
        $this->assertSame(['123' => true, '"text"' => true, 'true' => true], $answers);
        $this->assertFalse($control);
    }

    /**
     * A proficiency answer does not outlive a cache purge.
     *
     * The competency rule remembers each answer for the request. MUC is purged between PHPUnit
     * tests where a PHP static is not, and generated ids repeat from one test to the next, so a
     * static answer could be read by a later test about somebody else. The purge here is the one the
     * framework performs between tests; the refusal before it proves the rule is switched on.
     */
    public function test_a_proficiency_answer_does_not_outlive_a_cache_purge(): void {
        global $USER;

        $this->resetAfterTest();
        set_config('enabled', 1, 'core_competency');

        $course = $this->getDataGenerator()->create_course();
        $competencies = $this->getDataGenerator()->get_plugin_generator('core_competency');
        $this->setAdminUser();
        $framework = $competencies->create_framework();
        $competency = $competencies->create_competency(['competencyframeworkid' => $framework->get('id')]);
        $competencyid = (int) $competency->get('id');
        $this->login_enrolled_in([$course]);
        $userid = (int) $USER->id;

        $payload = $this->filters([
            'filter_competency_rules' => [['id' => $competencyid, 'proficient' => 1]],
        ]);
        $this->assertFalse(helper::check_filters($payload, (int) $course->id), 'not yet proficient');

        $competencies->create_user_competency_course([
            'userid' => $userid,
            'courseid' => $course->id,
            'competencyid' => $competencyid,
            'proficiency' => true,
            'grade' => count($competency->get_scale()->scale_items),
        ]);
        \cache_helper::purge_all();

        $this->assertTrue(helper::check_filters($payload, (int) $course->id), 'the answer from before the purge was reused');
    }

    /**
     * An empty or absent filter payload admits everything.
     */
    public function test_an_empty_payload_admits_everything(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $this->login_enrolled_in([$course]);

        $this->assertTrue(helper::check_filters(null, (int) $course->id));
        $this->assertTrue(helper::check_filters('', (int) $course->id));
        $this->assertTrue(helper::check_filters('{}', (int) $course->id));
        $this->assertTrue(helper::check_filters($this->filters(['filter_course' => []]), (int) $course->id));
    }
}
