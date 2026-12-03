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
 * Seed the demo data behind the CAMP registry screenshots (development sites only, CLI).
 *
 * Builds one course, "LADEMO-ONBOARD" (Staff onboarding programme), with five invented
 * participants (usernames "lademo.*") and six course notices that cover the plugin's states: an
 * informational welcome, a must-acknowledge policy, a blocking notice scheduled for next week, an
 * expired one, a disabled draft and a banner. Notices belong to the demo course, so no one outside
 * it is ever shown one. Three participants acknowledge the policy and one dismisses the drill.
 *
 * Idempotent and additive: the course is found by its shortname, the users by username and the
 * notices by course and title, all with the "LADEMO" prefix or inside that course. A second run
 * creates nothing and never changes a record it did not create. No setting is touched.
 *
 * Usage, from the host:
 *   docker exec -i -u www-data m503-webserver-1 php < docs/screenshots/tools/seed_camp_demo.php
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require('/var/www/html/config.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

use local_awareness\persistent\acknowledgement;
use local_awareness\persistent\awareness;

\core\session\manager::set_user(get_admin());
$gen = new testing_data_generator();

$say = static function (string $verb, string $what): void {
    echo str_pad($verb, 9) . $what . "\n";
};

// The category: an existing "Induction" one when the site has it, else the first.
$categoryid = (int) ($DB->get_field('course_categories', 'id', ['name' => 'Induction'], IGNORE_MULTIPLE)
    ?: $DB->get_field_select('course_categories', 'MIN(id)', '1=1'));

// The course.
$shortname = 'LADEMO-ONBOARD';
$course = $DB->get_record('course', ['shortname' => $shortname]);
if ($course) {
    $say('found', "course $shortname (id {$course->id})");
} else {
    $course = $gen->create_course([
        'fullname' => 'Staff onboarding programme',
        'shortname' => $shortname,
        'idnumber' => $shortname,
        'category' => $categoryid,
        'summary' => 'The first weeks at Harbour City College: policies, safety and who to ask.',
    ]);
    $say('created', "course $shortname (id {$course->id})");
}

// The participants.
$people = [
    's01' => ['Maya', 'Chen'],
    's02' => ['Jonas', 'Okafor'],
    's03' => ['Priya', 'Raman'],
    's04' => ['Tomas', 'Berg'],
    's05' => ['Elena', 'Marsh'],
];
$users = [];
foreach ($people as $key => [$first, $last]) {
    $username = 'lademo.' . $key;
    $user = $DB->get_record('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id]);
    if ($user) {
        $say('found', "user $username");
    } else {
        $user = $gen->create_user([
            'username' => $username,
            'firstname' => $first,
            'lastname' => $last,
            'email' => strtolower($first . '.' . $last) . '@example.com',
            'idnumber' => 'LADEMO-' . strtoupper($key),
        ]);
        $say('created', "user $username");
    }
    $users[$key] = $user;
    if (!is_enrolled(context_course::instance($course->id), $user)) {
        $gen->enrol_user($user->id, $course->id, 'student');
        $say('enrolled', "$username in $shortname");
    }
}

// The notices, in the order the list should read.
$now = time();
$day = DAYSECS;
$policy = '<p>Please read the <strong>Data protection policy</strong> before you open any student records.</p>'
    . '<ul><li>Record only what you need.</li><li>Never share a password.</li>'
    . '<li>Report a suspected breach to the data protection officer within 24 hours.</li></ul>';
$notices = [
    [
        'title' => 'Welcome to Harbour City College',
        'content' => '<p>We are glad you are here. This programme walks you through your first weeks: '
            . 'policies, safety and who to ask when you are stuck.</p>',
        'template' => 'hero',
        'reqack' => 0,
        'outsideclick' => 1,
    ],
    [
        'title' => 'Data protection policy: please read and accept',
        'content' => $policy,
        'reqack' => 1,
        'outsideclick' => 0,
        'resetinterval' => 180 * $day,
    ],
    [
        'title' => 'Fire safety drill on Friday at 10:00',
        'content' => '<p>Leave the building by the nearest exit and gather at the north car park. '
            . 'Do not use the lifts.</p>',
        'reqack' => 0,
        'outsideclick' => 0,
        'timestart' => $now + 7 * $day,
        'timeend' => $now + 8 * $day,
    ],
    [
        'title' => 'Winter closure timetable',
        'content' => '<p>The campus is closed from 22 December to 2 January. Systems stay available.</p>',
        'reqack' => 0,
        'outsideclick' => 1,
        'timestart' => $now - 40 * $day,
        'timeend' => $now - 5 * $day,
    ],
    [
        'title' => 'Code of conduct update (draft)',
        'content' => '<p>The updated code of conduct takes effect next term. Review it with your line manager.</p>',
        'reqack' => 1,
        'outsideclick' => 0,
        'enabled' => 0,
    ],
    [
        'title' => 'Tell us how your first week went',
        'content' => '<p>The two-minute feedback survey is open until the end of the month.</p>',
        'template' => 'banner',
        'position' => 'top',
        'reqack' => 0,
        'outsideclick' => 1,
    ],
];

$byname = [];
foreach ($notices as $row) {
    $existing = $DB->get_record('local_awareness', ['courseid' => $course->id, 'title' => $row['title']]);
    if ($existing) {
        $say('found', 'notice "' . $row['title'] . '"');
        $byname[$row['title']] = new awareness($existing->id);
        continue;
    }
    $record = $row + [
        'courseid' => $course->id,
        'contentformat' => FORMAT_HTML,
        'enabled' => 1,
        'timestart' => 0,
        'timeend' => 0,
        'resetinterval' => 0,
    ];
    $notice = new awareness(0, (object) $record);
    $notice->create();
    $byname[$row['title']] = $notice;
    $say('created', 'notice "' . $row['title'] . '"');
}

// Reactions: three accept the policy, one dismisses the drill. Written as each user.
$reactions = [
    ['s01', 'Data protection policy: please read and accept', acknowledgement::ACTION_ACKNOWLEDGED],
    ['s02', 'Data protection policy: please read and accept', acknowledgement::ACTION_ACKNOWLEDGED],
    ['s03', 'Data protection policy: please read and accept', acknowledgement::ACTION_ACKNOWLEDGED],
    ['s04', 'Fire safety drill on Friday at 10:00', acknowledgement::ACTION_DISMISSED],
];
foreach ($reactions as [$key, $title, $action]) {
    $user = $users[$key];
    $notice = $byname[$title];
    $params = ['userid' => $user->id, 'noticeid' => $notice->get('id'), 'action' => $action];
    if ($DB->record_exists('local_awareness_ack', $params)) {
        $say('found', "reaction {$user->username} on \"$title\"");
        continue;
    }
    \core\session\manager::set_user($user);
    $ack = new acknowledgement(0, (object) ($params + [
        'username' => $user->username,
        'firstname' => $user->firstname,
        'lastname' => $user->lastname,
        'idnumber' => $user->idnumber,
        'noticetitle' => $title,
    ]));
    $ack->create();
    \core\session\manager::set_user(get_admin());
    $say('created', "reaction {$user->username} on \"$title\"");
}

echo "course id: {$course->id}\n";
foreach ($byname as $title => $notice) {
    echo 'notice ' . $notice->get('id') . ': ' . $title . "\n";
}
