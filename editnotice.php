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

/**
 * Create or edit a notice, and run the manage list's per-notice actions.
 *
 * @package    local_awareness
 * @copyright  Catalyst IT
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_awareness\form\notice_form;
use local_awareness\helper;
use local_awareness\local\author_scope;
use local_awareness\output\editor_page;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$courseid = optional_param('courseid', 0, PARAM_INT);
$noticeid = optional_param('noticeid', 0, PARAM_INT);
$action = optional_param('action', 'create', PARAM_TEXT);

/*
 * Two modes, one page, and two scopes to tell apart. The URL's scope is gated first, before the
 * notice is looked up, so a caller without the capability is refused before learning whether an
 * id exists. The notice's own scope is gated second, once it is resolved, and it wins: a page
 * never overrides where a stored notice belongs, whatever its URL says.
 */
$requested = author_scope::for_request(null, $courseid);
if ($requested->is_site()) {
    admin_externalpage_setup('local_awareness_managenotice');
    helper::require_author($requested, 'manage');
    $PAGE->set_context(context_system::instance());
} else if (!$requested->exists()) {
    // A link naming a deleted course, gated and answered as managenotice.php does, for this page's verb.
    require_login();
    if (helper::require_author($requested, 'manage', false)) {
        redirect(
            new moodle_url('/local/awareness/managenotice.php'),
            get_string('notification:coursenotfound', 'local_awareness'),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
    throw new moodle_exception('invalidcourseid');
} else {
    $course = get_course($requested->get_courseid());
    require_login($course);
    helper::require_author($requested, 'manage');
    $PAGE->set_context($requested->context());
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_title(get_string('notice:notice', 'local_awareness'));
    $PAGE->set_heading(format_string($course->fullname, true, ['context' => $requested->context()]));
}
$PAGE->navbar->add(get_string('notice:notice', 'local_awareness'));

// Enforce sesskey on any state-changing action to prevent CSRF.
$actionsrequiressesskey = [
    'disable', 'enable', 'unconfirmedreset', 'confirmedreset',
    'unconfirmeddelete', 'confirmeddelete', 'recalculate',
];
if ($_SERVER['REQUEST_METHOD'] === 'POST' || in_array($action, $actionsrequiressesskey, true)) {
    require_sesskey();
}

$requestedparams = $requested->is_site() ? [] : ['courseid' => $requested->get_courseid()];
$managenoticepage = new moodle_url('/local/awareness/managenotice.php', $requestedparams);
$thispage = new moodle_url('/local/awareness/editnotice.php', ['noticeid' => $noticeid, 'action' => $action] + $requestedparams);
$PAGE->set_url($thispage);
// The notice_editor module boots the editor's client modules; each reads what it needs from data
// attributes in its own markup.
$PAGE->requires->js_call_amd('local_awareness/notice_editor', 'init');

/*
 * The answer for a notice that is not there: when it is looked up, and when it was deleted after
 * that and before a write below could lock it. The list is the one of the scope known by then.
 */
$unlessgone = static function (\Closure $step) use (&$managenoticepage): mixed {
    try {
        return $step();
    } catch (moodle_exception $e) {
        if ($e->errorcode !== 'notification:noticedoesnotexist') {
            throw $e;
        }
        redirect(
            $managenoticepage,
            get_string('notification:noticedoesnotexist', 'local_awareness'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
};

/*
 * Resolved before the form is built, and refused rather than treated as "new": the create-or-update
 * branch below keys on whether a notice was found, so an id that no longer exists must not look
 * like no id at all. A redirect rather than an error page, because the likeliest cause is another
 * administrator deleting the notice meanwhile. A notice outside this caller's authority gets the
 * same redirect and message (the resolver folds the two refusals into one), so an id cannot be
 * probed for existence across scopes.
 */
$awareness = $unlessgone(static fn() => helper::resolve_notice_as_author($noticeid, 'manage'));
// The notice's scope wins over the URL's; for a new notice they are the same thing. The resolver
// above has already decided the existing notice is this caller's to manage.
$scope = author_scope::for_request($awareness, $courseid);
if ($awareness === null) {
    helper::require_author($scope, 'manage');
}

/*
 * An orphan is a course notice whose course row is gone; only the site capability reaches one
 * (helper::require_author()). It is not editable: its forced course filter matches no page whatever
 * is changed, and the course-scoped form and save read a context and groups the course no longer
 * has. The list's other actions need no form and still work on it, delete among them. It returns to
 * the site list, because the course's own list cannot open without its course.
 */
$orphan = $awareness !== null && !$scope->exists();
$scopeparams = ($scope->is_site() || $orphan) ? [] : ['courseid' => $scope->get_courseid()];
$managenoticepage = new moodle_url('/local/awareness/managenotice.php', $scopeparams);
$thispage = new moodle_url('/local/awareness/editnotice.php', ['noticeid' => $noticeid, 'action' => $action] + $scopeparams);

// Only creating and editing show or save the form; the other actions act on the notice alone.
$formaction = $action === 'create' || $action === 'edit';
if ($orphan && $formaction) {
    redirect(
        $managenoticepage,
        get_string('notification:orphannotice', 'local_awareness'),
        null,
        \core\output\notification::NOTIFY_WARNING
    );
}
$mform = null;
if ($formaction) {
    $customdata = [
        'persistent' => $awareness,
        'id' => $noticeid,
        'scope' => $scope,
    ];
    $mform = new notice_form($thispage, $customdata);

    // The content editor's draft area is prepared in notice_form::get_default_data(), where the
    // notice id is known.

    // Prepare draft area for background image.
    $bgdraftitemid = file_get_submitted_draft_itemid('bgimage');
    file_prepare_draft_area(
        $bgdraftitemid,
        context_system::instance()->id,
        'local_awareness',
        'bgimage',
        $noticeid ? $noticeid : 0,
        ['maxfiles' => 1, 'accepted_types' => ['image']]
    );
    // Inject the draft item ID so the form's file picker shows existing files.
    $mform->set_data(['bgimage' => $bgdraftitemid]);
}

if ($mform && ($formdata = $mform->get_data())) {
    // Say why when allow_update is off, as the delete path does for allow_delete: the save itself
    // (helper::update_notice()) refuses silently.
    if ($awareness && !get_config('local_awareness', 'allow_update')) {
        redirect($managenoticepage, get_string('notification:noupdateallowed', 'local_awareness'));
    }

    if ($formdata->perpetual == 1) {
        $formdata->timestart = 0;
        $formdata->timeend = 0;
    }

    /*
     * A warning after the save, never a validation error: two repeating notices on the same pages
     * take turns interrupting the same people, which is rarely intended but legitimate. Resolved
     * before the save, because a new notice has no id to exclude itself by once it is in the table.
     */
    $clashes = \local_awareness\local\collision::clashes_for_save($awareness ?: null, $formdata, $scope);

    if (!$awareness) {
        // Create new notice, in the scope this page is for.
        $audiencestate = helper::create_new_notice($formdata, $scope);
    } else {
        // Update notice.
        $audiencestate = $unlessgone(static fn() => helper::update_notice($awareness, $formdata));
    }


    if (!empty($clashes)) {
        // The escaped spelling, because a notification renders its message as HTML; a rival outside
        // the scope is described rather than named.
        $titles = \local_awareness\local\collision::formatted_titles($clashes, $scope);

        redirect(
            $managenoticepage,
            get_string('collision:saved', 'local_awareness', implode(', ', $titles)),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }

    /*
     * Checked after the collision warning, which takes precedence: a competing notice may need
     * changing, a failed or queued estimate is only news. The title is escaped for the same reason
     * as the rivals' above.
     */
    $savedtitle = format_string($formdata->title, true, ['context' => context_system::instance()]);
    if ($audiencestate === \local_awareness\audience\notice_audience::STATE_ERROR) {
        redirect(
            $managenoticepage,
            get_string('notice:audience:failed', 'local_awareness', $savedtitle),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
    if ($audiencestate === \local_awareness\audience\notice_audience::STATE_PENDING) {
        redirect(
            $managenoticepage,
            get_string('notice:audience:queued', 'local_awareness', $savedtitle),
            null,
            \core\output\notification::NOTIFY_INFO
        );
    }

    redirect($managenoticepage);
} else if ($mform && $mform->is_cancelled()) {
    redirect($managenoticepage);
}

// Capture the moodleform's HTML so the editor shell can render it in place. Validation, the file
// API, autocompletes and CSRF all stay with the form; the shell only wraps it.
$rendermoodleform = function (notice_form $mform): string {
    ob_start();
    $mform->display();

    return (string) ob_get_clean();
};

// Display form for new notice.
if ($noticeid == 0 && $action == 'create') {
    $formhtml = $rendermoodleform($mform);
    $output = $PAGE->get_renderer('local_awareness');
    echo $OUTPUT->header();
    echo $output->render_editor_page(new editor_page(null, $formhtml, $scope));
    echo $OUTPUT->footer();
    die;
}

/*
 * No notice and not the create page: a URL shape the manage table never produces (every action
 * link carries a real id), so a silent return to the list is all it needs. An id that named a
 * deleted notice was refused above, with its message.
 */
if (!$awareness) {
    redirect($managenoticepage);
}

// Every message below, a confirmation box or a notification, prints the title as HTML: the escaped spelling.
$title = format_string($awareness->get('title'), true, ['context' => context_system::instance()]);

/*
 * The two compliance reports are not actions here: the list links straight to their pages, which
 * gate on the viewreports verb, where this page has already demanded manage.
 */
switch ($action) {
    case 'unconfirmedreset':
        /*
         * Confirmed like a delete: reset saves the notice, which moves timemodified, the time every
         * recorded interaction is judged against. The whole audience is asked again and no
         * recorded acceptance counts as current any more; the rows themselves are kept.
         */
        echo $OUTPUT->header();
        echo $OUTPUT->box_start();
        $thispage->params(['sesskey' => sesskey(), 'action' => 'confirmedreset', 'noticeid' => $noticeid]);
        $confirmedreset = new single_button($thispage, get_string('notice:reset', 'local_awareness'), 'post');
        $cancel = new single_button($managenoticepage, get_string('cancel'), 'get');
        echo $OUTPUT->confirm(
            get_string('confirmation:resetnotice', 'local_awareness', $title),
            $confirmedreset,
            $cancel
        );
        echo $OUTPUT->box_end();
        echo $OUTPUT->footer();
        break;
    case 'confirmedreset':
        $unlessgone(static fn() => helper::reset_notice($awareness));
        redirect($managenoticepage);
        break;
    case 'recalculate':
        // Forced: the author asked for this number specifically, so an up-to-date hash is not a
        // reason to refuse — the site's population moves under a notice whose filters never change.
        $state = \local_awareness\audience\notice_audience::refresh($awareness, true);
        switch ($state) {
            case \local_awareness\audience\notice_audience::STATE_ERROR:
                $message = get_string('notice:audience:failed', 'local_awareness', $title);
                $type = \core\output\notification::NOTIFY_ERROR;
                break;
            case \local_awareness\audience\notice_audience::STATE_PENDING:
                $message = get_string('notice:audience:queued', 'local_awareness', $title);
                $type = \core\output\notification::NOTIFY_INFO;
                break;
            default:
                $message = get_string('notice:audience:recalculated', 'local_awareness', $title);
                $type = \core\output\notification::NOTIFY_SUCCESS;
        }
        redirect($managenoticepage, $message, null, $type);
        break;
    case 'disable':
        $unlessgone(static fn() => helper::disable_notice($awareness));
        redirect($managenoticepage);
        break;
    case 'enable':
        $unlessgone(static fn() => helper::enable_notice($awareness));
        redirect($managenoticepage);
        break;
    case 'unconfirmeddelete':
        if (get_config('local_awareness', 'allow_delete')) {
            echo $OUTPUT->header();
            echo $OUTPUT->box_start();
            $thispage->params(['sesskey' => sesskey(), 'action' => 'confirmeddelete', 'noticeid' => $noticeid]);
            $confirmeddelete = new single_button($thispage, get_string('delete'), 'post');
            $cancel = new single_button($managenoticepage, get_string('cancel'), 'get');
            echo $OUTPUT->confirm(
                get_string('confirmation:deletenotice', 'local_awareness', $title),
                $confirmeddelete,
                $cancel
            );
            echo $OUTPUT->box_end();
            echo $OUTPUT->footer();
        } else {
            redirect($managenoticepage, get_string('notification:nodeleteallowed', 'local_awareness'));
        }
        break;
    case 'confirmeddelete':
        if (get_config('local_awareness', 'allow_delete')) {
            $unlessgone(static fn() => helper::delete_notice($awareness));
            redirect($managenoticepage);
        } else {
            redirect($managenoticepage, get_string('notification:nodeleteallowed', 'local_awareness'));
        }
        break;
    case 'edit':
        if (get_config('local_awareness', 'allow_update')) {
            $formhtml = $rendermoodleform($mform);
            $output = $PAGE->get_renderer('local_awareness');
            echo $OUTPUT->header();
            echo $output->render_editor_page(new editor_page($awareness, $formhtml, $scope));
            echo $OUTPUT->footer();
        } else {
            redirect($managenoticepage, get_string('notification:noupdateallowed', 'local_awareness'));
        }
        break;
    default:
        redirect($managenoticepage);
}
