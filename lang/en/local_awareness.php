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
 * English language file
 *
 * @package    local_awareness
 * @copyright  Catalyst IT
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['all'] = 'All';
$string['audience:btn:calculate'] = 'Calculate reach';
$string['audience:btn:retry'] = 'Try again';
$string['audience:context_restrictions:hint'] = 'These rules narrow when and where the notice appears, but do not change the audience size.';
$string['audience:context_restrictions:title'] = 'Display restrictions';
$string['audience:job_not_found'] = 'Audience job not found.';
$string['audience:reach:label'] = 'Estimated reach';
$string['audience:reach:value'] = '~ {$a} users';
$string['audience:rule:andmore'] = '{$a->names} and {$a->count} more';
$string['audience:rule:cohorts'] = 'Member of selected cohorts';
$string['audience:rule:filter_category'] = 'Course category: {$a}';
$string['audience:rule:filter_competency_rules'] = 'Competency requirement(s)';
$string['audience:rule:filter_course'] = 'Course: {$a}';
$string['audience:rule:filter_format'] = 'Course format: {$a}';
$string['audience:rule:filter_groups'] = 'Member of groups: {$a}';
$string['audience:rule:filter_role'] = 'Has selected roles';
$string['audience:rule:filter_theme'] = 'Theme: {$a}';
$string['audience:rule:pathmatch'] = 'On URL path: {$a}';
$string['audience:rule:reqcourse'] = 'Has not completed required course';
$string['audience:rules_too_many'] = 'Too many filter rules to estimate automatically — click "Calculate reach" to run on demand.';
$string['audience:state:auto_pending'] = 'Computing — refreshing as you change the filters…';
$string['audience:state:cached'] = 'Result computed at {$a}.';
$string['audience:state:changed'] = 'The rules changed after this number was calculated. Click "Calculate reach" to update it.';
$string['audience:state:error'] = 'Estimate failed: {$a}';
$string['audience:state:error_noanswer'] = 'the server did not return an answer.';
$string['audience:state:idle'] = 'Reach has not been calculated yet.';
$string['audience:state:manual_ready'] = 'Click "Calculate reach" when you are ready.';
$string['audience:state:queued'] = 'Calculating in the background…';
$string['audience:state:timeout'] = 'Calculation took longer than expected. Try again.';
$string['audience:state:wholesite'] = 'No audience filter set, so this is every active user on the site. Computed at {$a}.';
$string['audience:summary:categories'] = 'Categories';
$string['audience:summary:cohorts'] = 'Cohorts';
$string['audience:summary:competencies'] = 'Competencies';
$string['audience:summary:courses'] = 'Courses';
$string['audience:summary:formats'] = 'Course formats';
$string['audience:summary:groups'] = 'Groups';
$string['audience:summary:reqcourse'] = 'Required course';
$string['audience:summary:role'] = 'Role';
$string['audience:title'] = 'Audience estimate';
$string['awareness:manage'] = 'Manage site notice';
$string['awareness:managecourse'] = 'Manage notices in a course';
$string['awareness:viewreports'] = 'View awareness reports';
$string['awareness:viewreportscourse'] = 'View notice reports in a course';
$string['booleanformat:false'] = 'No';
$string['booleanformat:true'] = 'Yes';
$string['button:accept'] = 'Accept';
$string['button:close'] = 'Close';
$string['button:notnow'] = 'Not now';
$string['cachedef_enabled_notices'] = 'A list of enabled notices';
$string['cachedef_notice_view'] = 'A list of viewed notices';
$string['cachedef_site_user_count'] = 'The site user count, which decides whether audience estimates run interactively';
$string['carousel:choose'] = 'Choose a slide';
$string['carousel:goto'] = 'Go to slide {$a}';
$string['carousel:label'] = 'Carousel';
$string['carousel:next'] = 'Next slide';
$string['carousel:previous'] = 'Previous slide';
$string['carousel:slide'] = 'Slide';
$string['carousel:slideof'] = 'Slide {$a->index} of {$a->total}';
$string['collision:badge'] = 'Competing';
$string['collision:badgetooltip'] = 'This repeating notice reaches the same pages as: {$a}. Only one notice is shown at a time, so they will take turns interrupting the same people.';
$string['collision:live'] = 'Heads up: this repeating notice reaches the same pages as: {$a}. Only one notice is shown at a time, so they will take turns interrupting the same people.';
$string['collision:redacted:group'] = 'a notice for groups you cannot access';
$string['collision:redacted:site'] = 'a site notice';
$string['collision:saved'] = 'Saved. This repeating notice reaches the same pages as: {$a}. Only one notice is shown at a time, so they will take turns interrupting the same people.';
$string['confirmation:deletenotice'] = 'Do you really want to delete the notice "{$a}"';
$string['confirmation:resetnotice'] = 'Ask everyone again about "{$a}"?

