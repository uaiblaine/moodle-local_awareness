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

use local_awareness\local\page_probe;
use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversMethod;

/**
 * What the course-completion rule costs on the page-generation path.
 *
 * This rule runs inside has_candidate_notices(), which every page load calls before any HTML is
 * sent, so a statement per notice here delays every page; see the completion block of
 * helper::collect_user_notices().
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversMethod(\local_awareness\helper::class, 'has_candidate_notices')]
final class completion_cost_test extends \advanced_testcase {
    /**
     * Initial set up.
     */
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
    }

    /**
     * Reads consumed by the page-generation probe, with the caches already warm.
     *
     * @return int
     */
    private function probe_reads(): int {
        global $DB;

        // Warm everything this path touches, so what is left is the rule under test.
        helper::has_candidate_notices();

        $before = $DB->perf_get_reads();
        helper::has_candidate_notices();

        return $DB->perf_get_reads() - $before;
    }

    /**
     * Create notices requiring completion of the given courses.
     *
     * @param array $courseids One notice per entry, requiring that course.
     */
    private function notices_requiring(array $courseids): void {
        foreach ($courseids as $i => $courseid) {
            $notice = new awareness(0, (object) [
                'title' => 'Requires course ' . $i,
                'content' => '<p>Body</p>',
                'enabled' => 1,
                'reqcourse' => $courseid,
            ]);
            $notice->create();
        }
    }

    /**
     * Several notices requiring the same course cost no more than one does.
     *
     * The answer cannot differ between them, so the course is resolved once, not once per notice.
     */
    public function test_notices_sharing_a_required_course_do_not_each_cost_a_statement(): void {
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);
        $this->setUser($user);

        $this->notices_requiring([$course->id]);
        $one = $this->probe_reads();

        $this->notices_requiring(array_fill(0, 5, $course->id));
        $six = $this->probe_reads();

        $this->assertSame(
            $one,
            $six,
            'six notices requiring one course must cost what one notice requiring it costs'
        );
    }

    /**
     * Distinct required courses are resolved together rather than one statement at a time.
     */
    public function test_distinct_required_courses_are_resolved_in_one_go(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $courseids = [];
        for ($i = 0; $i < 6; $i++) {
            $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
            $this->getDataGenerator()->enrol_user($user->id, $course->id);
            $courseids[] = $course->id;
        }

        $this->notices_requiring([$courseids[0]]);
        $one = $this->probe_reads();

        $this->notices_requiring(array_slice($courseids, 1));
        $six = $this->probe_reads();

        // The completion answer is still per course, so this cannot be flat; what it must not be is
        // a fetch of the course row per notice on top of it.
        $this->assertLessThan(
            $one * 6,
            $six,
            'resolving six required courses must cost less than repeating the one-course path six times'
        );
    }

    /**
     * The rule still does its job: a completed required course withholds the notice.
     *
     * Without this, every assertion above is satisfied by a rule that stopped running.
     */
    public function test_a_completed_required_course_still_withholds_the_notice(): void {
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $done = $this->getDataGenerator()->create_user();
        $pending = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($done->id, $course->id);
        $this->getDataGenerator()->enrol_user($pending->id, $course->id);

        $this->notices_requiring([$course->id]);

        $ccompletion = new \completion_completion(['course' => $course->id, 'userid' => $done->id]);
        $ccompletion->mark_complete(time());

        $this->setUser($pending);
        $this->assertCount(1, helper::retrieve_user_notices('/my/'), 'not completed, so still shown');

        $this->setUser($done);
        $this->assertSame([], helper::retrieve_user_notices('/my/'), 'completed, so withheld');
    }

    /**
     * A notice the page cannot show costs its audience rules nothing.
     *
     * A notice aimed at groups in a course with a hidden group is answered by a statement of its
     * own, and a required course by one more. On a page of another course neither is asked. The
     * page of the notices' own course is the control: there the same notices do cost statements,
     * and are still found.
     */
    public function test_notices_of_other_pages_cost_no_statement(): void {
        global $DB;

        $here = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $there = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $group = $this->getDataGenerator()->create_group(['courseid' => $there->id]);
        $this->getDataGenerator()->create_group(['courseid' => $there->id, 'visibility' => GROUPS_VISIBILITY_NONE]);
        $user = $this->getDataGenerator()->create_user();
        foreach ([$here, $there] as $course) {
            $this->getDataGenerator()->enrol_user($user->id, $course->id);
        }
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        $this->setUser($user);

        $page = static function (\stdClass $course): page_probe {
            $url = '/course/view.php?id=' . $course->id;

            return new page_probe($url, $url, $course, null);
        };
        $reads = static function (page_probe $probe) use ($DB): array {
            helper::has_candidate_notices($probe);
            $before = $DB->perf_get_reads();
            $found = helper::has_candidate_notices($probe);

            return [$DB->perf_get_reads() - $before, $found];
        };

        for ($i = 0; $i < 3; $i++) {
            (new awareness(0, (object) [
                'title' => 'Elsewhere ' . $i,
                'content' => '<p>Body</p>',
                'enabled' => 1,
                'courseid' => (int) $there->id,
                'pathmatch' => '/course/view.php%',
                'reqcourse' => (int) $there->id,
                'filtervalues' => json_encode(['filter_course' => [(int) $there->id], 'filter_groups' => [(int) $group->id]]),
            ]))->create();
        }

        [$cost, $found] = $reads($page($there));
        $this->assertTrue($found, 'the control: the notices reach the user on their own course page');
        $this->assertGreaterThan(0, $cost, 'the control: there the audience rules do cost statements');

        $this->assertSame([0, false], $reads($page($here)));
    }

    /**
     * The web service, too, asks the audience rules only of notices its page rules admitted.
     */
    public function test_the_service_asks_nothing_about_notices_of_other_pages(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        $this->getDataGenerator()->create_group(['courseid' => $course->id, 'visibility' => GROUPS_VISIBILITY_NONE]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        $this->setUser($user);

        // One notice due here with each rule, so the set as a whole has groups and completion to check.
        $create = function (string $pathmatch) use ($course, $group): void {
            foreach (
                [
                    ['courseid' => (int) $course->id, 'filtervalues' => json_encode(['filter_groups' => [(int) $group->id]])],
                    ['reqcourse' => (int) $course->id],
                ] as $rule
            ) {
                (new awareness(0, (object) ($rule + [
                    'title' => 'Notice',
                    'content' => '<p>Body</p>',
                    'enabled' => 1,
                    'pathmatch' => $pathmatch,
                ])))->create();
            }
        };
        $reads = static function () use ($DB): array {
            // More than once: what completion keeps for the user settles on the second call.
            for ($i = 0; $i < 3; $i++) {
                helper::retrieve_user_notices('/my/');
            }
            $before = $DB->perf_get_reads();
            $found = helper::retrieve_user_notices('/my/');

            return [$DB->perf_get_reads() - $before, count($found)];
        };

        $create('/my/%');
        [$cost, $found] = $reads();
        $this->assertSame(2, $found);
        $this->assertGreaterThan(0, $cost, 'the control: a notice due here does cost statements');

        $create('/user/%');
        $this->assertSame([$cost, 2], $reads(), 'notices of another page were asked about');
    }
}
