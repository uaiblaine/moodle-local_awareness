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

namespace local_awareness\table;

use core_table\local\filter\filter;
use core_table\local\filter\integer_filter;
use core_table\local\filter\string_filter;
use local_awareness\helper;
use local_awareness\local\author_scope;
use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Filtering and paging the notice list.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\table\all_notices::class)]
#[CoversClass(\local_awareness\table\all_notices_filterset::class)]
final class all_notices_test extends \advanced_testcase {
    /**
     * Initial set up.
     */
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
    }

    /**
     * Create a notice.
     *
     * @param array $fields Field overrides on top of the minimum a notice needs.
     * @return awareness
     */
    private function notice(array $fields): awareness {
        $notice = new awareness(0, (object) ($fields + [
            'title' => 'Notice',
            'content' => '<p>Body</p>',
            'enabled' => 1,
        ]));
        $notice->create();

        return $notice;
    }

    /**
     * Build the table, apply a filterset and return the titles it would render, in order.
     *
     * Goes through query_db() rather than out(), so the assertions are about the rows the SQL
     * selected and not about the HTML wrapped around them.
     *
     * @param array $filters Filter name => value.
     * @param int $page Page number, zero based.
     * @param int $perpage Rows per page.
     * @return array [titles on this page, total rows matching the filters]
     */
    private function query(array $filters, int $page = 0, int $perpage = all_notices::PER_PAGE): array {
        $table = new all_notices('test', new \moodle_url('/local/awareness/managenotice.php'), $page, $perpage);

        $filterset = new all_notices_filterset();
        foreach ($filters as $name => $value) {
            $filterset->add_filter(new string_filter($name, filter::JOINTYPE_ANY, [$value]));
        }
        $table->set_filterset($filterset);

        $table->query_db($perpage, false);

        /*
         * rawdata is null, not [], until a row is put in it — the same detail query_db() guards
         * when it hands the page to the collision resolver, and the state a site with no notices
         * is in.
         */
        $titles = array_map(static function (awareness $notice): string {
            return $notice->get('title');
        }, $table->rawdata ?? []);

        return [array_values($titles), $table->get_total_rows()];
    }

    /**
     * The compliance reports are offered exactly where rows can exist, and nowhere else.
     *
     * The gate is the insistence level, not reqack (one of the two columns it is derived from): a
     * Blocking notice records acceptances and refusals just as an Acknowledge one does, and the
     * manage list is the only route to its reports. Changes that must make it fail: gating the
     * report links on reqack.
     *
     * @return void
     */
    public function test_the_compliance_reports_are_offered_exactly_where_rows_can_exist(): void {
        $this->setAdminUser();

        $informational = $this->notice(['title' => 'Info', 'reqack' => 0, 'outsideclick' => 1]);
        $blocking = $this->notice(['title' => 'Blocking', 'reqack' => 0, 'outsideclick' => 0]);
        $acknowledge = $this->notice(['title' => 'Acknowledge', 'reqack' => 1]);

        $table = new all_notices('test', new \moodle_url('/local/awareness/managenotice.php'));
        $method = new \ReflectionMethod(all_notices::class, 'col_actions');
        $method->setAccessible(true);

        $acklabel = get_string('report:button:ack', 'local_awareness');
        $dislabel = get_string('report:button:dis', 'local_awareness');

        $informationalmenu = $method->invoke($table, $informational);
        $blockingmenu = $method->invoke($table, $blocking);
        $acknowledgemenu = $method->invoke($table, $acknowledge);

        // The control: the menu really was rendered, so the absences below are absences of the
        // report links and not of the whole column.
        $this->assertStringContainsString(
            get_string('notice:reset', 'local_awareness'),
            $informationalmenu,
            'the action menu did not render, so nothing below this line means anything'
        );

        $this->assertStringNotContainsString($acklabel, $informationalmenu);
        $this->assertStringNotContainsString($dislabel, $informationalmenu);

        $this->assertStringContainsString($acklabel, $blockingmenu, 'a Blocking notice records acceptances');
        $this->assertStringContainsString($dislabel, $blockingmenu, 'a Blocking notice records refusals');

        $this->assertStringContainsString($acklabel, $acknowledgemenu);
        $this->assertStringContainsString($dislabel, $acknowledgemenu);
    }

    /**
     * With no filters every notice is listed.
     */
    public function test_no_filters_lists_everything(): void {
        $this->notice(['title' => 'Alpha']);
        $this->notice(['title' => 'Beta', 'enabled' => 0]);

        [$titles, $total] = $this->query([]);

        $this->assertEqualsCanonicalizing(['Alpha', 'Beta'], $titles);
        $this->assertSame(2, $total);
    }

    /**
     * The name filter ignores case and accents.
     *
     * On PostgreSQL that needs the unaccent extension, which the plugin provisions at install and
     * upgrade time; where it is unavailable the accent-insensitive half cannot work, so only the
     * case-insensitive half is asserted there. The exact-accent search is asserted everywhere,
     * because that must hold on every database.
     */
    public function test_name_filter_is_case_and_accent_insensitive(): void {
        $this->notice(['title' => 'Manutenção programada']);
        $this->notice(['title' => 'Nova política']);

        [$titles] = $this->query(['name' => 'manutenção']);
        $this->assertSame(['Manutenção programada'], $titles, 'Search must ignore case.');

        [$titles] = $this->query(['name' => 'POLÍTICA']);
        $this->assertSame(['Nova política'], $titles, 'Search must ignore case in both directions.');

        if (\local_awareness\helper::has_unaccent() || $this->db_folds_accents()) {
            [$titles] = $this->query(['name' => 'manutencao']);
            $this->assertSame(['Manutenção programada'], $titles, 'Search must ignore accents.');
        }
    }

    /**
     * A search matching nothing returns nothing, rather than falling back to everything.
     */
    public function test_name_filter_can_match_nothing(): void {
        $this->notice(['title' => 'Alpha']);

        [$titles, $total] = $this->query(['name' => 'zzz']);

        $this->assertSame([], $titles);
        $this->assertSame(0, $total);
    }

    /**
     * The status filter separates published notices from drafts.
     */
    public function test_status_filter_splits_live_from_draft(): void {
        $this->notice(['title' => 'Live', 'enabled' => 1]);
        $this->notice(['title' => 'Draft', 'enabled' => 0]);

        [$titles] = $this->query(['status' => all_notices_filterset::STATUS_LIVE]);
        $this->assertSame(['Live'], $titles);

        [$titles] = $this->query(['status' => all_notices_filterset::STATUS_DRAFT]);
        $this->assertSame(['Draft'], $titles);
    }

    /**
     * The competing filter narrows to notices that actually clash, and spares the rest.
     *
     * The two repeating notices reach the same pages; the third repeats but is aimed elsewhere,
     * and the fourth shares the pages but does not repeat, so neither competes. Without those two
     * controls the assertion would pass on a filter that simply returned every repeating notice.
     */
    public function test_status_filter_finds_competing_notices(): void {
        $this->notice(['title' => 'Rival A', 'pathmatch' => '/course/view.php', 'resetinterval' => 86400]);
        $this->notice(['title' => 'Rival B', 'pathmatch' => '/course/view.php', 'resetinterval' => 3600]);
        $this->notice(['title' => 'Elsewhere', 'pathmatch' => '/mod/quiz/view.php', 'resetinterval' => 86400]);
        $this->notice(['title' => 'Once only', 'pathmatch' => '/course/view.php', 'resetinterval' => 0]);

        [$titles, $total] = $this->query(['status' => all_notices_filterset::STATUS_CLASH]);

        $this->assertEqualsCanonicalizing(['Rival A', 'Rival B'], $titles);
        $this->assertSame(2, $total);
    }

    /**
     * With nothing competing, the filter returns nothing rather than everything.
     *
     * The empty case is its own branch — an empty IN () is not portable, so it is written as a
     * false predicate — and getting it wrong would show the whole table under a filter that means
     * the opposite.
     */
    public function test_competing_filter_returns_nothing_when_nothing_competes(): void {
        $this->notice(['title' => 'Alone', 'pathmatch' => '/course/view.php', 'resetinterval' => 86400]);

        [$titles, $total] = $this->query(['status' => all_notices_filterset::STATUS_CLASH]);

        $this->assertSame([], $titles);
        $this->assertSame(0, $total);
    }

    /**
     * Validity is derived from the window, and each value selects only its own notices.
     */
    public function test_validity_filter_reads_the_window(): void {
        $now = time();
        $this->notice(['title' => 'Permanent']);
        $this->notice(['title' => 'Current', 'timestart' => $now - DAYSECS, 'timeend' => $now + DAYSECS]);
        $this->notice(['title' => 'Scheduled', 'timestart' => $now + DAYSECS, 'timeend' => $now + WEEKSECS]);
        $this->notice(['title' => 'Expired', 'timestart' => $now - WEEKSECS, 'timeend' => $now - DAYSECS]);
        $this->notice(['title' => 'Never', 'timestart' => $now + WEEKSECS, 'timeend' => $now + DAYSECS]);

        $expected = [
            all_notices_filterset::VALIDITY_PERMANENT => 'Permanent',
            all_notices_filterset::VALIDITY_CURRENT => 'Current',
            all_notices_filterset::VALIDITY_SCHEDULED => 'Scheduled',
            all_notices_filterset::VALIDITY_EXPIRED => 'Expired',
            all_notices_filterset::VALIDITY_NEVER => 'Never',
        ];
        foreach ($expected as $validity => $title) {
            [$titles, $total] = $this->query(['validity' => $validity]);
            $this->assertSame([$title], $titles, "Filter '$validity' selected the wrong notices.");
            $this->assertSame(1, $total, "Filter '$validity' counted the wrong total.");
        }
    }

    /**
     * Filters combine, rather than the last one winning.
     */
    public function test_filters_combine(): void {
        $now = time();
        $this->notice(['title' => 'Wanted', 'enabled' => 1, 'timestart' => $now + DAYSECS]);
        $this->notice(['title' => 'Wrong status', 'enabled' => 0, 'timestart' => $now + DAYSECS]);
        $this->notice(['title' => 'Wrong window', 'enabled' => 1]);

        [$titles, $total] = $this->query([
            'status' => all_notices_filterset::STATUS_LIVE,
            'validity' => all_notices_filterset::VALIDITY_SCHEDULED,
        ]);

        $this->assertSame(['Wanted'], $titles);
        $this->assertSame(1, $total);
    }

    /**
     * Paging counts the filtered set, and a page holds no more than its size.
     *
     * The filters run in SQL: narrowing the rows in PHP after the query would leave the total
     * describing the unfiltered table, so the pager would offer pages that render fewer rows than
     * they promise, or none at all.
     */
    public function test_paging_counts_the_filtered_set(): void {
        for ($i = 1; $i <= 7; $i++) {
            $this->notice(['title' => sprintf('Keep %02d', $i), 'enabled' => 1]);
        }
        for ($i = 1; $i <= 9; $i++) {
            $this->notice(['title' => sprintf('Drop %02d', $i), 'enabled' => 0]);
        }

        [$first, $total] = $this->query(['status' => all_notices_filterset::STATUS_LIVE], 0, 3);
        $this->assertCount(3, $first);
        $this->assertSame(7, $total, 'The total must describe the filtered set, not the whole table.');

        [$last] = $this->query(['status' => all_notices_filterset::STATUS_LIVE], 2, 3);
        $this->assertCount(1, $last, 'The final page holds the remainder of the filtered set.');

        // Every row on every page is one the filter kept.
        [$second] = $this->query(['status' => all_notices_filterset::STATUS_LIVE], 1, 3);
        foreach (array_merge($first, $second, $last) as $title) {
            $this->assertStringStartsWith('Keep', $title);
        }
    }

    /**
     * The table declares the contract the dynamic-table web service relies on.
     *
     * The service constructs the class with the unique id alone and then calls these, so a
     * constructor that demanded a URL would fail only over AJAX — never on a page load, and never
     * in a test that built the table the way the page does.
     */
    public function test_dynamic_table_contract(): void {
        $this->setAdminUser();

        $this->assertTrue(is_subclass_of(all_notices::class, \core_table\dynamic::class));
        $this->assertSame(all_notices_filterset::class, all_notices::get_filterset_class());

        $table = new all_notices('test');

        $this->assertInstanceOf(\context_system::class, $table->get_context());
        $this->assertTrue($table->has_capability());

        $table->guess_base_url();
        $this->assertStringContainsString('/local/awareness/managenotice.php', $table->baseurl->out(false));
    }

    /**
     * A user without the manage capability is refused by the table itself.
     */
    public function test_has_capability_refuses_a_plain_user(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $table = new all_notices('test');

        $this->assertFalse($table->has_capability());
    }

    /**
     * Whether this database folds accents in a LIKE of its own accord.
     *
     * MySQL and MariaDB do it through the collation, which is why sql_like_ai() only reaches for
     * unaccent() on PostgreSQL.
     *
     * @return bool
     */
    private function db_folds_accents(): bool {
        global $DB;

        return in_array($DB->get_dbfamily(), ['mysql', 'mariadb'], true);
    }

    /**
     * The group line does not name a group whose membership core keeps from the viewer.
     *
     * A group visible to its members only is named to a member and to whoever may see hidden
     * groups; anyone else reads that a group is named, and not which. The open group beside it is
     * the control that the line is drawn at the hidden group, not at the viewer.
     */
    public function test_the_group_line_withholds_a_group_the_viewer_may_not_see(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $open = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'name' => 'Open team']);
        $hidden = $this->getDataGenerator()->create_group([
            'courseid' => $course->id,
            'name' => 'Quiet circle',
            'visibility' => GROUPS_VISIBILITY_MEMBERS,
        ]);
        $member = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $outsider = $this->getDataGenerator()->create_and_enrol($course, 'student');
        groups_add_member($hidden, $member);
        $notice = $this->notice([
            'courseid' => (int) $course->id,
            'filtervalues' => json_encode(['filter_groups' => [(int) $hidden->id, (int) $open->id]]),
        ]);

        $list = function () use ($notice): string {
            $table = new all_notices('probe', new \moodle_url('/local/awareness/managenotice.php'));
            $table->rawdata = [$notice];
            $render = new \ReflectionMethod(all_notices::class, 'group_line');

            return $render->invoke($table, $notice)[1];
        };

        $this->assertSame('Quiet circle, Open team', $list(), 'the control: an administrator sees hidden groups');
        $this->setUser($member);
        $this->assertSame('Quiet circle, Open team', $list(), 'a member sees their own group');
        $this->setUser($outsider);
        $this->assertSame(get_string('notice:audience:hiddengroup', 'local_awareness') . ', Open team', $list());
    }

    /**
     * The group line names the notice's groups, and resolves every name on the page in one read.
     *
     * Same shape as the cohort line below: the names every row on the page needs are read in one
     * statement. A group deleted since the notice was saved keeps its place as an id, so the row
     * still says something is named; the "Named" notice, whose group is real, is the control.
     */
    public function test_the_group_line_names_the_groups_and_reads_them_once(): void {
        global $DB;

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $red = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'name' => 'Red team']);
        $gone = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'name' => 'Doomed']);
        $goneid = (int) $gone->id;
        groups_delete_group($gone);

        $named = $this->notice([
            'title' => 'Named',
            'courseid' => (int) $course->id,
            'filtervalues' => json_encode(['filter_groups' => [(int) $red->id]]),
        ]);
        $this->notice([
            'title' => 'Orphaned',
            'courseid' => (int) $course->id,
            'filtervalues' => json_encode(['filter_groups' => [$goneid]]),
        ]);
        $this->notice(['title' => 'Plain']);

        $table = new all_notices('probe', new \moodle_url('/local/awareness/managenotice.php'));
        $table->set_filterset(new all_notices_filterset());
        $table->query_db(all_notices::PER_PAGE, false);

        $render = new \ReflectionMethod(all_notices::class, 'group_line');
        $render->setAccessible(true);

        $before = $DB->perf_get_reads();
        $lines = [];
        foreach ($table->rawdata as $notice) {
            $lines[$notice->get('title')] = $render->invoke($table, $notice);
        }
        $reads = $DB->perf_get_reads() - $before;

        $this->assertSame(
            [get_string('notice:audience:groups', 'local_awareness', 'Red team'), 'Red team'],
            $lines['Named']
        );
        $this->assertSame('#' . $goneid, $lines['Orphaned'][1], 'a deleted group keeps its place as an id');
        $this->assertSame(['', ''], $lines['Plain'], 'a notice naming no group has no line');
        $this->assertLessThanOrEqual(
            3,
            $reads,
            'the names are resolved once for the page, not once per row'
        );
        $this->assertNotNull($named->get('id'));
    }

    /**
     * One page of rows resolves the cohort option list once, not once per cohort reference.
     *
     * built_cohorts_options() wraps cohort_get_all_cohorts(0, 0), a COUNT plus an unbounded scan of
     * {cohort} joined to {context} and a capability walk, so resolving it per cohort id per row
     * would scale the page with the size of the site. The list is a dynamic table, so every filter
     * change renders it again.
     */
    public function test_cohort_names_are_resolved_once_per_page_of_rows(): void {
        global $DB;

        $this->setAdminUser();

        $one = $this->getDataGenerator()->create_cohort(['name' => 'Alpha cohort']);
        $two = $this->getDataGenerator()->create_cohort(['name' => 'Beta cohort']);

        for ($i = 0; $i < 10; $i++) {
            $this->notice(['title' => 'Notice ' . $i, 'cohorts' => $one->id . ',' . $two->id]);
        }

        $table = new all_notices('probe', new \moodle_url('/local/awareness/managenotice.php'));
        $table->set_filterset(new all_notices_filterset());
        $table->query_db(all_notices::PER_PAGE, false);

        $render = new \ReflectionMethod(all_notices::class, 'cohort_line');
        $render->setAccessible(true);

        $lines = [];
        $before = $DB->perf_get_reads();
        foreach ($table->rawdata as $notice) {
            $lines[] = $render->invoke($table, $notice);
        }
        $reads = $DB->perf_get_reads() - $before;

        /*
         * Control. A flat read count means nothing unless the work that would have inflated it
         * actually ran: every row has to have rendered both cohort NAMES, which only happens if the
         * option list was consulted for all twenty references.
         */
        $this->assertCount(10, $lines);
        foreach ($lines as $line) {
            /*
             * The method returns [sentence, plain list]; the cell's markup is assembled by its
             * Mustache template.
             */
            $this->assertStringContainsString('Alpha cohort', $line[0]);
            $this->assertStringContainsString('Beta cohort', $line[0]);
            $this->assertStringContainsString('Alpha cohort', $line[1]);
        }

        // Twenty cohort references, one scan of {cohort}: a COUNT and a SELECT, with headroom.
        $this->assertLessThanOrEqual(4, $reads);
    }

    /**
     * The audience column resolves the in-flight jobs once for the page, not once per row.
     *
     * notice_audience::state_of() runs audience_job::find_in_flight() for every notice whose stored
     * hash is missing or stale, unless it is handed the in-flight hashes query_db() reads once for
     * the page.
     */
    public function test_the_audience_column_resolves_in_flight_jobs_once_per_page(): void {
        global $DB;

        $this->setAdminUser();

        // No stored hash, which is the state that sends state_of() to the jobs table.
        for ($i = 0; $i < 10; $i++) {
            $this->notice(['title' => 'Notice ' . $i]);
        }

        $table = new all_notices('probe', new \moodle_url('/local/awareness/managenotice.php'));
        $table->set_filterset(new all_notices_filterset());
        $table->query_db(all_notices::PER_PAGE, false);

        $render = new \ReflectionMethod(all_notices::class, 'col_audience');
        $render->setAccessible(true);

        /*
         * One render before the counter starts: the first render_from_template() of a request pays
         * a one-off theme and template setup cost in reads, which would otherwise be counted
         * against this column.
         */
        $render->invoke($table, reset($table->rawdata));

        $cells = [];
        $before = $DB->perf_get_reads();
        foreach ($table->rawdata as $notice) {
            $cells[] = $render->invoke($table, $notice);
        }
        $reads = $DB->perf_get_reads() - $before;

        // Control: every row really rendered a cell, so the column was exercised for all ten.
        $this->assertCount(10, $cells);
        foreach ($cells as $cell) {
            $this->assertNotSame('', $cell);
        }

        $this->assertLessThanOrEqual(2, $reads);
    }

    /**
     * A table for the given course, or for the site, with the filterset the page would build.
     *
     * @param int|null $courseid The course, or null for the site.
     * @return all_notices
     */
    private function scoped_table(?int $courseid): all_notices {
        $table = new all_notices('scoped', new \moodle_url('/local/awareness/managenotice.php'));
        $filterset = new all_notices_filterset();
        $filterset->set_join_type(filter::JOINTYPE_ALL);
        if ($courseid !== null) {
            $filterset->add_filter(new integer_filter('courseid', filter::JOINTYPE_ANY, [$courseid]));
        }
        $table->set_filterset($filterset);

        return $table;
    }

    /**
     * The titles the given table lists.
     *
     * @param all_notices $table The table.
     * @return string[]
     */
    private function titles_of(all_notices $table): array {
        $table->query_db(all_notices::PER_PAGE, false);
        $titles = array_map(static fn(awareness $n): string => $n->get('title'), $table->rawdata ?? []);
        sort($titles);

        return $titles;
    }

    /**
     * A course list holds that course's notices and nothing else; the site list holds everything.
     *
     * Two courses and a site notice, so "only C" has something real to exclude in both directions.
     */
    public function test_a_course_list_holds_only_that_course_s_notices(): void {
        $this->setAdminUser();
        $mine = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $generator->create_notice(['title' => 'mine', 'courseid' => $mine->id]);
        $generator->create_notice(['title' => 'theirs', 'courseid' => $other->id]);
        $generator->create_notice(['title' => 'site']);

        $this->assertSame(['mine'], $this->titles_of($this->scoped_table((int) $mine->id)));
        $this->assertSame(['theirs'], $this->titles_of($this->scoped_table((int) $other->id)));
        $this->assertSame(['mine', 'site', 'theirs'], $this->titles_of($this->scoped_table(null)));
    }

    /**
     * The context and the capability follow the filterset, which is all the AJAX refresh has.
     *
     * A course author passes for their course's list, is refused another course's, and is refused
     * the site's — whether the filterset says the site or says nothing at all.
     */
    public function test_the_context_and_the_capability_follow_the_filterset(): void {
        $mine = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/awareness:managecourse', CAP_ALLOW, $roleid, \context_course::instance($mine->id)->id, true);
        $this->getDataGenerator()->enrol_user($user->id, $mine->id, 0);
        role_assign($roleid, $user->id, \context_course::instance($mine->id)->id);
        $this->setUser($user);

        $table = $this->scoped_table((int) $mine->id);
        $this->assertSame(\context_course::instance($mine->id)->id, $table->get_context()->id);
        $this->assertTrue($table->has_capability(), 'the course author sees their course\'s list');

        $table = $this->scoped_table((int) $other->id);
        $this->assertSame(\context_course::instance($other->id)->id, $table->get_context()->id);
        $this->assertFalse($table->has_capability(), 'and not another course\'s');

        $table = $this->scoped_table(null);
        $this->assertInstanceOf(\context_system::class, $table->get_context());
        $this->assertFalse($table->has_capability(), 'nor the site\'s');

        $bare = new all_notices('bare');
        $this->assertInstanceOf(\context_system::class, $bare->get_context(), 'no filterset at all is the site');
        $this->assertFalse($bare->has_capability());
    }

    /**
     * The site list says which course a course notice belongs to; a course list carries its course in every link.
     */
    public function test_the_site_list_names_the_course_and_the_course_list_keeps_it_in_its_links(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Astronomy 101']);
        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $generator->create_notice(['title' => 'mine', 'courseid' => $course->id]);
        $generator->create_notice(['title' => 'site']);

        $site = $this->scoped_table(null);
        $site->query_db(all_notices::PER_PAGE, false);
        $rows = [];
        foreach ($site->rawdata as $notice) {
            $rows[$notice->get('title')] = $site->format_row($notice);
        }
        $this->assertStringContainsString('Astronomy 101', $rows['mine']['title'], 'the site list names the course');
        $this->assertStringNotContainsString('Astronomy 101', $rows['site']['title'], 'a site notice names none');
        $this->assertStringNotContainsString('courseid=', $rows['mine']['actions'], 'site-list links stay site links');

        $mine = $this->scoped_table((int) $course->id);
        $mine->query_db(all_notices::PER_PAGE, false);
        $row = $mine->format_row(reset($mine->rawdata));
        $this->assertStringNotContainsString('Astronomy 101', $row['title'], 'a course list needs no chip');
        $this->assertStringContainsString('courseid=' . $course->id, $row['actions'], 'every action keeps the course');
        $mine->guess_base_url();
        $this->assertSame((int) $course->id, (int) $mine->baseurl->get_param('courseid'));
    }

    /**
     * An orphan is not offered Edit, which editnotice.php refuses it, and keeps every action that needs no form.
     *
     * The course is deleted directly, bypassing the before_course_deleted purge, which is how an
     * orphan arises. A live course notice on the same page is the control that Edit is offered at
     * all, and the title column labelling the orphan is the control that the row is the one meant.
     */
    public function test_an_orphan_is_not_offered_edit(): void {
        global $DB;

        $this->setAdminUser();
        set_config('allow_delete', 1, 'local_awareness');
        $live = $this->getDataGenerator()->create_course();
        $gone = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $control = $generator->create_notice(['title' => 'live', 'courseid' => $live->id]);
        $orphan = $generator->create_notice(['title' => 'orphan', 'courseid' => $gone->id]);
        $DB->delete_records('context', ['contextlevel' => CONTEXT_COURSE, 'instanceid' => $gone->id]);
        $DB->delete_records('course', ['id' => $gone->id]);
        \context_helper::reset_caches();
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(author_scope::of($orphan)->exists(), 'precondition: the course is gone');

        $table = $this->scoped_table(null);
        $table->query_db(all_notices::PER_PAGE, false);
        $rows = [];
        foreach ($table->rawdata as $notice) {
            $rows[$notice->get('title')] = $table->format_row($notice);
        }
        $edithref = static fn(awareness $notice): string => (new \moodle_url('/local/awareness/editnotice.php', [
            'noticeid' => (int) $notice->get('id'),
            'action' => 'edit',
            'sesskey' => sesskey(),
        ]))->out();

        $this->assertStringContainsString(
            'href="' . $edithref($control) . '"',
            $rows['live']['actions'],
            'a live notice is offered Edit'
        );
        $this->assertStringContainsString(get_string('manage:scope:orphan', 'local_awareness'), $rows['orphan']['title']);
        $this->assertStringNotContainsString('action=edit', $rows['orphan']['actions'], 'an orphan is not offered Edit');
        foreach (['disable', 'recalculate', 'unconfirmedreset', 'unconfirmeddelete'] as $action) {
            $this->assertStringContainsString('action=' . $action, $rows['orphan']['actions'], "an orphan keeps {$action}");
        }
        $this->assertStringContainsString(
            'data-noticeid="' . $orphan->get('id') . '"',
            $rows['orphan']['actions'],
            'an orphan keeps its preview'
        );
    }

    /**
     * A user holding the given capabilities in a context, through a role of their own.
     *
     * @param \context $context Where the role is assigned and the capabilities allowed.
     * @param array $capabilities The capabilities the role allows.
     * @return \stdClass The user.
     */
    private function user_with(\context $context, array $capabilities): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context->id, true);
        }
        if ($context->contextlevel == CONTEXT_COURSE) {
            // A course role counts only with a place in the course ({@see helper::require_author()}).
            $this->getDataGenerator()->enrol_user($user->id, $context->instanceid, 0);
        }
        role_assign($roleid, $user->id, $context->id);

        return $user;
    }

    /**
     * The action menu the current user gets on the only row of a course list.
     *
     * @param int $courseid The course.
     * @return string The rendered menu.
     */
    private function actions_on_course_list(int $courseid): string {
        $table = $this->scoped_table($courseid);
        $table->query_db(all_notices::PER_PAGE, false);

        return $table->format_row(reset($table->rawdata))['actions'];
    }

    /**
     * The two report pages of a notice, as the escaped href the menu carries.
     *
     * @param int $noticeid The notice.
     * @return array The acknowledged report's href and the dismissed report's.
     */
    private function report_hrefs(int $noticeid): array {
        return [
            (new \moodle_url('/local/awareness/report/acknowledged_systemreport.php', ['noticeid' => $noticeid]))->out(),
            (new \moodle_url('/local/awareness/report/dismissed_systemreport.php', ['noticeid' => $noticeid]))->out(),
        ];
    }

    /**
     * A reports-only viewer sees the course list, with the reports and the preview and none of the verbs.
     *
     * The report links lead to the report pages themselves, which gate on the reports verb: the
     * viewer is asserted to pass that gate and to fail the manage gate editnotice.php applies, so a
     * report link routed through editnotice.php would be a link to a permission error. Nothing in
     * the viewer's menu may go to editnotice.php at all.
     */
    public function test_a_reports_only_viewer_gets_a_read_only_list(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $notice = $generator->create_notice(['title' => 'mine', 'courseid' => $course->id, 'reqack' => 1]);
        $noticeid = (int) $notice->get('id');
        $reader = $this->user_with(\context_course::instance($course->id), ['local/awareness:viewreportscourse']);

        $this->setUser($reader);
        $this->assertFalse(
            helper::require_author(author_scope::of($notice), 'manage', false),
            'precondition: editnotice.php would refuse this viewer'
        );
        $this->assertSame(
            $noticeid,
            (int) helper::resolve_notice_as_author($noticeid, 'viewreports')->get('id'),
            'precondition: the report pages admit this viewer'
        );

        $this->assertTrue($this->scoped_table((int) $course->id)->has_capability(), 'the reports capability opens the list');
        $actions = $this->actions_on_course_list((int) $course->id);
        foreach ($this->report_hrefs($noticeid) as $href) {
            $this->assertStringContainsString('href="' . $href . '"', $actions, 'each report link goes to its report page');
        }
        $this->assertStringNotContainsString('editnotice.php', $actions, 'nothing a reader is offered needs the manage verb');
        $this->assertStringContainsString(get_string('notice:preview', 'local_awareness'), $actions);
    }

    /**
     * The report links follow the reports capability, not the manage one.
     *
     * An author holding only the course manage capability is offered the verbs and no report, since
     * managecourse does not read reports and the report pages would refuse them. The author who
     * also holds the course reports capability is the control that this notice offers reports at
     * all, and that an author gets them from the same report pages.
     */
    public function test_the_report_links_follow_the_reports_capability(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $notice = $generator->create_notice(['title' => 'mine', 'courseid' => $course->id, 'reqack' => 1]);
        [$ackhref, $dishref] = $this->report_hrefs((int) $notice->get('id'));

        $this->setUser($this->user_with($context, ['local/awareness:managecourse']));
        $actions = $this->actions_on_course_list((int) $course->id);
        $this->assertStringContainsString('action=edit', $actions, 'the author is offered the verbs');
        $this->assertStringNotContainsString('systemreport.php', $actions, 'and no report they may not read');
        $this->assertStringNotContainsString(get_string('report:button:ack', 'local_awareness'), $actions);
        $this->assertStringNotContainsString(get_string('report:button:dis', 'local_awareness'), $actions);

        $this->setUser($this->user_with($context, ['local/awareness:managecourse', 'local/awareness:viewreportscourse']));
        $actions = $this->actions_on_course_list((int) $course->id);
        $this->assertStringContainsString('action=edit', $actions);
        $this->assertStringContainsString('href="' . $ackhref . '"', $actions, 'an author who reads reports is offered them');
        $this->assertStringContainsString('href="' . $dishref . '"', $actions);
    }

    /**
     * An empty list offers the create button to an author and to nobody else.
     *
     * The empty-state message is asserted for both viewers, so the absence of the button for the
     * reader is the absence of the button and not of the whole empty state.
     */
    public function test_the_empty_list_offers_create_only_to_an_author(): void {
        global $PAGE;

        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_url(new \moodle_url('/local/awareness/managenotice.php', ['courseid' => $course->id]));
        $context = \context_course::instance($course->id);
        $message = get_string('manage:empty:none', 'local_awareness');
        $createlabel = get_string('notice:create', 'local_awareness');

        $this->setUser($this->user_with($context, ['local/awareness:viewreportscourse']));
        $html = $PAGE->get_renderer('local_awareness')->render($this->scoped_table((int) $course->id));
        $this->assertStringContainsString($message, $html, 'the empty state rendered');
        $this->assertStringNotContainsString('editnotice.php', $html, 'a reader is offered nothing to create');
        $this->assertStringNotContainsString($createlabel, $html);

        $this->setUser($this->user_with($context, ['local/awareness:managecourse']));
        $html = $PAGE->get_renderer('local_awareness')->render($this->scoped_table((int) $course->id));
        $this->assertStringContainsString($message, $html);
        $this->assertStringContainsString('editnotice.php', $html, 'an author is: the control');
        $this->assertStringContainsString($createlabel, $html);
    }

    /**
     * The "competing" filter on a course list keeps to that course's competing notices.
     *
     * A clashing pair in another course and a clashing site notice are seeded beside the course's
     * own pair, so a filter that resolved the site's clashing ids and forgot the course fails.
     */
    public function test_the_competing_filter_on_a_course_list_keeps_to_the_course(): void {
        $this->setAdminUser();
        $mine = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_awareness');
        $seed = [
            'mine a' => $mine->id,
            'mine b' => $mine->id,
            'theirs a' => $other->id,
            'theirs b' => $other->id,
            'site a' => 0,
            'site b' => 0,
        ];
        foreach ($seed as $title => $courseid) {
            $generator->create_notice([
                'title' => $title,
                'courseid' => $courseid,
                'pathmatch' => '/my/%',
                'resetinterval' => WEEKSECS,
            ]);
        }

        $table = $this->scoped_table((int) $mine->id);
        $filterset = $table->get_filterset();
        $filterset->add_filter(new string_filter('status', filter::JOINTYPE_ANY, [all_notices_filterset::STATUS_CLASH]));
        $table->set_filterset($filterset);

        $this->assertSame(['mine a', 'mine b'], $this->titles_of($table));
    }

    /**
     * A window no moment satisfies is not called scheduled: nobody will ever see the notice.
     *
     * The editor refuses such dates now, but the rows saved before still hold them. The notice
     * scheduled in order is the control.
     */
    public function test_a_window_that_never_opens_is_not_called_scheduled(): void {
        $now = time();
        $method = new \ReflectionMethod(all_notices::class, 'col_validity');
        $table = new all_notices('test', new \moodle_url('/local/awareness/managenotice.php'));
        $label = fn(int $start, int $end): string => $method->invoke(
            $table,
            $this->notice(['timestart' => $start, 'timeend' => $end])
        );
        $never = get_string('notice:validity:never', 'local_awareness');
        $scheduled = get_string('notice:validity:scheduled', 'local_awareness');

        foreach ([$now + DAYSECS, $now + WEEKSECS] as $end) {
            $cell = $label($now + WEEKSECS, $end);
            $this->assertStringContainsString($never, $cell);
            $this->assertStringNotContainsString($scheduled, $cell);
        }
        $cell = $label($now + DAYSECS, $now + WEEKSECS);
        $this->assertStringContainsString($scheduled, $cell);
        $this->assertStringNotContainsString($never, $cell);
    }

    /**
     * A notice is found under the validity its own row shows, under no other, and counted there once.
     *
     * Every shape of the window is tried, the bounds far enough from now for the clock not to matter.
     */
    public function test_the_validity_filter_agrees_with_the_badge(): void {
        $now = time();
        $points = [0, $now - WEEKSECS, $now - DAYSECS, $now + DAYSECS, $now + WEEKSECS];
        $labels = [
            all_notices_filterset::VALIDITY_PERMANENT => 'notice:validity:permanent',
            all_notices_filterset::VALIDITY_CURRENT => 'notice:validity:current',
            all_notices_filterset::VALIDITY_SCHEDULED => 'notice:validity:scheduled',
            all_notices_filterset::VALIDITY_EXPIRED => 'notice:validity:expired',
            all_notices_filterset::VALIDITY_NEVER => 'notice:validity:never',
        ];
        $this->assertEqualsCanonicalizing(all_notices_filterset::validity_values(), array_keys($labels));

        $method = new \ReflectionMethod(all_notices::class, 'col_validity');
        $table = new all_notices('test', new \moodle_url('/local/awareness/managenotice.php'));
        $shown = array_fill_keys(array_keys($labels), []);
        foreach ($points as $i => $start) {
            foreach ($points as $j => $end) {
                $cell = $method->invoke($table, $this->notice([
                    'title' => "Window {$i}-{$j}",
                    'timestart' => $start,
                    'timeend' => $end,
                ]));
                $matching = array_filter(
                    $labels,
                    static fn(string $key): bool => str_contains($cell, get_string($key, 'local_awareness'))
                );
                $this->assertCount(1, $matching, "Window {$i}-{$j} shows " . implode(', ', $matching));
                $shown[array_key_first($matching)][] = "Window {$i}-{$j}";
            }
        }

        foreach ($shown as $validity => $expected) {
            $this->assertNotEmpty($expected, "no window reads {$validity}, so its filter is not tried");
            [$titles, $total] = $this->query(['validity' => $validity], 0, 100);
            $this->assertEqualsCanonicalizing($expected, $titles, $validity);
            $this->assertSame(count($expected), $total, $validity);
        }
    }
}