Everyone who has already accepted this notice will be shown it again and asked to accept it once more. The acknowledgements already recorded are kept and stay visible in the reports, but they stop counting as current.';
$string['course_search_placeholder'] = 'Type to search courses...';
$string['coursenotices'] = 'Notices';
$string['datasource:acknowledgednotices'] = 'Acknowledged notices';
$string['datasource:allnotices'] = 'All notices';
$string['datasource:dismissednotices'] = 'Dismissed notices';
$string['datasource:linkhistory'] = 'Link click history';
$string['datasource:noticeviews'] = 'Notice views';
$string['download:acknowledged'] = 'Acknowledged - {$a->title} (notice {$a->id})';
$string['download:course'] = 'Notices - {$a->shortname} (course {$a->id})';
$string['download:dismissed'] = 'Dismissed - {$a->title} (notice {$a->id})';
$string['editor:action:preview'] = 'Preview';
$string['editor:nav:howitworks'] = 'How it works';
$string['editor:nav:howitworks:body'] = 'Filters combine by <b>intersection</b> — all must match. Cohorts and individual courses combine by <b>union</b> within their own field.';
$string['editor:preview:empty'] = 'This notice has no content yet.';
$string['editor:preview:title'] = 'Preview';
$string['editor:saved'] = 'Saved {$a}';
$string['editor:section:appearance'] = 'Modal appearance';
$string['editor:section:appearance:desc'] = 'Layout, position on the screen, entrance and size of the modal window.';
$string['editor:section:audience'] = 'Audience';
$string['editor:section:audience:desc'] = 'Who the notice will be shown to. Filters combine with AND (intersection).';
$string['editor:section:behavior'] = 'Behaviour';
$string['editor:section:behavior:desc'] = 'How the notice appears, repeats and is dismissed.';
$string['editor:section:content'] = 'Notice content';
$string['editor:section:content:desc'] = 'What will be shown in the modal to the user.';
$string['editor:section:filters'] = 'Display restrictions';
$string['editor:section:filters:desc'] = 'Refine where on the platform the notice fires.';
$string['editor:status:blocked'] = 'Published · nobody is seeing it';
$string['editor:status:draft'] = 'Draft · not published';
$string['editor:status:live'] = 'Live · being shown';
$string['editor:subtitle'] = 'Build a contextual modal that will be shown to users when the rules below match.';
$string['editor:title:create'] = 'Create notice';
$string['editor:title:edit'] = 'Edit notice';
$string['editor:unsaved'] = 'Unsaved changes';
$string['editor:warning:window_expired'] = 'This notice stopped displaying on {$a}. Nobody will see it until the expiry date is moved.';
$string['editor:warning:window_inverted'] = 'The start date is on or after the expiry date, so this notice can never display. Fix the dates under Behaviour.';
$string['entity_acknowledgement'] = 'Acknowledgement';
$string['entity_linkhistory'] = 'Link click';
$string['entity_notice'] = 'Notice';
$string['entity_noticeview'] = 'Notice view';
$string['event:acknowledge'] = 'Notice acknowledged';
$string['event:clicklink'] = 'Notice link clicked';
$string['event:create'] = 'Notice created';
$string['event:delete'] = 'Notice deleted';
$string['event:disable'] = 'Notice disabled';
$string['event:dismiss'] = 'Notice dismissed';
$string['event:enable'] = 'Notice enabled';
$string['event:estimateaudience'] = 'Audience estimate requested';
$string['event:leftbehind'] = 'Notice left behind by a deleted course';
$string['event:reset'] = 'Notice reset';
$string['event:update'] = 'Notice updated';
$string['filter_category'] = 'Category';
$string['filter_category_help'] = 'Limits the notice to courses that are directly in the selected categories.

A course in a subcategory does not count: select the subcategory as well. The list shows each category\'s full path, so two categories with the same name can be told apart.

**Example**: with "Sciences" selected, the notice is shown in the courses of "Sciences" and not in those of "Sciences / Biology".';
$string['filter_competency'] = 'Competencies';
$string['filter_competency_add'] = 'Add competencies';
$string['filter_competency_help'] = 'Filters this notification based on the user’s competency proficiency. This filter only works on course pages (requires course context).

When competencies are selected, each rule checks whether the user is proficient in a given competency within the current course. In the default mode, the user’s proficiency status must exactly match the configuration defined for each rule.

When “Proficient in all” is enabled, the user must be proficient in all selected competencies, regardless of the individual rule settings.';
$string['filter_competency_picker_addselected'] = 'Add selected';
$string['filter_competency_picker_framework'] = 'Competency framework';
$string['filter_competency_picker_loaderror'] = 'The competency list could not be loaded.';
$string['filter_competency_picker_nocompetencies'] = 'No competencies found.';
$string['filter_competency_picker_nocourselinked'] = 'This course has no competencies linked to it, so there is nothing to choose from. Link competencies to the course first.';
$string['filter_competency_picker_noframeworks'] = 'No competency frameworks available.';
$string['filter_competency_picker_title'] = 'Select competencies';
$string['filter_competency_proficient'] = 'Proficient';
$string['filter_competency_remove'] = 'Remove';
$string['filter_competency_requireall'] = 'Proficient in all selected competencies';
$string['filter_competency_requireall_help'] = 'When enabled and more than one competency is selected, the notice is shown only if the user is proficient in all selected competencies.';
$string['filter_competency_rules_error'] = 'The selected competencies could not be displayed.';
$string['filter_course'] = 'Courses';
$string['filter_courseformat'] = 'Course format';
$string['filter_role'] = 'Role';
$string['filter_role_context'] = 'Role context';
$string['filter_role_context:category'] = 'Course category';
$string['filter_role_context:course'] = 'Course';
$string['filter_role_context:system'] = 'System';
$string['filter_role_context_help'] = 'Where the reader must hold one of the selected roles for the role rule to count them.

