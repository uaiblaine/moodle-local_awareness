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

use local_awareness\audience\estimator;
use local_awareness\audience\live_mode;
use local_awareness\audience\notice_audience;
use local_awareness\persistent\audience_job;
use local_awareness\persistent\awareness;
use local_awareness\task\estimate_audience as estimate_audience_task;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the audience size stored against a saved notice.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\audience\notice_audience::class)]
final class audience_notice_audience_test extends \advanced_testcase {
    /**
     * Each test runs as the administrator, with the cached site user count forgotten.
     */
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->setAdminUser();
        live_mode::reset_cache();
    }

    /**
     * Build the form data a notice is saved from.
     *
     * @param array $overrides Fields to set on top of the minimum.
     * @return \stdClass
     */
    private function form_data(array $overrides = []): \stdClass {
        return (object) ($overrides + [
            'title' => 'Notice',
            'content' => 'Body',
            'contentformat' => FORMAT_HTML,
            'cohorts' => '',
            'reqack' => 0,
            'reqcourse' => 0,
            'enabled' => 1,
            'resetinterval' => 0,
            'timestart' => 0,
            'timeend' => 0,
            'forcelogout' => 0,
            'pathmatch' => '',
        ]);
    }

    /**
     * Saving a notice on a small site leaves its audience size stored and current.
     */
    public function test_saving_stores_the_audience_size(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');

        $state = helper::create_new_notice($this->form_data(['title' => 'Everyone']));

        $this->assertSame(notice_audience::STATE_CURRENT, $state);

        $notice = awareness::get_record(['title' => 'Everyone']);
        $this->assertNotNull($notice->get('audiencecount'));
        $this->assertGreaterThan(0, (int) $notice->get('audiencecomputed'));
        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::state_of($notice));
    }

    /**
     * The criteria a saved notice yields must hash the same as the form it was saved from.
     *
     * If these two ever drift, every notice is "stale" the instant it is saved and every save
     * recomputes — a silent, permanent cost rather than a visible failure.
     */
    public function test_a_saved_notice_hashes_to_what_it_was_saved_with(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');
        $cohort = $this->getDataGenerator()->create_cohort();

        helper::create_new_notice($this->form_data([
            'title' => 'Cohort notice',
            'cohorts' => [$cohort->id],
            'pathmatch' => '/my/',
            'filter_role' => [],
            'filter_category' => [],
        ]));

        $notice = awareness::get_record(['title' => 'Cohort notice']);
        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::state_of($notice));
        $this->assertSame(notice_audience::hash_for($notice), $notice->get('audiencehash'));
    }

    /**
     * Saving a course notice joins the job the editor raised for the same form.
     *
     * Under a course scope the editor's web service leaves the forced page reach out of the
     * question, so the saved notice must hash without it too, or the save queues a second estimate
     * of the same thing. The notice's stored reach is asserted first: it is what the two used to
     * disagree about.
     */
    public function test_a_course_notice_joins_the_editor_s_job(): void {
        global $DB;

        set_config('audience_sync_limit', 0, 'local_awareness');
        live_mode::reset_cache();
        $course = $this->getDataGenerator()->create_course();

        $_POST['sesskey'] = sesskey();
        $response = \core_external\external_api::call_external_function(
            'local_awareness_estimate_audience',
            ['criteria' => json_encode([]), 'courseid' => (int) $course->id],
            false
        );
        $this->assertFalse($response['error']);
        $editorjob = audience_job::get_record(['jobid' => $response['data']['jobid']]);
        $this->assertSame(audience_job::STATUS_PENDING, $editorjob->get('status'));

        $state = helper::create_new_notice(
            $this->form_data(['title' => 'Course notice']),
            \local_awareness\local\author_scope::course((int) $course->id)
        );

        $notice = awareness::get_record(['title' => 'Course notice']);
        $this->assertSame(\local_awareness\local\author_scope::COURSE_PATHMATCH, $notice->get('pathmatch'));
        $this->assertSame(notice_audience::STATE_PENDING, $state);
        $this->assertSame($editorjob->get('criteriahash'), notice_audience::hash_for($notice));
        $this->assertSame(1, $DB->count_records(audience_job::TABLE), 'the save queued a second estimate');
        $joined = audience_job::get_record(['jobid' => $editorjob->get('jobid')]);
        $this->assertSame((int) $notice->get('id'), (int) $joined->get('noticeid'));
    }

    /**
     * A site notice keeps its page reach in the criteria, as the editor's web service does at the site.
     *
     * The control for the course case: the reach is dropped for the course scope alone.
     */
    public function test_a_site_notice_keeps_its_page_reach_in_the_criteria(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');

        helper::create_new_notice($this->form_data(['title' => 'Dashboard', 'pathmatch' => '/my/']));
        $notice = awareness::get_record(['title' => 'Dashboard']);

        $this->assertSame('/my/', notice_audience::criteria_for($notice)['pathmatch'] ?? null);
    }

    /**
     * An estimate that fails during the request is reported as failed, and stores nothing.
     *
     * resolve() swallows the failure into the job, so only the job's status can tell. A job whose
     * criteria the estimator cannot read is the failure; the same notice's own criteria are the
     * control that the path reports a computed count as current.
     */
    public function test_a_failed_inline_estimate_is_reported_as_an_error(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');
        helper::create_new_notice($this->form_data(['title' => 'Counted']));
        $notice = awareness::get_record(['title' => 'Counted']);
        $count = $notice->get('audiencecount');
        $computed = $notice->get('audiencecomputed');
        $this->assertNotNull($count, 'the notice starts with a stored count');

        $job = $this->job_for($notice, json_encode(['cohorts' => 'not a list']));
        $this->assertSame(notice_audience::STATE_ERROR, notice_audience::resolve_inline($job));
        $this->assertSame(audience_job::STATUS_ERROR, $job->get('status'));
        $reread = awareness::get_record(['id' => $notice->get('id')]);
        $this->assertSame($count, $reread->get('audiencecount'));
        $this->assertSame($computed, $reread->get('audiencecomputed'));

        $control = $this->job_for($notice, json_encode(notice_audience::criteria_for($notice)));
        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::resolve_inline($control));
        $this->assertSame(audience_job::STATUS_READY, $control->get('status'));
    }

    /**
     * refresh() reports an inline estimate that failed as an error, and one that succeeded as current.
     *
     * A stored notice's criteria pass through estimator::normalise(), so no real notice makes the
     * estimate throw; the estimator is replaced in core's DI container instead, which is where
     * estimate_audience::resolve() takes it from. Putting the real estimator back and refreshing the
     * same notice is the control.
     */
    public function test_refresh_reports_a_failed_inline_estimate_as_an_error(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');
        helper::create_new_notice($this->form_data(['title' => 'Counted']));
        $notice = awareness::get_record(['title' => 'Counted']);
        $count = $notice->get('audiencecount');
        $computed = $notice->get('audiencecomputed');
        $this->assertNotNull($count, 'the notice starts with a stored count');
        $this->assertTrue(live_mode::is_live(), 'the refresh resolves during the request');

        $failing = $this->createStub(estimator::class);
        $failing->method('estimate')->willThrowException(new \dml_read_exception('estimate failed'));
        \core\di::set(estimator::class, $failing);

        $this->assertSame(notice_audience::STATE_ERROR, notice_audience::refresh($notice, true));
        $jobs = audience_job::get_records(['noticeid' => (int) $notice->get('id')], 'id', 'DESC');
        $this->assertSame(audience_job::STATUS_ERROR, reset($jobs)->get('status'));
        $reread = awareness::get_record(['id' => $notice->get('id')]);
        $this->assertSame($count, $reread->get('audiencecount'));
        $this->assertSame($computed, $reread->get('audiencecomputed'));

        \core\di::set(estimator::class, new estimator());
        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::refresh($reread, true));
        $jobs = audience_job::get_records(['noticeid' => (int) $notice->get('id')], 'id', 'DESC');
        $this->assertSame(audience_job::STATUS_READY, reset($jobs)->get('status'));
    }

    /**
     * A pending job raised for a saved notice, with the given criteria.
     *
     * @param awareness $notice The notice.
     * @param string $criteria The criteria JSON the job carries.
     * @return audience_job
     */
    private function job_for(awareness $notice, string $criteria): audience_job {
        global $USER;

        $job = new audience_job(0, (object) [
            'jobid' => audience_job::new_jobid(),
            'userid' => (int) $USER->id,
            'noticeid' => (int) $notice->get('id'),
            'criteriahash' => notice_audience::hash_for($notice),
            'criteria' => $criteria,
            'status' => audience_job::STATUS_PENDING,
        ]);
        $job->create();

        return $job;
    }

    /**
     * Changing a filter makes the stored count stale rather than merely old.
     *
     * The control is the title-only edit: it must not recompute, which is what keeps an edit to a
     * title from costing a scan of every user on a large site.
     */
    public function test_changing_filters_marks_the_count_stale_and_leaving_them_does_not(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');
        // Updates are refused outright without this: allow_update defaults to 0 and gates the save.
        set_config('allow_update', 1, 'local_awareness');
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $this->getDataGenerator()->create_user()->id);

        helper::create_new_notice($this->form_data(['title' => 'Notice']));
        $notice = awareness::get_record(['title' => 'Notice']);
        $firsthash = $notice->get('audiencehash');
        $firstcomputed = (int) $notice->get('audiencecomputed');

        // A title-only edit changes nothing the count depends on.
        $state = helper::update_notice($notice, $this->form_data(['title' => 'Renamed', 'id' => $notice->get('id')]));
        $this->assertSame(notice_audience::STATE_CURRENT, $state);
        $reread = awareness::get_record(['id' => $notice->get('id')]);
        $this->assertSame($firsthash, $reread->get('audiencehash'));
        $this->assertSame($firstcomputed, (int) $reread->get('audiencecomputed'));

        /*
         * Now change a filter, but do it behind the save so the stored hash is left describing the
         * old criteria — which is exactly the state the column has to report honestly.
         */
        $reread->set('cohorts', [(string) $cohort->id]);
        $reread->update();
        $this->assertSame(notice_audience::STATE_STALE, notice_audience::state_of($reread));
    }

    /**
     * On a large site the estimate is queued, and the queued job knows which notice it is for.
     */
    public function test_a_large_site_queues_the_estimate_against_the_notice(): void {
        global $DB;

        set_config('audience_sync_limit', 1, 'local_awareness');
        live_mode::reset_cache();

        $state = helper::create_new_notice($this->form_data(['title' => 'Queued']));

        $this->assertSame(notice_audience::STATE_PENDING, $state);

        $notice = awareness::get_record(['title' => 'Queued']);
        $this->assertNull($notice->get('audiencecount'), 'nothing is stored until the worker runs');
        $this->assertSame(notice_audience::STATE_PENDING, notice_audience::state_of($notice));

        $job = audience_job::get_record(['noticeid' => (int) $notice->get('id')]);
        $this->assertNotEmpty($job);
        $this->assertSame(1, $DB->count_records(
            'task_adhoc',
            ['classname' => '\\local_awareness\\task\\estimate_audience']
        ));
    }

    /**
     * Running the queued job writes the count back to the notice and notifies whoever asked.
     */
    public function test_the_queued_job_records_the_count_and_notifies(): void {
        set_config('audience_sync_limit', 1, 'local_awareness');
        live_mode::reset_cache();

        helper::create_new_notice($this->form_data(['title' => 'Queued']));
        $notice = awareness::get_record(['title' => 'Queued']);
        $job = audience_job::get_record(['noticeid' => (int) $notice->get('id')]);

        $sink = $this->redirectMessages();
        $task = new estimate_audience_task();
        $task->set_custom_data(['jobid' => $job->get('jobid')]);
        $task->execute();

        $updated = awareness::get_record(['id' => (int) $notice->get('id')]);
        $this->assertNotNull($updated->get('audiencecount'));
        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::state_of($updated));

        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Queued', $messages[0]->subject);
        $sink->close();
    }

    /**
     * The inline path stores the same result without messaging anyone.
     *
     * Notifying about work the author watched finish would be noise; the assertion is paired with
     * the queued case above, which proves the notification exists at all.
     */
    public function test_the_inline_path_does_not_notify(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');

        $sink = $this->redirectMessages();
        helper::create_new_notice($this->form_data(['title' => 'Immediate']));

        $notice = awareness::get_record(['title' => 'Immediate']);
        $this->assertNotNull($notice->get('audiencecount'));
        $this->assertCount(0, $sink->get_messages());
        $sink->close();
    }

    /**
     * A forced recalculation runs even when the stored count is already current.
     *
     * The site's population moves under a notice whose filters never change, so "up to date" is not
     * a reason to refuse the author who explicitly asked.
     */
    public function test_a_forced_refresh_recomputes_a_current_count(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');

        helper::create_new_notice($this->form_data(['title' => 'Notice']));
        $notice = awareness::get_record(['title' => 'Notice']);
        $before = (int) $notice->get('audiencecount');

        $this->getDataGenerator()->create_user();
        live_mode::reset_cache();

        // Control: without force there is nothing to do, so the count does not move.
        notice_audience::refresh($notice);
        $unchanged = awareness::get_record(['id' => (int) $notice->get('id')]);
        $this->assertSame($before, (int) $unchanged->get('audiencecount'));

        notice_audience::refresh($unchanged, true);
        $after = awareness::get_record(['id' => (int) $notice->get('id')]);
        $this->assertSame($before + 1, (int) $after->get('audiencecount'));
    }

    /**
     * A job about an unsaved form has no notice to write back to, and must not invent one.
     */
    public function test_a_job_without_a_notice_records_nothing(): void {
        $job = new audience_job(0, (object) [
            'jobid' => audience_job::new_jobid(),
            'userid' => 2,
            'criteriahash' => str_repeat('a', 64),
            'criteria' => '[]',
            'status' => audience_job::STATUS_PENDING,
        ]);
        $job->create();

        estimate_audience_task::resolve($job);

        $this->assertNull(notice_audience::record($job));
        $this->assertSame(audience_job::STATUS_READY, $job->get('status'));
    }

    /**
     * A notice deleted while its estimate was queued leaves the worker with nothing to record.
     */
    public function test_a_deleted_notice_is_survived(): void {
        set_config('audience_sync_limit', 1, 'local_awareness');
        live_mode::reset_cache();

        helper::create_new_notice($this->form_data(['title' => 'Doomed']));
        $notice = awareness::get_record(['title' => 'Doomed']);
        $job = audience_job::get_record(['noticeid' => (int) $notice->get('id')]);
        $notice->delete();

        $task = new estimate_audience_task();
        $task->set_custom_data(['jobid' => $job->get('jobid')]);
        $task->execute();

        $resolved = audience_job::get_record(['jobid' => $job->get('jobid')]);
        $this->assertSame(audience_job::STATUS_READY, $resolved->get('status'));
    }

    /**
     * Counting an audience is not an authoring act, so it must not look like one.
     *
     * core\persistent::update() stamps timemodified, which helper::must_reshow() reads as "the
     * author changed this", so record() writes around the persistent
     * ({@see \local_awareness\audience\notice_audience::record()}).
     *
     * The timestamps are forced into the past because must_reshow() compares with a strict `<`: a
     * stamp landing in the same second as the last view would go unnoticed.
     */
    public function test_recording_a_count_does_not_re_show_the_notice(): void {
        global $DB, $USER;

        set_config('audience_sync_limit', 100000, 'local_awareness');
        helper::create_new_notice($this->form_data(['title' => 'Counted', 'reqack' => 1]));
        $notice = awareness::get_record(['title' => 'Counted']);

        // Push the notice and the user's view of it into the past, so the comparison is real.
        $past = time() - 3600;
        $DB->set_field(awareness::TABLE, 'timemodified', $past, ['id' => $notice->get('id')]);
        $notice = awareness::get_record(['id' => $notice->get('id')]);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        helper::acknowledge_notice($notice);
        $DB->set_field('local_awareness_lastview', 'timemodified', $past + 1, ['noticeid' => $notice->get('id')]);
        unset($USER->viewednotices);

        // Control: settled, so the notice is not on offer. Without this the assertion below is free.
        $this->assertArrayNotHasKey($notice->get('id'), helper::retrieve_user_notices('/my/'));

        $this->setAdminUser();
        notice_audience::refresh($notice, true);

        $this->setUser($user);
        unset($USER->viewednotices);

        $this->assertArrayNotHasKey(
            $notice->get('id'),
            helper::retrieve_user_notices('/my/'),
            'Recalculating the audience must not put the notice back in front of somebody who settled it.'
        );
        // And the count really was written, or nothing was exercised.
        $reread = awareness::get_record(['id' => $notice->get('id')]);
        $this->assertNotNull($reread->get('audiencecount'));
        $this->assertSame($past, (int) $reread->get('timemodified'));
    }

    /**
     * A job already promised to one notice must not be taken over by another.
     *
     * refresh() finds an in-flight job by criteria hash, and two notices with the same filters hash
     * identically. Re-owning the job would leave the notice that raised it waiting for a result
     * never written to it ({@see \local_awareness\audience\notice_audience::refresh()}).
     */
    public function test_a_second_notice_does_not_steal_an_in_flight_job(): void {
        // Over the limit, so the work is queued rather than resolved during the request.
        $this->getDataGenerator()->create_user();
        set_config('audience_sync_limit', 1, 'local_awareness');
        live_mode::reset_cache();

        helper::create_new_notice($this->form_data(['title' => 'First']));
        $first = awareness::get_record(['title' => 'First']);
        $firstjob = audience_job::get_record(['noticeid' => $first->get('id')]);
        $this->assertNotFalse($firstjob, 'The first notice must own a queued job for this to mean anything.');

        // A second notice with identical criteria, so it hashes the same.
        helper::create_new_notice($this->form_data(['title' => 'Second']));
        $second = awareness::get_record(['title' => 'Second']);

        $reread = audience_job::get_record(['jobid' => $firstjob->get('jobid')]);
        $this->assertSame(
            (int) $first->get('id'),
            (int) $reread->get('noticeid'),
            'The first notice\'s job must still belong to the first notice.'
        );

        // Control: the second notice is not left without one either.
        $secondjob = audience_job::get_record(['noticeid' => $second->get('id')]);
        $this->assertNotFalse($secondjob, 'The second notice needs a job of its own, not none at all.');
        $this->assertNotSame($firstjob->get('jobid'), $secondjob->get('jobid'));
    }

    /**
     * A save joins only the editor's job its own author raised.
     *
     * The job's user is who is told the result, with the saved notice's title, and the criteria
     * hash names no author: the save of another author whose filters hash the same must queue a job
     * of its own and leave the first author's draft job alone. The control that a save does join
     * its author's own job is test_a_course_notice_joins_the_editor_s_job().
     */
    public function test_another_author_s_save_does_not_claim_an_editor_s_job(): void {
        global $DB;

        set_config('audience_sync_limit', 0, 'local_awareness');
        live_mode::reset_cache();

        $_POST['sesskey'] = sesskey();
        $response = \core_external\external_api::call_external_function(
            'local_awareness_estimate_audience',
            ['criteria' => json_encode([])],
            false
        );
        $this->assertFalse($response['error']);
        $editorjob = audience_job::get_record(['jobid' => $response['data']['jobid']]);
        $this->assertSame(audience_job::STATUS_PENDING, $editorjob->get('status'));

        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id);
        $this->setUser($manager);
        $state = helper::create_new_notice($this->form_data(['title' => 'Manager notice']));

        $notice = awareness::get_record(['title' => 'Manager notice']);
        $this->assertSame(notice_audience::STATE_PENDING, $state);
        $this->assertSame($editorjob->get('criteriahash'), notice_audience::hash_for($notice), 'the two must hash alike');
        $reread = audience_job::get_record(['jobid' => $editorjob->get('jobid')]);
        $this->assertEmpty($reread->get('noticeid'), 'another author\'s save claimed the editor\'s job');
        $own = audience_job::get_record(['noticeid' => $notice->get('id')]);
        $this->assertSame((int) $manager->id, (int) $own->get('userid'));
        $this->assertSame(2, $DB->count_records(audience_job::TABLE));
    }

    /**
     * A save lets the notice go before its audience is counted.
     *
     * Counting reads every user of the site, and whoever else acts on the notice would wait for it.
     */
    public function test_the_audience_is_counted_after_the_save_lets_the_notice_go(): void {
        global $CFG;

        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        set_config('allow_update', 1, 'local_awareness');
        set_config('audience_sync_limit', 100000, 'local_awareness');
        helper::create_new_notice($this->form_data(['title' => 'Counted']));
        $notice = awareness::get_record(['title' => 'Counted']);
        $id = (int) $notice->get('id');

        $free = [];
        $counting = $this->createStub(estimator::class);
        $counting->method('estimate')->willReturnCallback(static function () use ($id, &$free): array {
            $lock = \core\lock\lock_config::get_lock_factory('local_awareness_notice')->get_lock('notice' . $id, 0);
            $free[] = (bool) $lock;
            if ($lock) {
                $lock->release();
            }
            return ['count' => 41, 'breakdown' => [], 'context_only_filters' => []];
        });
        \core\di::set(estimator::class, $counting);

        $cohort = $this->getDataGenerator()->create_cohort();
        $state = helper::update_notice($notice, $this->form_data(['title' => 'Counted', 'cohorts' => [(int) $cohort->id]]));

        $this->assertSame([true], $free, 'the notice was held while its audience was counted');
        $this->assertSame(notice_audience::STATE_CURRENT, $state);
        $this->assertSame(41, (int) awareness::get_record(['id' => $id])->get('audiencecount'), 'the count was stored');
    }

    /**
     * A count is stored only while no action holds the notice.
     *
     * An action writes the whole row it read, so a count stored between its read and its write was put
     * back to the old one. Held by an action, the count is not stored and the author is told; once the
     * notice is free it is.
     */
    public function test_a_count_is_not_stored_under_an_action_on_the_notice(): void {
        global $CFG, $DB;

        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        set_config('audience_sync_limit', 100000, 'local_awareness');
        helper::create_new_notice($this->form_data(['title' => 'Counted']));
        $notice = awareness::get_record(['title' => 'Counted']);
        $id = (int) $notice->get('id');
        $counting = $this->createStub(estimator::class);
        $counting->method('estimate')->willReturn(['count' => 41, 'breakdown' => [], 'context_only_filters' => []]);
        \core\di::set(estimator::class, $counting);
        $row = $DB->get_record('local_awareness', ['id' => $id], '*', MUST_EXIST);
        $this->assertNotEquals(41, $row->audiencecount, 'precondition');

        $action = \core\lock\lock_config::get_lock_factory('local_awareness_notice')->get_lock('notice' . $id, 0);
        $this->assertNotFalse($action, 'precondition: an action holds the notice');
        $state = notice_audience::refresh($notice, true);
        $after = $DB->get_record('local_awareness', ['id' => $id], '*', MUST_EXIST);
        $action->release();
        $this->assertEquals($row, $after, 'a count was stored under the action');
        $this->assertSame(notice_audience::STATE_ERROR, $state, 'a count that was not stored is reported as one');

        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::refresh($notice, true));
        $this->assertSame(41, (int) $DB->get_field('local_awareness', 'audiencecount', ['id' => $id], MUST_EXIST));
    }

    /**
     * The count of an earlier rule does not replace the count of the rule the notice has now.
     *
     * Counted outside the notice's lock, two saves may finish in the other order.
     */
    public function test_a_late_count_of_an_earlier_rule_does_not_replace_the_current_one(): void {
        set_config('audience_sync_limit', 100000, 'local_awareness');
        helper::create_new_notice($this->form_data(['title' => 'Counted']));
        $notice = awareness::get_record(['title' => 'Counted']);
        $id = (int) $notice->get('id');
        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::state_of($notice), 'precondition');
        $count = (int) $notice->get('audiencecount');
        $job = static function (string $hash) use ($id): audience_job {
            $job = new audience_job(0, (object) [
                'jobid' => audience_job::new_jobid(),
                'userid' => 2,
                'noticeid' => $id,
                'criteriahash' => $hash,
                'criteria' => '{}',
                'status' => audience_job::STATUS_READY,
                'resultcount' => 41,
                'timecompleted' => time(),
            ]);
            $job->create();
            return $job;
        };

        notice_audience::record($job(estimator::hash(['cohorts' => [1]])));
        $kept = new awareness($id);
        $this->assertSame($count, (int) $kept->get('audiencecount'));
        $this->assertSame(notice_audience::STATE_CURRENT, notice_audience::state_of($kept));

        // The control: a count of the rule the notice has is stored.
        notice_audience::record($job(notice_audience::hash_for($kept)));
        $this->assertSame(41, (int) (new awareness($id))->get('audiencecount'));
    }
}
