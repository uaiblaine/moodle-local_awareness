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

namespace local_awareness\task;

use local_awareness\audience\estimator;
use local_awareness\local\author_scope;
use local_awareness\local\plaintext;
use local_awareness\persistent\audience_job;

/**
 * Ad-hoc task that resolves a queued audience-estimate job.
 *
 * Custom data: {jobid: string}
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class estimate_audience extends \core\task\adhoc_task {
    /**
     * Name shown in the task logs and the adhoc task list; core derives one from the class otherwise.
     *
     * @return string
     * @throws \coding_exception
     */
    #[\Override]
    public function get_name(): string {
        return get_string('task_estimate_audience', 'local_awareness');
    }

    /**
     * Run the task.
     */
    #[\Override]
    public function execute() {
        $data = $this->get_custom_data();
        $jobid = isset($data->jobid) ? (string) $data->jobid : '';
        if ($jobid === '') {
            mtrace('local_awareness: estimate_audience invoked without jobid');
            return;
        }

        $job = audience_job::get_record(['jobid' => $jobid]);
        if (!$job) {
            mtrace("local_awareness: audience job {$jobid} not found, skipping");
            return;
        }

        // Idempotent: if the job has already been processed, do nothing.
        if ($job->get('status') !== audience_job::STATUS_PENDING) {
            mtrace("local_awareness: audience job {$jobid} already in status {$job->get('status')}, skipping");
            return;
        }

        $counted = self::resolve($job);

        /*
         * Notified here rather than in resolve(), because this is the asynchronous path: a small
         * site resolves the same job inline during the request, where a message would be noise. Only
         * a count the notice holds is announced: the message sends the author to the list to read it.
         */
        if ($counted !== null) {
            self::notify($job);
        }
    }

    /**
     * Tell the person who asked that their estimate is ready.
     *
     * A messaging failure is logged, not thrown: the estimate is already stored, and a throwing
     * task would only be marked failed and retried.
     *
     * @param audience_job $job A completed job carrying a notice id.
     * @return void
     */
    private static function notify(audience_job $job): void {
        global $DB;

        $notice = \local_awareness\persistent\awareness::get_record(['id' => (int) $job->get('noticeid')]);
        $user = $DB->get_record('user', ['id' => (int) $job->get('userid'), 'deleted' => 0]);
        if (!$notice || !$user) {
            return;
        }

        /*
         * The plain spelling, in the notice's own context: the message is FORMAT_PLAIN, so the title
         * is filtered (a multilang title keeps one language) and never escaped. A course notice
         * whose course is gone is formatted at the system context.
         */
        $scope = author_scope::of($notice);
        $context = $scope->is_site()
            ? \context_system::instance()
            : (\context_course::instance($scope->get_courseid(), IGNORE_MISSING) ?: \context_system::instance());
        $data = (object) [
            'title' => plaintext::format($notice->get('title'), $context),
            'count' => (int) $job->get('resultcount'),
        ];

        $message = new \core\message\message();
        $message->component = 'local_awareness';
        $message->name = 'audience_estimate_ready';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string('message:audience_ready:subject', 'local_awareness', $data);
        $message->fullmessage = get_string('message:audience_ready:body', 'local_awareness', $data);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        // The list the notice is in: a course author cannot open the site's.
        $listparams = $scope->is_site() ? [] : ['courseid' => $scope->get_courseid()];
        $message->contexturl = (new \moodle_url('/local/awareness/managenotice.php', $listparams))->out(false);
        $message->contexturlname = get_string($scope->is_site() ? 'setting:managenotice' : 'coursenotices', 'local_awareness');

        try {
            message_send($message);
        } catch (\Throwable $e) {
            mtrace("local_awareness: could not notify user {$user->id} about audience job "
                . $job->get('jobid') . ': ' . $e->getMessage());
        }
    }

    /**
     * Run a pending job's estimate and record the outcome on it.
     *
     * Public and static because small sites resolve inline, from the estimate_audience web service
     * and from notice_audience::refresh(), rather than waiting for cron. Every caller must produce
     * the same stored job, so there is one body; it owns the try/catch, so an inline caller cannot
     * turn a failed estimate into a failed request.
     *
     * @param audience_job $job A job in pending status.
     * @return \local_awareness\persistent\awareness|null The notice whose count is stored, as
     *         {@see \local_awareness\audience\notice_audience::record()} returns it.
     */
    public static function resolve(audience_job $job): ?\local_awareness\persistent\awareness {
        try {
            $criteria = json_decode($job->get('criteria'), true);
            if (!is_array($criteria)) {
                $criteria = [];
            }
            /*
             * The per-rule breakdown is drawn only by the editor's panel, whose jobs carry no
             * notice. A job refreshing a saved notice's count asks for the total alone, which skips
             * one conditional SUM column per rule in the estimate query.
             */
            $withbreakdown = (int) $job->get('noticeid') <= 0;
            // From core's container rather than new, so a test can substitute an estimator that fails.
            // The container hands out one shared instance, which is safe while the estimator keeps no state.
            $result = \core\di::get(estimator::class)->estimate($criteria, $withbreakdown);
            $job->set('resultcount', (int) $result['count']);
            $job->set('breakdown', json_encode($result['breakdown']));
            $job->set('status', audience_job::STATUS_READY);
        } catch (\Throwable $e) {
            $job->set('status', audience_job::STATUS_ERROR);
            $job->set('errormsg', $e->getMessage());
        }

        $job->set('timecompleted', time());
        $job->update();

        // A job raised about a saved notice carries its answer back to that notice; one raised from
        // the editor about an unsaved form has no notice to carry it to, and record() says so.
        return \local_awareness\audience\notice_audience::record($job);
    }
}