* **All**: a role held in any context. A role held in a course counts only while the reader\'s enrolment in that course is active. Every logged-in user also counts as holding the Default role for all users and the Default site home role (normally Authenticated user and Authenticated user on site home), so selecting either of those reaches everyone who is logged in.
* **System**: only roles assigned at the system level, plus the Default role for all users.
* **Course category**: only roles assigned in a course category; when categories are chosen under "Display restrictions", only in those.
* **Course**: only roles assigned in a course itself, not in its activities, and only while the reader\'s enrolment in that course is active; when courses or categories are chosen under "Display restrictions", only in those courses and in the courses of those categories.

When to use each one:

* A notice for everyone who teaches a course on the site: **Course**.
* A notice for the site\'s managers: **System**.
* A notice for the coordinators of one faculty: **Course category**, with that category chosen.
* A notice for everyone who is logged in: **All**, with the Default role for all users selected.

**Example**: with the role Teacher and the context **Course**, a teacher whose enrolment was suspended or has ended stops receiving the notice although the role is still assigned to them, and so does someone given the role in a course without being enrolled in it.

It changes nothing while no role is selected. The guest user counts as holding neither default role.';
$string['filter_theme'] = 'Theme';
$string['filters'] = 'Filters';
$string['manage:actions:menu'] = 'Actions for {$a}';
$string['manage:actions:named'] = '{$a->action}: {$a->title}';
$string['manage:deliveryoff'] = 'Notices are switched off for the whole site: nobody is shown one, whatever its status.';
$string['manage:deliveryoff:ask'] = 'Ask a site administrator to switch them on.';
$string['manage:deliveryoff:setting'] = 'Open the setting that turns them on';
$string['manage:empty:filtered'] = 'No notices match these filters.';
$string['manage:empty:none'] = 'No notices have been created yet.';
$string['manage:filter:clear'] = 'Clear filters';
$string['manage:filter:name'] = 'Search by name';
$string['manage:filter:nameplaceholder'] = 'Search by name…';
$string['manage:filter:status:all'] = 'All';
$string['manage:filter:status:clash'] = 'Competing';
$string['manage:filter:validity:all'] = 'All';
$string['manage:lede'] = 'Modal notices shown to users when the rules match.';
$string['manage:lede:course'] = 'Notices shown on this course\'s pages, to whoever can open them. A course notice appears nowhere else.';
$string['manage:loaderror'] = 'The list could not be updated. The notices below may not match the filters.';
$string['manage:resultcount'] = 'Notices found: {$a}';
$string['manage:scope:course'] = 'Course: {$a}';
$string['manage:scope:orphan'] = 'A course that no longer exists';
$string['manage:stat:clash'] = 'Competing';
$string['manage:stat:draft'] = 'Drafts';
$string['manage:stat:live'] = 'Active notices';
$string['manage:stat:reach'] = 'Combined reach';
$string['manage:table:caption'] = 'Site notices';
$string['message:audience_ready:body'] = 'The audience estimate for "{$a->title}" has finished. It reaches about {$a->count} users.';
$string['message:audience_ready:subject'] = 'Audience estimate ready: {$a->title}';
$string['messageprovider:audience_estimate_ready'] = 'Audience estimate finished';
$string['modal:checkboxtext'] = 'I have read and understand the notice.';
$string['notice:activefrom'] = 'Active from';
$string['notice:activefrom_help'] = 'The date and time from which the notice is shown.

Before it, the notice is in the list as "Scheduled" and nobody sees it. It must be earlier than "Expiry".

**Example**: to announce a maintenance planned for Friday from Monday on, set Monday, 08:00. The time is in your own time zone.';
$string['notice:animation'] = 'Entrance animation';
$string['notice:animation:fade'] = 'Fade';
$string['notice:animation:none'] = 'None';
$string['notice:animation:slide'] = 'Slide';
$string['notice:animation:spring'] = 'Spring';
$string['notice:animation:zoom'] = 'Zoom';
$string['notice:animation_help'] = 'How the dialogue arrives on the screen.

- **None**: it appears at once.
- **Fade**: it becomes visible gradually.
- **Slide**: it comes in from the edge nearest its position, and from the top when it is centred.
- **Zoom**: it grows into place.
- **Spring**: it grows into place and settles with a small bounce.

When to use each one:

- A notice shown often, or a serious message: **None** or **Fade**.
- A Card or a Banner: **Slide**, which shows where it came from.
- A celebration or an invitation: **Zoom** or **Spring**.

**Example**: a Banner at the bottom with **Slide** rises from the bottom edge.

A reader whose device asks for reduced motion sees a plain fade, whatever is chosen here.';
$string['notice:audience'] = 'Target audience';
$string['notice:audience:cohorts'] = 'Cohorts: {$a}';
$string['notice:audience:computed'] = 'Computed {$a}';
$string['notice:audience:failed'] = 'The audience estimate for "{$a}" could not be calculated. The previous figure, if any, is unchanged; try again later.';
$string['notice:audience:groups'] = 'Groups: {$a}';
$string['notice:audience:hiddengroup'] = 'a group you cannot see';
$string['notice:audience:never'] = 'Not calculated';
$string['notice:audience:pending'] = 'Calculating…';
$string['notice:audience:queued'] = 'The audience estimate for "{$a}" is running in the background. You will be notified when it finishes.';
$string['notice:audience:recalculate'] = 'Recalculate audience';
$string['notice:audience:recalculated'] = 'The audience estimate for "{$a}" is up to date.';
$string['notice:audience:stale'] = 'Filters changed since {$a}';
$string['notice:audience:value'] = '~ {$a} users';
$string['notice:behaviour'] = 'Behaviour';
$string['notice:behaviour:none'] = 'No special behaviour';
$string['notice:behaviour:repeat'] = 'Repeats every {$a}';
$string['notice:bgimage'] = 'Image';
$string['notice:bgimage:required'] = 'The Image layout needs an image.';
$string['notice:bgimage_help'] = 'Upload an image for the dialogue. What it becomes depends on the layout: the Classic, Minimal, Full screen and Card layouts show it as a faint background behind the whole dialogue, the Hero image layout as a band across the top with the title over it, the Split layout as a panel beside the text, and the Image layout shows the image alone and needs one. The Banner, Video and Carousel layouts do not use it.';
$string['notice:cohort'] = 'Cohort';
$string['notice:cohort:all'] = 'All users';
$string['notice:content'] = 'Content';
$string['notice:content:linktexttoolong'] = 'The link that starts with "{$a->name}" has {$a->length} characters of text, and at most {$a->max} can be kept. Put the link on fewer words.';
$string['notice:content:linktoolong'] = 'The address of the link "{$a->name}" has {$a->length} characters, and at most {$a->max} can be kept. Use a shorter address.';
$string['notice:content:pastedgone'] = 'A picture or file pasted from another editor could not be copied into this text. Remove it and insert it here again.';
$string['notice:content_help'] = 'What the dialogue says.

- The Image layout shows only the image: there, what you write is optional and is read to screen-reader users as the image\'s description.
- An H5P package placed here can be opened by any logged-in user who has its address, also when the notice is not aimed at them, is disabled or has expired. Do not put restricted material in one.';
$string['notice:create'] = 'Create new notice';
$string['notice:delete'] = 'Delete notice';
$string['notice:disable'] = 'Disable notice';
$string['notice:enable'] = 'Enable notice';
$string['notice:expiry'] = 'Expiry';
$string['notice:expiry:notafterstart'] = 'The expiry must be later than "Active from", or the notice is never shown.';
$string['notice:expiry_help'] = 'The date and time from which the notice is no longer shown.

After it, the notice stays in the list as "Expired", with its reports, until somebody deletes it. To show it again, move this date and save. It must be later than "Active from".

**Example**: for a maintenance that ends on Saturday at 12:00, set Saturday, 12:00.';
$string['notice:groups'] = 'Groups';
$string['notice:groups:all'] = 'Everyone in the course';
$string['notice:groups:own'] = 'Choose at least one of your groups';
$string['notice:groups_help'] = 'Only members of the selected groups receive the notice; leave it empty for everyone in the course. The list offers the groups you may address, as Moodle decides it: every group of the course, unless the course uses separate groups and you cannot access all groups, in which case only your own, and then you must choose at least one of them: a notice for everyone in the course is not yours to publish or change. The course\'s group mode does not have to be set for this: it governs how activities separate people, not who a notice can be addressed to. A notice aimed only at groups you cannot access is not shown to you in the list.';
$string['notice:insistence'] = 'Insistence';
$string['notice:insistence:acknowledge'] = 'Must acknowledge';
$string['notice:insistence:blocking'] = 'Blocking';
$string['notice:insistence:informational'] = 'Informational';
$string['notice:insistence:notforlayout'] = 'The {$a} layout has no room for the acknowledgement box. Choose another layout, or a lower insistence.';
$string['notice:insistence:onlyinformational'] = 'The {$a} layout shows a close button and nothing else, so it can only be Informational.';
$string['notice:insistence_help'] = 'How hard the notice is to get past, and what the reader may do instead of accepting it.

- **Informational**: the reader can close it, also by clicking outside it or pressing Escape. The dismissal is recorded.
- **Blocking**: clicking outside it or pressing Escape does not close it. The reader chooses "Accept" or "Not now", and a notice that was not accepted is shown again.
- **Must acknowledge**: as Blocking, and the acknowledgement box must be ticked before "Accept" becomes available.

When to use each one:

- News, an event or a reminder: **Informational**.
- A change that everybody must take notice of: **Blocking**.
- A policy whose acceptance you may have to show later: **Must acknowledge**.

**Example**: a new privacy policy as **Must acknowledge** lists in the report who ticked the box and when.

Some layouts do not accept every level. No level ends the reader\'s session.';
$string['notice:modal_dimension_invalid'] = 'Invalid value. Use a number followed by px, %, vw, or vh (e.g. 600px, 80%, 50vw).';
$string['notice:modal_height'] = 'Modal height';
$string['notice:modal_height_help'] = 'Custom height for the notice modal. Accepted formats: pixels (e.g. 400px), percentage (e.g. 70%), or viewport height (e.g. 50vh). Leave empty for default size.';
$string['notice:modal_width'] = 'Modal width';
$string['notice:modal_width_help'] = 'The width of the dialogue. Leave it empty for the layout\'s own width.

- Pixels, such as 600px.
- A percentage of the window, such as 80% or 50vw.

The dialogue is never wider than the reader\'s screen. On a phone the width is not used, and the dialogue takes the screen.

**Example**: 900px for a notice with a wide table.

It is used by the Classic, Hero image, Split, Video and Carousel layouts. The others have a width of their own.';
$string['notice:notice'] = 'Notice';
$string['notice:pathmatch:anywhere'] = 'Anywhere on the site';
$string['notice:perpetual'] = 'Is perpetual';
$string['notice:perpetual_help'] = 'Whether the notice is shown without an end date.

- **Yes**: it is shown until somebody disables or deletes it. "Active from" and "Expiry" are not used.
- **No**: it is shown only between "Active from" and "Expiry".

When to use each one:

- A policy that every new user must read: **Yes**.
- A maintenance, an event or a deadline: **No**, so that nobody has to remember to take it down.';
$string['notice:position'] = 'Position on the screen';
$string['notice:position:bottom'] = 'Bottom';
$string['notice:position:bottomend'] = 'Bottom end';
$string['notice:position:bottomstart'] = 'Bottom start';
$string['notice:position:center'] = 'Centre';
$string['notice:position:covered'] = 'Full screen covers the window, so it has no position.';
$string['notice:position:notforlayout'] = 'The {$a} layout cannot sit in a corner. Choose the centre, the top or the bottom.';
$string['notice:position:onlyedges'] = 'The {$a} layout is a strip against the top or the bottom edge. Choose one of the two.';
$string['notice:position:top'] = 'Top';
$string['notice:position:topend'] = 'Top end';
$string['notice:position:topstart'] = 'Top start';
$string['notice:position_help'] = 'Where the dialogue sits on the screen.

- **Centre**: in the middle of the window.
- **Top** and **Bottom**: against that edge.
- **Top start**, **Top end**, **Bottom start** and **Bottom end**: the four corners, for the Card layout only. Start is the side where reading begins: the left in English.

When to use each one:

- A message to be read before anything else: **Centre**.
- A short warning that leaves the page visible: **Top** or **Bottom**.
- A reminder out of the way: a corner, with the Card layout.

**Example**: a Card at **Bottom end** for an event invitation.

The Banner layout accepts only **Top** and **Bottom**. The Full screen layout has no position.';
$string['notice:preview'] = 'Preview the modal';
$string['notice:reqcourse'] = 'Requires course completion';
$string['notice:reqcourse:thiscourse'] = 'This course';
$string['notice:reqcourse_help'] = 'Show the notice only to users who have not yet completed the selected course. It is an audience rule, not a display frequency: how often the notice reappears is set by the reset interval, and someone who completes the course stops seeing it.';
$string['notice:reset'] = 'Ask everyone again';
$string['notice:resetinterval'] = 'Reset every';
$string['notice:resetinterval_help'] = 'How long after a reader closed or accepted the notice it is shown to them again.

- With 0, it is not repeated.
- With a period, an acceptance also stops counting once the period has passed, and the reader is asked again.

Saving, resetting or enabling the notice also shows it again to everybody.

**Example**: 365 days for a policy that must be accepted every year.

It cannot be changed when a required course is selected.';
$string['notice:scope:thiscourse'] = 'This notice appears on this course\'s main page, to anyone who can open it. Add a role, cohort or group rule to narrow it further; category, theme and course format filters do not apply, and the page it fires on is not yours to change.';
$string['notice:scope:thiscourse:label'] = 'Reach';
$string['notice:slide:add'] = 'Add {$a} slides';
$string['notice:slide:both'] = 'A slide shows an image or a video, not both. Remove one of them.';
$string['notice:slide:caption'] = 'Caption';
$string['notice:slide:delete'] = 'Remove slide';
$string['notice:slide:delete:name'] = 'Remove slide {$a}';
$string['notice:slide:image'] = 'Image';
$string['notice:slide:media'] = 'Shows';
$string['notice:slide:media:image'] = 'An image';
$string['notice:slide:media:video'] = 'A video';
$string['notice:slide:movedown'] = 'Move down';
$string['notice:slide:movedown:name'] = 'Move down: slide {$a}';
$string['notice:slide:moveup'] = 'Move up';
$string['notice:slide:moveup:name'] = 'Move up: slide {$a}';
$string['notice:slide:number'] = 'Slide {$a}';
$string['notice:slide:repeated'] = 'This slide is listed twice. Reload the page and try again.';
$string['notice:slide:video'] = 'Video link';
$string['notice:slides:required'] = 'A carousel needs at least {$a} slides, each with an image, a video link or a caption.';
$string['notice:status'] = 'Status';
$string['notice:status:draft'] = 'Draft';
$string['notice:status:live'] = 'Active';
$string['notice:template'] = 'Layout';
$string['notice:template:banner'] = 'Banner';
$string['notice:template:banner:desc'] = 'A one-line strip against the top or the bottom edge, with a close. Informational only.';
$string['notice:template:card'] = 'Card';
$string['notice:template:card:desc'] = 'Compact, usually in a corner. It has no room for the acknowledgement box.';
$string['notice:template:carousel'] = 'Carousel';
$string['notice:template:carousel:desc'] = 'One image or video per slide, with arrows and a caption.';
$string['notice:template:classic'] = 'Classic';
$string['notice:template:classic:desc'] = 'A header, the content and a footer.';
$string['notice:template:fullscreen'] = 'Full screen';
$string['notice:template:fullscreen:desc'] = 'Covers the whole window, for a long text such as a policy. It has no position.';
$string['notice:template:hero'] = 'Hero image';
$string['notice:template:hero:desc'] = 'The uploaded image as a band across the top, with the title over it.';
$string['notice:template:image'] = 'Image';
$string['notice:template:image:desc'] = 'The uploaded image alone, with a close button floating at its corner. Informational only.';
$string['notice:template:minimal'] = 'Minimal';
$string['notice:template:minimal:desc'] = 'A narrow box with no chrome: the title, the text and the buttons. No acknowledgement box.';
$string['notice:template:split'] = 'Split';
$string['notice:template:split:desc'] = 'The uploaded image as a panel beside the text.';
$string['notice:template:video'] = 'Video';
$string['notice:template:video:desc'] = 'A player built from the video link, in place of the image band.';
$string['notice:template_help'] = 'The shape of the dialogue the reader sees. Whatever the shape, it dims the page behind it and keeps the keyboard inside it.

- **Classic**: a header, the content and a footer.
- **Hero image**: the uploaded image as a band across the top, with the title over it. Without an image, it looks like **Classic**.
- **Split**: the uploaded image as a panel beside the text. Without an image, the panel takes the site\'s colour.
- **Minimal**: a narrow box with the title, the text and the buttons. It cannot be "Must acknowledge".
- **Full screen**: covers the whole window. It has no position.
- **Card**: a compact box, usually in a corner. It cannot be "Must acknowledge".
- **Banner**: a strip against the top or the bottom edge, with the title, the first line of the text and a close button. Informational only.
- **Image**: the uploaded image alone, with a close button at its corner. The title and the text are read by screen readers and not shown. Informational only.
- **Video**: a player for the video link, in place of the image band. The site\'s multimedia filter decides what plays.
- **Carousel**: one image or video per slide, with arrows and a caption.

When to use each one:

- Most messages: **Classic**, or **Hero image** and **Split** when there is a picture.
- A short message that should not cover the page: **Card**, **Minimal** or **Banner**.
- A long text, such as a policy: **Full screen**.
- A poster that already carries its text: **Image**.
- A recorded message: **Video**. Several topics in one notice: **Carousel**.

**Example**: a maintenance warning as a **Banner** at the top, and the new terms of use as **Full screen**.';
$string['notice:text:tag'] = 'This text has a "<" joined to the character after it. Moodle reads that as the start of a tag and would remove it, with what follows. Put a space after the "<", or take the tag out.';
$string['notice:text:toolong'] = 'This has {$a->length} characters, and at most {$a->max} can be kept. Shorten it.';
$string['notice:title'] = 'Title';
$string['notice:validity'] = 'Validity';
$string['notice:validity:current'] = 'Current';
$string['notice:validity:expired'] = 'Expired';
$string['notice:validity:never'] = 'Never shown: check the dates';
$string['notice:validity:permanent'] = 'Permanent';
$string['notice:validity:scheduled'] = 'Scheduled';
$string['notice:videourl'] = 'Video link';
$string['notice:videourl:invalid'] = 'Enter a full web address, starting with http:// or https://.';
$string['notice:videourl:required'] = 'The Video layout needs a video link.';
$string['notice:videourl_help'] = 'A link to the video: a YouTube or Vimeo page, or a direct link to an MP4 or WebM file. The site\'s multimedia filter builds the player, so what plays is whatever the site\'s media players allow; a link they do not handle is shown as a link. The video never starts by itself.';
$string['notification:coursenotfound'] = 'That link names a course that no longer exists. Any notice the course left behind is listed here.';
$string['notification:nodeleteallowed'] = 'Notice deletion is not allowed';
$string['notification:noticedoesnotexist'] = 'The notice does not exist';
$string['notification:noupdateallowed'] = 'Notice update is not allowed';
$string['notification:orphannotice'] = 'This notice belonged to a course that no longer exists. No page can show it, so it cannot be edited; it can still be previewed, disabled or deleted.';
$string['pathmatch'] = 'Apply to URL match';
$string['pathmatch_help'] = 'Notices will be displayed on any page whose URL matches this value. The value is compared with the page address after the site address, query string included, starting from its first character.

Without a % the value must match the whole address: /course/view.php does not match /course/view.php?id=2.

With a % anywhere in the value, each % stands for any text, and the value only has to match the beginning of the address: /mod/%/view.php matches /mod/forum/view.php?id=5, and also /mod/forum/view.php/extra.

Some example values include:

* /my/% - to match the Dashboard
* /course/view.php?id=2 - to match a specific course
* /mod/forum/view.php% - to match the forum discussion list
* /user/profile.php% - to match the user profile page

If you wish to display a notice on the site home, you can use the value: "FRONTPAGE".';
$string['pluginname'] = 'Awareness';
$string['privacy:metadata:action'] = 'Whether the notice was dismissed (0) or acknowledged (1)';
$string['privacy:metadata:breakdown'] = 'Per-rule breakdown of the audience estimate';
$string['privacy:metadata:criteria'] = 'Audience criteria submitted for the estimate';
$string['privacy:metadata:criteriahash'] = 'Hash of the audience criteria, used to reuse an identical estimate';
$string['privacy:metadata:errormsg'] = 'Error message recorded when the estimate failed';
$string['privacy:metadata:firstname'] = 'First name';
$string['privacy:metadata:hlinkid'] = 'ID of the hyperlink that was clicked';
$string['privacy:metadata:idnumber'] = 'ID number';
$string['privacy:metadata:jobid'] = 'Identifier of the audience estimate job';
$string['privacy:metadata:lastname'] = 'Last name';
$string['privacy:metadata:local_awareness'] = 'Site notices, recording the user who last created or edited each one';
$string['privacy:metadata:local_awareness_ack'] = 'Notice acknowledgement';
$string['privacy:metadata:local_awareness_audience_jobs'] = 'Audience estimate jobs';
$string['privacy:metadata:local_awareness_hlinks_his'] = 'Hyperlink tracking';
$string['privacy:metadata:local_awareness_lastview'] = 'Notice last view';
$string['privacy:metadata:local_awareness_slides'] = 'Carousel slides of the site notices, recording the user who last created or edited each one';
$string['privacy:metadata:local_awareness_slides:usermodified'] = 'ID of the user who last created or edited the slide';
$string['privacy:metadata:noticeid'] = 'ID of the notice the record refers to';
$string['privacy:metadata:noticetitle'] = 'Title of the notice at the time of the acknowledgement';
$string['privacy:metadata:resultcount'] = 'Number of users the estimate reached';
$string['privacy:metadata:status'] = 'State of the audience estimate job';
$string['privacy:metadata:timecompleted'] = 'Time the estimate finished';
$string['privacy:metadata:timecreated'] = 'Time the record was created';
$string['privacy:metadata:timemodified'] = 'Time the record was last changed';
$string['privacy:metadata:userid'] = 'User ID';
$string['privacy:metadata:usermodified'] = 'ID of the user who last created or edited the notice';
$string['privacy:metadata:username'] = 'Username';
$string['report:acknowledge_desc'] = 'List of users who acknowledged the notice.';
$string['report:acknowledged'] = 'Notices acknowledged for: {$a}';
$string['report:button:ack'] = 'Notice acknowledgement system report';
$string['report:button:dis'] = 'Notice dismiss system report';
$string['report:course'] = 'Notice acknowledgements and dismissals';
$string['report:course_desc'] = 'Every acknowledgement and dismissal recorded on this course\'s notices.';
$string['report:dismissed'] = 'Notices dismissed for: {$a}';
$string['report:dismissed_desc'] = 'List of users who dismissed the notice.';
$string['report_ack:action'] = 'Action';
$string['report_ack:action_acknowledged'] = 'Acknowledged';
$string['report_ack:action_dismissed'] = 'Dismissed';
$string['report_ack:firstname'] = 'First name';
$string['report_ack:idnumber'] = 'ID number';
$string['report_ack:lastname'] = 'Last name';
$string['report_ack:noticetitle'] = 'Notice title (snapshot)';
$string['report_ack:timecreated'] = 'Date';
$string['report_ack:username'] = 'Username';
$string['report_lh:linktext'] = 'Link text';
$string['report_lh:linkurl'] = 'Link URL';
$string['report_lh:timecreated'] = 'Click date';
$string['report_notice:ack_count'] = 'Acknowledged count';
$string['report_notice:content'] = 'Content';
$string['report_notice:dismiss_count'] = 'Dismissed count';
$string['report_notice:enabled'] = 'Enabled';
$string['report_notice:forcelogout'] = 'Force logout';
$string['report_notice:forcelogout:deprecated'] = 'Force logout no longer has any effect. Use Insistence instead; this column is kept so existing reports still show what the author originally asked for.';
$string['report_notice:insistence'] = 'Insistence';
$string['report_notice:reqack'] = 'Requires acknowledgement';
$string['report_notice:reqcourse'] = 'Requires course completion';
$string['report_notice:resetinterval'] = 'Reset interval';
$string['report_notice:timecreated'] = 'Date created';
$string['report_notice:timeend'] = 'Expiry';
$string['report_notice:timemodified'] = 'Date modified';
$string['report_notice:timestart'] = 'Active from';
$string['report_notice:title'] = 'Notice title';
$string['report_nv:action'] = 'Last action';
$string['report_nv:timecreated'] = 'First seen';
$string['report_nv:timemodified'] = 'Last seen';
$string['scope:problem:filter_category'] = 'One of the selected categories is not available.';
$string['scope:problem:filter_competency_rules'] = 'One of the selected competencies is not available.';
$string['scope:problem:filter_course'] = 'One of the selected courses is not available.';
$string['scope:problem:filter_format'] = 'One of the selected course formats is not installed.';
$string['scope:problem:filter_groups'] = 'One of the selected groups is not one you can address.';
$string['scope:problem:filter_groups:own'] = 'Choose at least one of your groups. In this course you can address only your own groups, not everyone in it.';
$string['scope:problem:filter_role'] = 'One of the selected roles is not available.';
$string['scope:problem:filter_role_context'] = 'The role context is not one of the offered choices.';
$string['scope:problem:filter_theme'] = 'One of the selected themes is not installed.';
$string['scope:problem:reqcourse'] = 'The required course is not available.';
$string['scope:unoffered'] = 'This rule names something you cannot see or that no longer exists, so the notice was not saved. Tick the removal of its unavailable values to save without them, or cancel to leave the notice as it is.';
$string['scope:unoffered:changed'] = 'What you can see of this rule changed while this page was open, so the notice was not saved. Open the notice again to edit it as it is now.';
$string['scope:unoffered:label'] = '{$a}: unavailable values';
$string['scope:unoffered:remove:course'] = 'Remove what I cannot see or what no longer exists. The notice may then be shown to more people, or to everyone in the course if no other audience rule is left.';
$string['scope:unoffered:remove:everyone:course'] = 'Remove what I cannot see or what no longer exists. No other audience rule is left, so the notice will be shown to everyone in the course.';
$string['scope:unoffered:remove:everyone:site'] = 'Remove what I cannot see or what no longer exists. No other audience rule is left, so the notice will be shown to every user of the site, on every page its other rules allow.';
$string['scope:unoffered:remove:site'] = 'Remove what I cannot see or what no longer exists. The notice may then be shown to more people or on more pages, or to every user of the site if no other audience rule is left.';
$string['setting:allow_delete'] = 'Allow notice deletion';
$string['setting:allow_deletedesc'] = 'Whether authors can delete a notice.

- Enabled: the list offers "Delete" for each notice. A deleted notice no longer has reports, and with "Clean up info related to the deleted notice" enabled its views, acknowledgements and link clicks are deleted too.
- Disabled: a notice can only be disabled, and its records are kept.

Keep it disabled when acknowledgements are your proof that a policy was accepted.';
$string['setting:allow_update'] = 'Allow notice update';
$string['setting:allow_updatedesc'] = 'Whether authors can change a notice after creating it.

- Enabled: a notice can be edited. Every save shows it again to everybody and earlier acceptances stop counting as current.
- Disabled: a saved notice can no longer be edited, only enabled, disabled or reset. For another text, create another notice.

Disable it when the text people accepted must not change.';
$string['setting:audience_sync_limit'] = 'Interactive audience estimate limit';
$string['setting:audience_sync_limitdesc'] = 'On sites with at most this many users the audience estimate is interactive: the editor refreshes it as you change the filters, and "Calculate reach" answers immediately. Above it neither happens — the estimate runs only when you ask for it, in the background, and needs cron to be running. Raise it only after timing the estimate on your own site with your heaviest set of filters: it scans one row per user, so the cost grows with the size of the site. Set to 0 to never estimate interactively.';
$string['setting:cleanup_deleted_notice'] = 'Clean up info related to the deleted notice';
$string['setting:cleanup_deleted_noticedesc'] = 'Requires "Allow notice deletion".
If enabled, other details related to the notice being deleted, such as hyperlinks, hyperlinks history, acknowledgement,
user last view will also be deleted';
$string['setting:enabled'] = 'Enabled';
$string['setting:enableddesc'] = 'Whether the site shows notices.

- Enabled: each notice is shown to its audience.
- Disabled: no notice is shown on any page, whatever its own state, and nothing is recorded. Notices can still be created and edited.

Disabling it is the quickest way to stop every notice at once.';
$string['setting:linkhistory_lifetime'] = 'Keep link-click history for';
$string['setting:linkhistory_lifetimedesc'] = 'How long a record of a reader following a link inside a notice is kept. Keep for ever is the default, so upgrading discards nothing; choosing a period starts a nightly purge of anything older.';
$string['setting:managenotice'] = 'Manage notice';
$string['setting:settings'] = 'Settings';
$string['task_estimate_audience'] = 'Estimate a notice audience';
$string['task_purge_audience_jobs'] = 'Purge spent audience estimate jobs';
$string['task_purge_link_history'] = 'Purge old link-click history';
