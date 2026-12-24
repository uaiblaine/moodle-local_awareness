# Changelog

All notable changes to this project will be documented in this file.

The format is based on Keep a Changelog and this project follows Semantic Versioning principles where possible.

## [v5.3-r2] - Unreleased

### Security

- **Saving a notice no longer removes, without a word, an audience value its author could not be
  shown** (version 2026100509). With "Allow notice update" on, an author who opened a notice aimed at
  a cohort they cannot list, or at one since deleted, saved it without that cohort; when it was the
  only one, the notice was then shown to everybody in the course or on the site. The same happened to
  a deleted group, category or competency, to a course format or theme no longer installed, and to
  every competency rule while competencies were switched off. Such a save is now refused on the
  field, in words that do not tell a hidden value from a deleted one, and a checkbox beside the
  field, shown only then and saying who the notice will reach, removes the unavailable values. A
  deleted role, course or required course, which the editor listed as a bare number and refused, is
  asked about the same way. What the author can see is edited as before. No database changes.
- **A "Log in as" session records nothing for the reader** (version 2026100510). Staff who opened a
  reader's account that way and closed or accepted a notice left a dismissal, an acknowledgement, a
  link click and their log entries in the reader's name, and the reader was then not asked. Such a
  session is now treated as a guest's: the notice is closed for that session alone. In a session
  limited to one course, notices and their files are answered for that course only.
- **The editor's preview cleans a course notice opened by somebody whose authority comes from the
  site** (version 2026100510), as the notice list's preview already did. A script a course author
  stored no longer runs for an administrator who presses Preview in the editor. A course author's own
  preview is unchanged.
- **Enable, disable, reset and delete wait for a save of the same notice** (version 2026100510), read
  it again and ask for its groups again. They write the whole notice, so one that started from an
  older copy could put back the title and the audience a save had just changed.

### Changed

- The estimate beside the audience fields of the editor has a line for every rule the author can set
  and it counts. Groups and the required course had none in a course's editor, nor categories, course
  formats and the required course in the site's, so the number fell under a summary of zeros. The
  course's editor no longer shows "Courses", which its author does not choose (version 2026100512).
- **The nightly cleanup of link clicks** reads the oldest clicks through a new index on their date and
  removes them 5,000 at a time, instead of reading the whole table twice for each day of history
  (version 2026100512). Database change: one index on `local_awareness_hlinks_his`.
- **An H5P package placed in a notice is not protected by the notice**, and the README and the
  help of "Content" now say so: Moodle's own H5P player opens it for any logged-in user who has its
  address. Behaviour unchanged (version 2026100510).
- "Category" now shows each category's full path, in the editor's field and in the rules of its
  audience panel, so two categories with the same name can be told apart. Its new help says that only
  the courses directly in the category count, which is how the rule always worked (version 2026100510).
- In Brazilian Portuguese a notice is "alerta" everywhere (it was "aviso" in 39 texts), the
  competency texts have their accents and the two report links are in Portuguese. The help of the
  dates, repetition, insistence, layout, position, animation and width fields, and three setting
  descriptions, say what each option does and when to use it (version 2026100510).
- The row actions of the notice list are named with their notice for screen readers, a double click
  on a preview opens one dialogue, and both previews say they are loading (version 2026100510).
- Notice titles, slide captions, and course, cohort and group names are plain text on a site that has
  switched off "Remove HTML tags from all activity names" (`formatstringstriptags`), where
  `format_string()` returns HTML even with escaping off and "R&D" was drawn as "R&amp;D". They are
  formatted by the new `local\plaintext` helper, held by a test that scans the plugin. Nothing changes
  with the setting on. No database changes (version 2026100508).
- The carousel's slide, dot and status labels and the notice list's result count are now built by the
  module or the table and printed escaped once, instead of being handed to the string helper as a
  variable (D200, K41). No visible change; a new test fails when a template does it again
  (version 2026100507).
- **"Clear filters" on the notice list and the help icons of the notice editor no longer underline**
  at rest or under the pointer, in light and dark mode (version 2026100506). Both turn to the link's
  hover colour when pointed at. Links inside running text keep their underline.
- Release zips and GitHub downloads now carry `lang/pt_br`, with every other language in the
  repository: many sites install straight from GitHub. The package for the Moodle plugins
  directory stays English-only and is built apart.

### Fixed (version 2026100516, no database changes)

- **A link keeps its clicks when its notice is saved again.** A link whose address has an accent, a space,
  a bracket or another character Moodle writes back encoded was taken for a new link at the next save:
  the clicks recorded on it were deleted, and the link history started from zero. Links already saved
  are recognised too, from this version on. Clicks already deleted cannot be recovered.
- White space around a link's address is removed. At the end of the address it was saved as "%20", and
  the link opened another address.
- On MariaDB and MySQL, two links of a notice whose addresses differ only in capital letters or accents
  are counted apart, as they already were on PostgreSQL.

### Fixed (version 2026100515, no database changes)

- **A notice's text is saved with the structure its author gave it.** Every save put everything after
  the first element inside it: a notice that opened with a heading showed its whole text as a heading,
  and one that opened with a list or a table showed the rest inside it. When the first element was a
  picture or a horizontal line outside a paragraph, **everything after it was removed**, links
  included. Text typed without any element is no longer wrapped in a paragraph.
  Notices saved before this version keep the text they were stored with: open those that look wrong,
  correct the text and save. What was removed cannot be recovered from the notice.

### Fixed (version 2026100514, no database changes)

- **A "Hero image" notice without an image can be read.** The title was laid over a band that was not
  there, and fell below the Close button, cut off. Such a notice is now shown as "Classic", and so is
  one whose image does not load. An "Image" notice whose file is gone or does not load, which was a
  close button and nothing else, is shown the same way, with its title and its text. The help of
  "Layout" says so for "Hero image".
- A carousel slide left with neither picture nor caption, because its file is gone, is no longer shown
  as a blank slide with the arrows over the dots.

### Fixed (version 2026100512)

- **A notice stays whole while it is being saved.** A save writes the notice, its files, its links and
  its slides one after the other, and one that stopped half way left the notice live with slides or
  pictures missing, or with a text that pointed at the author's own draft files. The old notice is now
  shown until the new one is complete, and a save that stops before that leaves it as it was. A picture
  uploaded again under the same name is replaced a moment after the text. A
  new notice is shown only once it is complete; a creation that stops leaves a draft, which the log
  records. No other author can act on a notice from the list while it is being created.
- A picture pasted from another editor that cannot be copied is an error on the text, instead of an error
  page.
- **A video slide keeps its link when its notice is edited.** The editor opened it as an image, and
  pressing Save, with nothing changed, took the link away.
- Saving a notice under a layout without slides leaves the slides it has as they are, for a return to the
  carousel, even when another tab has changed them meanwhile. The ones the author removed before changing
  the layout are removed.
- A slide that kept its picture when it was switched to a video, as earlier versions left it, now shows
  the video, and so does the editor's preview of a slide just switched.
- A slide switched from an image to a video no longer goes on showing the image, with or without its link.
- Deleting a course waits for a save of one of its notices, which could otherwise leave slides and files
  of a notice that was gone. A notice that still cannot be deleted is in the log as "Notice left behind by
  a deleted course", for a site manager to delete from the site's list.
- The log names whoever disabled or deleted a notice, where it named the notice's last author.
- **A text too long to be kept is refused on its field, with its length and the limit.** A link in the
  text whose address or words pass 1,333 characters, a title, a page path, a video link, a slide's
  link or a width or height too long for its column ended the save in a database error, some of them
  after the notice had been written. The save itself refuses them too, before its first write.
- **A deletion that stops half way can be asked for again.** The notice went first, so an interrupted
  deletion left its readers' records, slides and files with nothing in the plugin to delete them from.
  It is now switched off first, which the log records as "Notice disabled", and removed last. What goes,
  and when, has not changed.
- **The notice list and the editor say when delivery is switched off for the whole site.** Every badge,
  the "Active notices" total and the editor's "Live · being shown" went on calling notices active while
  nobody was shown one. One message above the list, and above the editor's form, now says so, with a
  link to the setting for whoever may change it and, for anybody else, whom to ask; the editor's
  status reads "Published · nobody is seeing it".
- **On a phone, a notice in a corner keeps the same edge on both sides.** It touched the edge of the
  screen across from its corner, on every page, and the layouts narrower than the screen ("Card",
  "Minimal", "Image") sat against the left when centred. A corner notice whose author's width is wider
  than the screen had the same fault on a larger screen, and now leaves the same room on both sides.

### Fixed (version 2026100511, no database changes)

- **A notice on a course page no longer covers a phone's screen.** Under 576 pixels Boost makes every
  dialogue of a course page as tall as the screen, for its activity chooser, and every notice shown
  there was stretched with it, a banner included. Each layout now has the size and the place it has on
  any other page; "Full screen" still fills the screen.
- **Notice list:** after "Clear filters", in the bar or in an empty list, the keyboard focus goes to
  the search field, and after turning the page it stays on the page number. It fell to the top of the
  page.
- **A title or a slide caption holding a "<" joined to the next character is refused with the
  reason**, and shown again as typed. Moodle reads it as the start of a tag, so everything from it on
  was removed: the title was saved without its end, or refused with "Data submitted is invalid". The
  same goes for a tag typed in either field, other than the multilang ones. A space at the end of the
  title no longer refuses the save, and a title made of spaces is refused as empty.

### Fixed (version 2026100510, no database changes)

- **"Modal width" works.** The width was saved and never applied, on any layout. It is now, on screens
  of 576 pixels and more, and the dialogue is never wider than the screen; a phone keeps the
  layout's own width. **A width saved before this version takes effect with it**: check the notices
  that have one.
- A notice that started or ended in another year keeps its dates when it is edited. The date fields
  did not list that year, so from 1 January the save moved the date to the current year.
- **The banner can be read on a phone.** The title and the close button share the first row, the text
  takes the second and wraps, and the buttons take the third. At any width a long title wraps instead
  of pushing the close button out of the screen.
- **A notice whose expiry is not after its start is refused**, on the field; it could never be shown.
  One saved before reads "Never shown: check the dates" in the list instead of "Scheduled" or
  "Current", and the validity filter has that value: each notice is found, and counted, under the
  value its row shows.
- **Notice list filters:** when a second filter is chosen while the first is loading, the newest
  choice is the one drawn. A list that could not be read says so, keeps its rows and offers a retry,
  and the message goes once the right rows are drawn by any other means.
- **Competency picker:** ticks survive a new search or another framework, and a slower, older list is
  not drawn over a newer one. Adding or removing a rule updates the audience estimate.
- **Audience estimate:** "Computing" no longer stays on screen after a change that leaves the rules
  alone, and when the estimate is made on request, a number that no longer matches the rules says so.
- The page keywords FRONTPAGE, MY and MYCOURSES, and any address written without the site's folder,
  work on a site installed in a subdirectory.
- A notice aimed at the groups of a course that no longer exists stopped every page of its readers
  with an error; it is now withheld.
- A notice whose course completion or groups cannot matter on the page being opened costs that page
  no query, so a site with many of them opens other pages faster.
- Two tabs answering the same notice at the same moment ended in an error or in two rows of the
  acknowledgement report; the answers are now recorded one after the other.
- A notice deleted while somebody else was acting on it is answered as one that does not exist, not
  with a database error. The audience is counted after the save lets the notice go, and a count that
  ends during another action on the notice can no longer be put back to the old one.
- Names in the audience panel's rules showed "&amp;" for an ampersand.
- A notice disabled while another request was reading the list of live notices could go on being shown
  until the next notice was saved.
- The main button of a notice keeps its contrast under the pointer in the dark palette, and the
  keyboard focus ring is no longer close to the dark background.

### Hardening after the second audit (version 2026100505)

#### Changed

- **A role held in a course counts for the Role rule only with an active enrolment in that course.**
  Suspending or ending an enrolment leaves the role assignment, so a notice for "everyone who is a
  teacher somewhere" (Role context *All* or *Course*) kept reaching, and serving its files to,
  people who no longer taught. The rule now asks what Moodle asks of an active participant: an
  active enrolment, in an enabled method, inside its dates. A role given in a course to someone
  who is not enrolled in it stops counting too. Roles held at the system, in a category or on the
  front page are unaffected, as is a role held only in an activity, and the audience estimate
  counts the same people. The help of *Role context* says so. The upgrade marks the audience
  counts already stored for notices with a Role rule as out of date, since some may be too high:
  recalculate them from the list, or save the notice.
- **The five report sources read nothing of a deleted account.** A custom report built on
  Acknowledged notices, Dismissed notices, All notices, Link history or Notice views joined the user
  whatever its state, and Moodle keeps the department, the institution and the old email (inside
  the username) on a deleted user's row. The row stays in the report, with the account's columns
  empty, as the three built-in reports' identity columns already were; the name and username
  stored with an acknowledgement are still there.

### Second security audit of November 2026 (version 2026100504)

#### Security

- **A hidden course closes its notices and reports to a role that may not enter it.** The
  per-notice report pages, core's report web service, the report download and the file gate's
  author branch asked for the course capability and an active enrolment, and not what Moodle asks
  first of a hidden course. A capability held in a course, and not at the system level, now also
  needs `moodle/course:viewhiddencourses` while the course is hidden.
- **Switching delivery off stops the notice files too.** With *Enable notices* off, a reader in a
  notice's audience could still fetch its content, background and slide files by their address.
  Authors and report readers still reach them, so a notice can be staged.
- **A notice that has ended serves its files only to a session it was shown to.** They used to stay
  available to the whole audience for ever; the dialogue left open across the end keeps its pictures.
- **Separate groups hold for the audience estimate.** An author kept to their own groups could ask
  the editor's estimate for the whole course, with any rule, and subtract their own group's count;
  they could also read a colleague's count of the whole course by its job id. Both are refused, as
  the save already was.
- **The conflict warning no longer reports other courses' notices, and cannot be used to probe
  ids.** Every repeating course notice was listed to every other course's authors as "a notice in
  another course", because all course notices share one page pattern, although notices of two
  courses never meet; and the id of the notice being edited, which only takes it out of its own
  rivals, was accepted for any notice, so the rival that disappeared told whether an id named a
  competing notice elsewhere. Notices of different courses no longer compete (editor, list badge
  and list filter), and the id counts only for a notice the caller may edit under that scope.
- **The list does not name a group Moodle hides from the viewer.** A group visible to its members
  only was named in the audience column to anyone who could open the list; they now read "a group
  you cannot see".
- **The list's preview cleans a course notice for site-level viewers.** The site list offers every
  course's notices, drafts included, so a course author's script could run in a site manager's or
  site report reader's session from Site administration. The course's own authors and readers still
  get the body as written, and site notices are unchanged.
- **Page patterns are matched without a regular expression.** The pattern was turned into one and
  run against the page address the browser sends, so a long, almost-matching address against a
  pattern with several `%` cost the server up to seconds of backtracking per notice, for any
  logged-in user or guest. The result is the same for every address without a line break.
- **An Informational notice records no acceptance.** Its dialogue offers none, but the web service
  accepted one from a reader it had been shown to, and the row appeared in the acknowledgement
  reports.
- **What made an audience estimate fail is shown only under developer debugging.** The stored
  exception text, which on cron can hold the statement and its values, was returned to every author.
- **The slide rows a request may ask for are limited to 50** (or the notice's own count, when it
  already holds more), in the form and in the editor's preview, and a video link in the preview
  must be a URL, as a saved one already is.
- **Links in a saved notice carry `rel="noopener noreferrer"`** beside the `target="_blank"` they
  were already given; notices saved before keep their links until the next save.

#### Changed

- New string `notice:audience:hiddengroup`; `collision:redacted:course` is removed.

### Security audit of November 2026 (version 2026100503)

#### Security

- **Separate groups now hold for notices for the whole course.** In a course in separate groups
  mode, an author without `moodle/site:accessallgroups` could publish a notice for everyone in the
  course (by leaving the groups field empty, or by having no group, when the field was hidden), and
  could edit, switch, reset or delete the course-wide notices of a coordinator. They must now
  choose at least one of their own groups; the field is shown to them even with no group to offer,
  and the save refuses an empty choice. They still read a notice for the whole course and its
  reports, and the list offers them its preview and reports only.
- **The reports respect separate groups row by row.** The acknowledgement, dismissal and course
  reports listed a confined reader every participant who had answered a notice for the whole
  course, or a notice whose members had since changed groups, with their identity fields, on screen
  and in every download. They now list only the participants who share one of the reader's groups.
- **A rival notice for another group is no longer named.** The conflict warning (in the editor and
  after a save) gave a confined author the title of a repeating notice aimed only at another group;
  it now says "a notice for groups you cannot access". The counts above the list no longer include
  such notices either.
- **A suspended or ended enrolment closes the course's notices and reports.** A course role
  outlives its enrolment, and the per-notice report pages, core's report web service and the report
  download asked only the capability, so an ex-tutor kept reading and exporting the reports. A
  capability held in a course, and not at the system level, now counts only with an active
  enrolment or `moodle/course:view`, on every route.
- **Report cells clean the notice body.** A custom report with the notice's Content column rendered
  every notice of the site, course notices included, without cleaning, so a course author's script
  ran in the session of the administrator who opened the report. The column now cleans the body;
  the dialogue still renders it as written, as `local/awareness:managecourse`'s `RISK_XSS` declares.
- **Notice files that are not media or PDF are downloaded.** The content area accepts any file, and
  an HTML or XML document opened from it rendered as the site. Images (but SVG, which core already
  downloads), audio, video and PDF still open in the browser.
- **A site notice limited to courses or categories serves its files to those courses only.** Its
  images and attachments were served to anyone logged in who guessed the notice's id. They now need
  a place in a listed course, or in a course of a listed category.
- **An audience estimate is reported only to the author who asked for it.** A save whose filters
  matched another author's estimate in progress joined that estimate, and the other author was then
  notified with the saved notice's title. A save now joins only its own author's estimate.

#### Fixed

- A reader holding only the reports capability saw broken images in the list's preview of an
  unpublished notice: the file gate admitted authors only.

### Plugins directory submission guidelines (version 2026100502)

#### Fixed

- The acknowledgement, dismissal and course reports showed every row's username and ID number to
  any reader of the reports. They now show the user's identity fields as the site configures them
  in *Show user identity* (`showuseridentity`), each as a column and a filter, under core's rules
  and in the notice's context (the course, for a course notice), as core's own reports do: the
  viewer needs `moodle/site:viewuseridentity`, a field in *Hide user fields* needs
  `moodle/course:viewhiddenuserfields` (in a course) or `moodle/user:viewhiddendetails`, and a
  custom profile field shows only where its visibility lets the viewer see it (core's report
  builder also checks that at the site). With core's default
  the email is shown. The values are the user's current ones, read through core's user entity, and
  a deleted user shows none. The username and ID number copied into each row are no longer columns
  or filters of these three reports; they stay in the table and in the custom report sources.
- Every stylesheet selector now names the component. The plugin's classes were renamed from `la-*`,
  `awareness` and `competency-picker-item` to `local-awareness-*` (the dialogue is
  `.local-awareness-notice`, the audience panel's chip `.local-awareness-rulechip`), and the
  dialogue's two id rules are read inside it. A theme that styled the old names must follow them.
- The tests that read `lang/pt_br` skip it when it is absent, so the suite runs from the release
  package.

#### Added

- `LICENSE` (the GPL v3 text, as `COPYING.txt`), shipped in the package.
- `tests/marketplace_readiness_test.php`, the fleet's file-reading check of the directory's
  requirements (licence files, English-only package, data-only lang files, README coverage,
  setting names, scoped CSS, boilerplate, privacy cover of stamped core rows).
- README sections "Data stored" (every table, what it keeps, how long, what removes it, and what a
  data request exports and deletes), the two missing settings, the scheduled tasks, identity fields
  in the reports, "Translations" and "License".
- `mutations/gates.conf`, the mutation spec of these guards (export-ignored).

#### Changed

- `lang/pt_br` leaves the release package (`export-ignore`): the plugins directory accepts only
  English strings, and the Brazilian Portuguese translation reaches sites through AMOS. It stays
  in the repository.
- The README no longer calls the audience estimate asynchronous (it is interactive below the
  *Interactive audience estimate limit*) or the notice cache session-based (both caches are
  application caches).

## [v5.3-r1] - 2026-10-21

### Moodle 5.3 clean-up on `main` (version 2026100501)

`main` runs on Moodle 5.3 only, so the code that existed for Moodle 4.5 is gone from it; the
`MOODLE_405_STABLE` branch keeps it.

- The Bootstrap 4 utility polyfill at the tail of `styles.css` (including the row-menu
  `.no-overflow .dropdown` backport), the `local\bootstrap` class and the `mark_page()` call on
  the five plugin pages are removed. `bootstrap_compat_test` keeps the arms that still guard
  something: deprecated Bootstrap 4 class names, badge text colours, data-API pairing (new work is
  backported to 4.5) and no `--mds-*` declarations.
- Test metadata moved from docblocks to PHPUnit attributes (`#[CoversClass]`, `#[CoversMethod]`,
  `#[CoversFunction]`, `#[CoversNothing]`, `#[DataProvider]`), which clears PHPUnit 11's
  deprecations for docblock metadata.
- `#[\Override]` on every method that overrides or implements a parent or interface method, so a
  signature change in core fails at class load instead of leaving a silent new method. The
  `execute*` methods of the web service classes carry none: `core_external\external_api`
  declares none of them.

### One branch per Moodle version (version 2026100500)

The plugin now has one branch per Moodle version, each supporting that version only, and each
numbering its versions inside that version's range:

| Branch | Moodle | `$plugin->version` | Release |
|---|---|---|---|
| `main` = `MOODLE_503_STABLE` | 5.3 | `20261005XX` | `v5.3-r<N>` |
| `MOODLE_502_STABLE` | 5.2 | `20260420XX` | `v5.2-r<N>` |
| `MOODLE_501_STABLE` | 5.1 | `20251006XX` | `v5.1-r<N>` |
| `MOODLE_405_STABLE` | 4.5 | `20241007XX` | `v4.5-r<N>` |

Moodle 5.0 is no longer tested. New work lands on `main` and is backported. Releases are tags
`v<moodle>-r<N>` with the `git archive` zip attached on GitHub; the moodle.org release workflow is
removed.

The upgrade steps up to version 2026101303 were numbered by date, above the 4.5, 5.1 and 5.2
ranges, so a site that lowered its version to switch branches would have run them again. They are
removed. `db/upgrade.php` now refuses a site whose schema never reached them. A site running
Awareness switches like this:

1. Upgrade to version 2026101303, the last date-numbered version, which runs every earlier step.
2. Replace the plugin's files with the branch for the site's Moodle version.
3. Set the version just below that branch's first number:
   `php admin/cli/cfg.php --component=local_awareness --name=version --set=<number>`, where the
   number is `2026100499` for 5.3, `2026041999` for 5.2, `2025100599` for 5.1 and `2024100699`
   for 4.5.
4. Run `php admin/cli/upgrade.php`.

Step 3 must come after step 2: with the old files still in place, a lowered version runs every
old step again.

### The editor's and the list's reads no longer hold the session lock (version 2026101303)

Six read web services now declare `'readonlysession' => true`, as core does for its own reads:
`check_collision`, `search_roles`, `search_courses`, `get_estimate` (polled every ten seconds while
an estimate runs), `preview_notice` and `render_notice`. They no longer wait for the editor's other
requests of the same session, or delay them. This takes effect only on a site that sets
`$CFG->enable_read_only_sessions`, with its session-mode caches mapped outside the session store.
None of them writes `$SESSION` or a `$USER` field; the plugin's caches are application-mode.

`local_awareness_getnotices`, the reader's one call on every page, keeps the lock on purpose.
`helper::select_for_display()` records each notice it hands over in `$USER->awarenessshown`, the
dismiss and acknowledge services refuse a notice that record does not hold, and a read-only request
would drop the record without an error. `tests/external/readonly_session_test.php` pins both: the
six carry the flag and leave `$SESSION` as they found it, each call from an empty session, and
`getnotices` and every write do not carry it. Measured on Moodle 5.2 with the site flag on, four
simultaneous calls took 2.0 to 7.5 times one call before the change and 1.1 to 2.3 times after it.

### The image layout's close cross turns white on hover again (version 2026101302)

On Moodle 5.x the image layout's floating close button kept a black cross when the pointer or the
keyboard focus turned its disc to the brand colour: Bootstrap 5 draws that cross as an image, which
takes no colour. The image layout now shows the text cross on both branches, so the hover turns it
white as designed; every other layout keeps the theme's own cross. The dialogue records once, when it
is first shown, which cross the theme draws, and the stylesheet shows one of the two.

### Course report of acknowledgements and dismissals (version 2026101301)

A course's Reports page now lists "Notice acknowledgements and dismissals": every acknowledgement
and dismissal recorded on the course's own notices, one row each, with the notice title, the action
and the date, filterable and downloadable. It is offered to whoever may read the course's reports
and keeps to the course's group separation, as the notice list does; the per-notice reports are
unchanged.

### One close cross on Moodle 5.x (version 2026101300)

The notice dialogue showed two overlapping crosses on its close button on Moodle 5.x, in the
reader's dialogue and in both previews. The template carries the text cross that Moodle 4.5's
Bootstrap 4 button needs; Bootstrap 5 draws its own as an image, so the dialogue now drops the
text cross wherever the theme draws one. Moodle 4.5 is unchanged.

### Loose ends after the code audit (version 2026092500)

The "audience estimate ready" message shows the notice title the way the notice list does: filters
run in the notice's own context, so a multilang title shows one language, and an ampersand is no
longer sent as "&amp;" in the plain-text subject, body and short message. When an estimate failed
without a reason, the editor's audience panel showed "Estimate failed:" with nothing after it; it now
says the server did not return an answer, as the other failed estimates already did.

The notice list no longer offers Edit on a notice whose course has been deleted, since the editor
refuses to open it; preview, enable and disable, recalculate, ask everyone again, the reports and
delete are still offered. A saved link to the notice list or the editor that names a deleted course
no longer ends in a database error: someone who may open the site notice list is sent there with a
warning, and anyone else gets Moodle's standard "invalid course ID" error.

Tests and housekeeping: a coverage run no longer stops on an invalid `@covers` tag, dead local
variables are gone so the strict phpmd ruleset reports nothing, three JavaScript modules carry the
same copyright line as the others, and the August reconciliation document records that it is closed
except for the release itself.

### Fixes to access, escaping and behaviour found by the code audit (version 2026092401)

**Access and group reach.** A course author confined to their own groups (separate groups, without
"Access all groups") could still preview, from the notice list, a notice aimed only at another
group, and open its acknowledgement and dismissal reports, including through core's report web
services. The preview and both reports now apply the same reach as the list and the pages. The
preview also gives the same "The notice does not exist" answer for every notice the viewer may not
see, so it can no longer tell which ids name notices in other courses or at the site. The "Saved.
This repeating notice reaches the same pages as…" warning no longer shows a course author the titles
of site notices or of other courses' notices; it describes them instead.

**Who gets which link.** Users who hold only "View reports" can now open Site administration >
Awareness > Manage notice, read-only; creating and editing still need the manage capability. The
list's acknowledgement and dismissal report links now open the reports directly, so a reports-only
user is no longer sent to a permission error, and they are offered only to users who may read that
notice's reports. An empty list offers "Create new notice" only to users who may create one. Course
authors now receive the "Audience estimate finished" notification and can configure it in their
preferences; it links a course notice to that course's list. As a side effect, every user now sees
that notification in their preferences. The web service definitions list the course-level
capabilities each service accepts.

**Logs.** Events about a course notice (created, updated, enabled, disabled, reset, deleted,
dismissed, acknowledged, link clicked) are logged in that course's context, so they appear in the
course's logs, and their links open the course's notice list. Site notices are still logged in the
system context.

**Audience rules.** The front page role in a role rule now follows core: it counts only with the role
context "All", never with "System", and never for the guest; the audience estimate agrees. A notice
aimed at named themes is withheld when the reader's theme cannot be worked out, as every other rule
withholds a notice whose referent it cannot resolve; it used to be shown to everyone. A notice whose
stored filter data is a bare value no longer raises a PHP warning. The help for "Apply to URL match"
now says when a pattern must match the whole address (no %) and when only its beginning (any %).
"Role context" has a help text too, saying what each choice counts, including the default role for
all users and the default site home role, which count for "All" (both) and "System" (the default
role for all users only).

**Names and titles.** Names holding "&", "<" or ">" are no longer shown double-escaped ("A &amp;amp;
B") in the notice list: the title's tooltip, the course name on the site list and the group line.
Cohort names and competing notices' titles in the list, and cohort names in the editor's cohort
picker, now go through the text filters, so a multi-language name shows one language. Titles in the
collision warning, in the audience messages after a save or a recalculation and in the reset and
delete confirmations are formatted the same way.

**Behaviour.** A failed audience recalculation is reported as an error instead of "up to date", and a
failure during a save as a warning. A repeating notice whose end date has passed no longer counts as
competing, in the list's badge, its "Competing" filter or the editor's warning; one scheduled to start
later still does. The editor's warning, and the one shown after a save, also stay silent while the
notice being edited has itself ended, since it can never show again; the editor checks again when
"Perpetual" or the end date changes, and for this the `local_awareness_check_collision` web service
takes two optional parameters, `perpetual` and `timeend` (the end date as the form's date selector
holds it, read in the user's calendar and timezone), and a client that sends neither gets the answer it
got before. Saving a course notice no longer queues a second audience estimate when the editor has
already started one for the same form, and an upgrade step keeps the counts already stored for course
notices current rather than marking them "Filters changed". Clicking a link in a notice that the plugin
does not track, such as a video link no player embedded or a link a text filter added, no longer shows
the reader an error. Closing an informational notice by clicking outside it or pressing Escape presses
one close button rather than all three. The editor's preview uses the notice's own course even when the
page address does not name it. The audience panel shows a translated message when the server gives no
usable answer. The course picker needs two characters, not two bytes, before it searches. The notice
list no longer fails when a notice aimed at groups belongs to a course that was deleted, and an
administrator can preview it and open its reports; the list no longer reads every course to decide
which group-targeted notices a viewer may see. A course notice left behind when its course was deleted
used to make the editor page fail on every action; a site administrator can now delete, disable,
enable, reset and recalculate it, and every action returns to the site list, while opening it for
editing is refused with an explanation, because no page can show it. In the acknowledged and dismissed
notices custom reports, the Action column now shows a number under Sum or Average, the number of
acknowledgements or their share, where it used to show an action name whenever the result was 0 or 1
(and, on Moodle 4.5, for an Average of 0.5); reports already saved with these aggregations show the
number too. The audience estimate task shows its translated name in the task logs. The carousel slides
table is now declared in the privacy metadata.

**Accessibility and layout.** The notice dialogue's buttons, close button, acknowledgement checkbox
and carousel controls show a clear keyboard focus ring, a 3px outline in the site's brand colour; the
carousel's own ring could never show before. In the editor, Preview, Save and Cancel now come after
the Behaviour section, so keyboard users reach the scheduling fields before Save. On Moodle 4.5 the
actions menu of the last rows in the notice list is no longer cut off. The editor's page title is
back at its designed size, and the rule hiding the dropdown arrow of the two course search fields now
applies only in the editor.

**Removed.** Unused internal API: `helper::retrieve_notice()`, `format_interval_time()`,
`format_boolean()`, `get_course_name()`, `get_all_courses_options()`, `awareness::get_all_notices()`,
`window::open_sql()` and `linkhistory::count_clicked_links()`; the unused string
`timeformat:resetinterval`; the editor page's `acknowledged_report` and `dismissed_report` actions,
which nothing links to any more; and unused style rules. The fixes are pinned by PHPUnit tests that
fail when they are reverted, except the messages the editor page passes to a redirect, which no test
can read, and the source-scanning tests were tightened so that they can fail again. The audience
estimate task now takes its estimator from core's dependency injection container (`\core\di`), so a
test can make an estimate fail; its behaviour is unchanged.

### Code comments rewritten for Moodle developers (version 2026092400)

Every comment in the plugin was audited against Moodle's guidance on comments. History, incident
stories, audit and planning identifiers and references to the development environment left the
code; the non-obvious reasons, contracts and version differences stayed, shorter. 228 comments that
no longer matched the code they describe were corrected. No code changed: the AMD modules were
rebuilt only because their source maps carry the comment text.

### Four more layouts: Split, Minimal, Banner, and the Image alone (version 2026090601)

The three layouts the first release deferred, and a fourth that was asked for since: a notice that
is **a picture and nothing else**.

**Image.** The uploaded image is the whole dialogue: the dialog shrinks to it, the chrome goes,
and the close button floats outside the top corner on a light disc, so no picture can swallow it.
There is no footer and no acknowledgement; closing is what records the visit, as it does for any
Informational notice, and Informational is the only level the layout accepts — a reader could
neither accept nor be blocked by a dialogue with no button to do it. The title names the picture
for a screen reader and is required as ever; the text is optional, and what an author writes is
read as the picture's description and shown to nobody. The layout refuses to save without an image.

**Split.** The image as a panel beside the text, in the site's colour when there is none. The
content box becomes a grid so the media band, which sits between the header and the body in the
DOM, can span the side; below 40rem the panel returns to a band across the top.

**Minimal.** A narrow box with the chrome stripped. No room for the acknowledgement box.

**Banner.** A one-line strip across the whole width against the top or the bottom edge — the
title, the first line of the text, the buttons, the close. Informational only, and only those two
positions; the header is flattened into the row with `display: contents`, which keeps the element,
the dialogue's name and the close button where the contract test expects them.

**A rule that fights a utility the template wears is dead, and a test now says so.** Bootstrap
declares its utilities with `!important`, so a plugin declaration on the same property of the same
element never applies whatever its specificity. Four had shipped that way: a banner's and a
fullscreen dialogue's `border-radius` against `rounded`, a card body's `padding-top` against
`py-3`, and the dialogue's own `box-shadow` against `shadow-lg`, the last one from the plugin's
first day. `rounded` left the template — the radius is the plugin's own rule now, zeroed for the
banner and the fullscreen dialogue — and the other three declarations are gone.
`motion_contract_test` reads the template's class lists and refuses any such rule from here on.

**Also from the review.** The text keeps its required marker on every layout that needs a text,
through a server rule added once the layout is known; the image layout's dialogue points at its
offscreen text with `aria-describedby`, so a screen reader hears the description rather than the
title twice; the split panel leads the column on a narrow screen, as its comment already said; and
the editor's preview of an image layout with nothing uploaded yet shows the classic dialogue
instead of an empty one, the way an unknown value does — and previews a banner at the top with
Informational, the levels and positions the save would keep.

**What moved underneath.** The persistent now says which insistence levels a layout can honour
(`insistence_levels_for()`), which layouts paint the image in the band (`BAND`) and which are
compact (`COMPACT`); the form and the two JavaScript mirrors read those, and the contract test
pins the mirrors against them. The "Background image" field is now "Image", because for two
layouts it is the image. The text's client-side required rule became a server rule that asks the
layout, since a client rule cannot. The layout picker's order changed to the author's: Classic,
Hero image, Split, Minimal, Full screen, Card, Banner, Image, Video, Carousel.

### A slide listed twice is refused (version 2026090412)

Rows are matched to stored slides by their hidden id, so a request carrying the same id on two rows
would write the same record twice — the later row winning, the earlier lost without a word — and
delete, with its file, any slide the rows no longer named. Nothing in the editor produces such a
request; a client that does, by hand or by a bug, is now refused rather than reconciled by guesswork.

Twice, on purpose. The form refuses it on the row that repeats the id, for a carousel arriving from
a browser. `helper::slide_rows()` refuses it again before the notice itself is written, whatever the
layout, so a save that bypasses the form changes nothing at all, and `process_slides()` once more for a caller that built
its rows some other way. Both refusals are pinned by tests that break each guard on its own.

### A slide can be moved, and the strip is numbered by place (version 2026090411)

**The only way to change a carousel's order was to delete a slide and add it again**, uploading
its image a second time. Each slide's heading now carries Move up and Move down beside Remove, and
the order on screen is the order the reader gets.

**No order column, and no script.** The order was always the row order — the save path numbers the
slides from the rows it receives — so what was missing was a way to change the rows. The two buttons
are no-submit, the mechanism core's own repeat deletion uses: a press re-renders the form with the
two rows' values exchanged, through constants, and saves nothing until the author does. Everything a
row carries moves with it, the hidden id included, so a stored slide keeps its id and the image filed
under it. A press at an end of the strip changes nothing, and those two buttons are disabled to say
so.

**The heading is the slide's place, not its row index.** Core numbers a repeated row by index, so a
strip that had lost its second slide read 1, 3; it now reads 1, 2, and so do the buttons' accessible
names. A moved slide hands the focus to the same action in its new place, because the press reloads
the page and a keyboard user moving a slide twice would otherwise start from the top each time.

Everything that reads the rows — validation by index, the preview reading them in document order,
the reconciliation on save — is untouched: it sees rows in the order shown, which is the whole point.

**The defaults pair each row with the slide it carries.** `get_default_data()` used to pair a row's
draft area with the slide stored at that index, which after a move is another slide; a submitted
value outranks a default, so the pairing was discarded rather than saved, but nothing should rely on
being discarded. The pairing is now read from the ids the rows post, and a test pins it.

**Enter no longer removes the first slide.** The form's default button — the first submit in the
document — used to be the first row's Remove, so the Enter key in a text field deleted a slide,
visible or hidden, and re-rendered. It is now the first row's Move up, which is disabled, and a form
whose default button is disabled submits nothing implicitly. That is quieter, not right: Enter-to-save
needs a submit before the slide rows, and is left as a decision.

**Also: the rail's brand-coloured heading segment now paints.** It never had, since it was drawn:
the rail rule excluded the Add button with `:not([id])`, which counts as a sixth step of specificity,
and the heading's five-step rule lost to it on every row. The exclusion is now a reset rule of its
own, after the heading's, and the measurement that found it — the heading row's `border-left-color`
computed to the line colour — is the check to repeat on any change to those three rules.

### A slide says what it shows, and a slide is visibly one thing (version 2026090410)

**Both media fields sat open at once**, although a slide can only carry one, and the author found
out which one counted by saving. Each slide now says what it shows — an image or a video — and only
that control is offered. The choice is honoured on both paths: validation stops reading the
abandoned field, and the save clears it rather than storing a link the author switched away from,
which would have won, because a slide with a link is a video slide.

The old refusal stands for any payload carrying no choice at all. Assuming one there would silently
drop what was sent, which is worse than refusing it; what the picker changes is that an author can
no longer reach that refusal.

**And a slide is marked as one thing** — a rail down its rows and a heading on the first, where a
dashed line used to be the only sign of where one ended.

**Not a single card, and the reason is worth recording.** Two routes to one were tried and measured.
Wrapping a slide's fields in a `group` makes it one row: `hideIf` and `setType` do reach a group's
children, the delete button stays a no-submit server side, and the client hints core gives it can be
restored by hand — but core renders a group's children **without their labels**, and two controls
arrived on screen with none. This editor has shipped reachable unlabelled fields once already.
Drawing one box across the rows instead fails on core's `.mb-3`, 16px of margin declared
`!important`, which a plugin forbidden `!important` cannot close up. Both findings are in the
stylesheet beside the rule they explain.

### The audience estimate sits with the rules it estimates (version 2026090409)

**The number describing the audience was rendered after the whole form.** An author narrowing a
cohort or a role had to scroll past the appearance and scheduling sections to see what it did, and
back up to change it again. The panel is the answer to the audience section's question, so the form
renders it into that section — as markup, not by moving a rendered block with script, which is the
mistake this editor already made once and paid for in fields that were focusable while painted
nowhere.

The context it needs was built inside `editor_page::export_for_template()`, which runs *after* the
form has been rendered and handed to it, so it moved to its own `output\audience_panel`
renderable that both sides can ask. A test pins containment rather than order: order alone would
still pass if the panel merely moved up one section.

This is what remains of the rail from the approved wireframe, and deliberately so — with the
preview staying a modal, a fixed column holding one number and one button is width spent on
nothing. The estimate belongs beside the fields that change it; the sticky footer keeps Save and
Preview.

### The editor is read in the order the author decides things (version 2026090408)

**Scheduling used to sit second.** The sections ran content, behaviour, audience, appearance — so a
reset interval and an expiry date stood between the author and the audience they were choosing.
Behaviour is the last decision, so it is the last section: what it says, who gets it, how it looks,
when it runs. The order is the order `definition()` adds the headers in and nothing else recorded
it, so a test now pins it under both scopes — a reordering is a design change, and one that happens
by accident should fail.

**The title is written like a title.** It was a 343px box carrying the same weight as "Modal
height"; it now takes the row and is set at the size a reader will see it, forming one writing
surface with the content editor below. The border stays: the mockup this came from drew it
borderless, and a borderless box in a form whose every other control has an edge reads as something
you cannot type in. Two measurements were needed rather than one — widening the ROW left the input
at its intrinsic width, because core puts `width: auto` on a `.form-control` inside the `.d-flex`
column every moodleform field sits in.

The other half of that mockup — two fields to a row, labels above rather than beside — was already
shipped, and is left alone.

### The appearance section shows the choice instead of describing it (version 2026090407)

**Three controls in that section asked visual questions and answered them with text.**

The layout picker's six thumbnails were 8.5rem wide and carried a name each, which is not enough to
tell Hero from Video, and the sentence saying what a layout is *for* lived in the help text beside
the group — read by whoever opens a help icon while comparing six thumbnails, which is nobody. Each
card is wider now and carries that sentence.

The position picker was seven radios reading "Top start", "Top", "Top end": phrases describing a
place where a picture of one shows it. Each radio's label is now a cell of a drawn screen holding
the shape the dialogue would take there, with the name carried offscreen — a radio with no visible
text still needs its accessible name, in the plugin's own offscreen class, because
`visually-hidden` is a Bootstrap 5 name and dead on 4.5 in an ungated surface. The geometry is
unchanged and still flex rather than grid, for the reason written beside it: core's `.d-flex` is
`display: flex !important` and no plugin rule can beat it.

**And the field stops vanishing.** A fullscreen dialogue has no position, so the whole group used to
be hidden by a server-side `hideIf` — a control that disappears reads as a fault, and leaves the
author no way to learn that the choice stopped applying. The screen fills instead, the radios are
disabled, and a note beside it says why. The note's text is rendered by the form and only unhidden
by the module, so nothing writes user-facing text from script.

### A course notice fires on its course's main page, and stops asking where (version 2026090406)

**The course editor's "Display restrictions" section held one field describing a reach the notice
does not have.** A course notice cannot leave its course — `filter_course` is forced — so every
honest answer to the URL pattern was a subset of one course's pages, while the field's help text
offered the whole site. The section is gone from the course form, and `author_scope` writes the
course's own main page instead: FORCE for `pathmatch` under a course scope, LEAVE at the site,
where the pattern is still the author's to write. The stored value is a pattern the existing
matcher already understands, so nothing in the display path changed shape; the reader's page
arrives as path plus query, which is why it carries a wildcard. A page-type choice in the shape of
a block's — "any course page" against "any course main page" — is the intended successor, and this
is its first member.

Three things followed from it, each of which would have been a quiet defect. The save path had
never written `pathmatch` back onto the record, because until now no scope wrote it, so the first
save under the new rule stored null. The collision warning compares page reach, and a course
author's editor would have compared the empty pattern — which overlaps everything — and warned
about every repeating notice on the site; both the web service and the page now ask the scope for
the reach rather than the form. And the warning itself rendered inside the field that no longer
exists, so it moved to the Reach line, which is the line that says where the notice fires and the
right place to say what it will compete with.

**The audience estimate no longer hands a course author their own scope back.** The only context
restriction a course notice can carry is the page it fires on, and the scope wrote that — reporting
it as a restriction the author chose, spelled as a raw URL pattern, describes a choice they did not
make in a language they did not use.

### The group picker appears where the groups are, and the competency picker says what is missing (version 2026090405)

**The group mode was gating the picker, and it is the wrong question.** A course's group mode
governs how *activities* separate participants; it does not decide whether the course has groups or
whether a notice may address one, and core ships every course at "No groups" while group management
works there unchanged. Gating on it hid the field on every real course of the dev site — the three
with the most groups, 300, 30 and 9, all sit at `NOGROUPS`. What decides the picker now is whether
there is a group to offer. Separation is still the mode's business, and still `is_restricted()`'s
alone: a separate-groups course without `moodle/site:accessallgroups` confines an author to their
own groups exactly as before.

**The competency picker told the author the wrong thing was missing.** Under a course scope it
offers only the frameworks holding a competency linked to that course, so an empty list there
almost always means the course has none — but the warning read "No competency frameworks
available", which sends the author looking for frameworks the site already has. It now says the
course has no competencies linked to it, and what to do about it. Reported from the browser on a
site with two frameworks and no course linked to either.

### A course notice can be aimed at groups, on Moodle's own terms (version 2026090404)

**A course notice may now name the groups it is for.** A `Groups` picker joins the audience
section of the course editor, stored as `filter_groups` inside the notice's filter payload like
every rule since cohorts, and only members of a named group receive the notice: the delivery path
and the write-path gate both read membership from `{groups_members}` through core's per-user cache,
hidden groups included, because a member of a hidden group is still a member. The audience estimate
counts the same membership and names the groups in its chip, the manage list shows them under the
audience count beside the cohorts, and a notice naming no group reaches everyone in the course as
before.

**Who may address a group is decided the way core decides it, not by the plugin.** A new
`local\group_scope` lifts `groups_get_activity_allowed_groups()` to the course: in visible groups
mode, or with `moodle/site:accessallgroups` in the course, every participation group; in separate
groups mode without the capability, only the groups the author belongs to; with groups switched
off, no picker at all, as core's own group menus disappear. The author scope RESTRICTS the field in a
course and FORBIDS it at the site, which has no course and so no groups, so a hand-made request
naming another group is refused on the field, not narrowed in silence.

**And separate groups mean separate notices.** A teacher confined to their own groups neither sees
nor changes a notice aimed only at other groups: the manage list excludes it in SQL, from the few
rows naming a group at all, so the pager stays honest; the editor, the two reports and the manage
list's preview answer "no such notice" for it, the same answer a notice outside the caller's course
gets, so an id cannot be probed across groups any more than across courses; and every action —
enable, disable, reset, delete, update — refuses it naming `moodle/site:accessallgroups`, which is
what would open it. A manager who can access all groups does all of this, as in every other part of
Moodle.

**What an author may target and who may reach a stored notice are two questions, and only the
second one is about separation.** Targeting is the picker's set. Reaching is refused only by
separate groups, and only over groups that still exist and still participate — a group deleted
after the notice was written, or one core will not let participate, confines nobody. The other way
round, deleting a group would have hidden the notices naming it from every single person, leaving
the one row that needs fixing as the one nobody could see; that is the trap `author_scope::exists()`
already avoids for a deleted course, and it is avoided here for the same reason. Groupings are not
part of this: a notice names groups, and a grouping is picked by naming its groups.

### The chosen layout is marked, and the positions sit in their grid (version 2026090403)

**The layout picker showed no mark on the chosen layout.** Core renders a grouped radio as
`<label><input> ...</label>`, the input inside its label, on 4.5 and 5.2 alike, and the picker's
state rules were written `input:checked + label`, which matches nothing in that markup. With the
radio itself hidden behind the thumbnail, nothing distinguished the chosen layout from the rest.
The rules now read the sibling the radio actually has (`+ .la-layout-option`): the chosen card gets
a brand border, a ring and a tinted fill, and keyboard focus keeps its own outline. The position
radios were meant to sit in a 3x3 grid and never did, twice over: the rule missed the `fieldset`
core puts around a group, and it set `display: grid` on core's `.d-flex`, whose display is
`!important` on both branches, a declaration the plugin, which may not write `!important`, can
never win. The grid is flex geometry now, and the form emits the seven anchors in reading order
(top row, centre, bottom row), so what a screen reader announces is the order a sighted reader
sees. Two contracts pin the defect class: a rendered-form test asserts the option is the radio's
next sibling inside its label, and the stylesheet test refuses any state rule reaching for a label
after a radio, and any `display` set on a Bootstrap display utility.

**Preview died with `invalidrecord` on a site that had upgraded during development.** Not a code
change: `external_functions` is refreshed only when the plugin version rises, so a site already at
2026090402 before `db/services.php` gained `local_awareness_preview_notice` and
`local_awareness_render_notice` never registered them. A site upgrading from any earlier version
gets them; this bump re-registers them on one that upgraded mid-way.

### A notice chooses its layout, its place on the screen and its entrance (version 2026090402)

**Every notice used to be the same dialogue: a header, a body and a footer, centred, arriving with
no motion.** An author now chooses a layout (`classic`, `hero`, `fullscreen`, `card`, `video`,
`carousel`), a position (centre, top, bottom, and the four corners for the card) and an entrance
animation (`none`, `fade`, `slide`, `zoom`, `spring`). The choices are three columns on the notice
with defaults equal to what every existing notice already renders as, so the upgrade changes nothing
a reader can see. The vocabularies live on the persistent (`awareness::TEMPLATES`, `POSITIONS`,
`ANIMATIONS`) and its `choices` gate is the one server-side check on every write path — the PARAM
types only say which characters may appear, and a misspelt layout is made of legal letters.

**The video layout takes an external link, never an upload.** `videourl` is rendered through the
site's multimedia filter, so YouTube, Vimeo and a plain MP4/WebM link all play in whatever player the
site has enabled, and a link the site does not support stays a link.

**The carousel's slides are rows, not a bullet list read back out of the content.** A new table,
`local_awareness_slides`, holds one row per slide — an image in the `slidemedia` file area keyed by
the slide's own id, or a video link, plus a plain-text caption — in order. Parsing `<ul><li>` out of
the editor was assessed and rejected: it had no author-facing schema, nothing validated it at save
time, and every bullet list already written would have been silently reinterpreted the moment a
notice switched layout. The assessment, with the measurements behind each decision, is in
`docs/MODAL-LAYOUTS-FEASIBILITY.md`; the approved prototype is `docs/mockups/notice-layouts.html`.

**The dialogue owns every class it wears, and re-applies every one of them per notice.** The
Bootstrap 4 polyfill gate is a body class four plugin pages add; the notice dialogue is injected on
every page, so it can never carry the gate and no Bootstrap 5 utility may appear in it — layouts,
positions, entrances and the carousel are `la-*` classes with hand-written CSS, ungated. The queue
reuses one dialogue and core's `show()` is a no-op on a visible one, so the entrance is played by
the plugin after every `show()`, `modal-lg` is toggled by hand (the template bakes it in), and a
notice of another shape is carried by that replayed entrance — it starts from nothing and arrives as
the new notice — while hiding stays in the one place it always was, when the queue is empty.
`hide()` now stops whatever was playing; core's only toggles classes. Reduced
motion collapses every entrance to a fade, the Behat site gets none, and the refused-click shake —
which had shipped with no guard — gets both. `center` is a real centre now: a notice that sat where
Bootstrap places a dialogue by default, against the top, sits vertically centred.

**The carousel is the plugin's own.** Bootstrap's transition classes are applied by its JavaScript
and are named differently on 4.5 and 5.2, so there is no markup that works on both; `amd/src/carousel.js`
is ~100 lines with no jQuery, the WAI-ARIA carousel pattern, arrow keys that follow the reading
direction, media paused when a slide is left, and no rotation of its own. Inactive slides carry the
`hidden` attribute, so what a test sees is what a reader sees.

**Both previews open the real dialogue, rendered by the server.** The editor's preview used to hand
the editor's raw HTML to a plain `core/modal_cancel`; with a video, slides and a layout that stopped
being "the thing that ships", because the multimedia filter runs in PHP and the slides are rows the
form has not saved yet. Two read-only web services — `local_awareness_preview_notice`, which renders
the form's fields from the author's own draft areas, and `local_awareness_render_notice`, for the
manage list — return the same payload the reader's queue receives, built by one class
(`local\notice_payload`) so the three services cannot drift. The manage list no longer carries each
notice's rendered content in a data attribute. Inside the preview the exits destroy the dialogue and
record nothing, and the document listener each dialogue registers is taken off with it.

**The form refuses what the layout cannot carry, on the field the author can act on.** A card has no
room for the acknowledgement box, a corner is the card's alone, the video layout needs an absolute
`http(s)` link, a carousel needs two slides with something on them, and a slide is an image or a
video, not both. `hideIf` hides the position for a fullscreen dialogue and the video link for every
other layout, but hiding does not stop a value travelling, so every rule lives in `extra_validation()`
— the persistent form's `validation()` is `final`. The appearance section opens on edit only for a
choice away from the defaults; the stored columns are never empty, so "holds a value" had to learn
what a default is. Detectors for `rounded-1..5`, `sticky-bottom` and `modal-fullscreen*` join the
Bootstrap compatibility test, and a motion contract test pins the two guards, the vocabulary
coverage of the stylesheet, the header staying in every layout, and the JavaScript's copies of the
vocabulary.

### The course editor: a course author reaches their notices from the course (version 2026090401)

**Everything a course author can reach, in one change**, because the foundation showed the pieces
cannot come apart: a link to an editor whose estimator, pickers and collision warning are gated
at the site is a link to a broken page.

- **A "Notices" entry in the course navigation**, for whoever holds `local/awareness:managecourse`
  in the course. Core hands this callback the site course on every front-page activity page, and
  the site has no course scope, so the callback returns before it asks for one.
- **Both pages have a course mode.** With `courseid` the manage list and the editor sit inside the
  course, are gated in the course context, and know only that course's notices. The list's scope
  travels in its filterset, which is all the AJAX refresh rebuilds the table from, so the context,
  the capability and the query cannot decide for different lists. The site list shows which course
  a course notice belongs to. In the editor the URL's course is gated *before* the notice is looked
  up, so nobody learns whether an id exists by naming it; and the notice's own scope wins over the
  URL's, so a page never overrides where a stored notice belongs.
- **The form offers only what the scope admits.** Under a course scope the fields the scope forces
  (the course, the role context) and forbids (category, theme, format) are not rendered — a field
  the author cannot change is not a field; the required course is a two-way choice; the cohorts are
  the course's wired ones; the roles are the ones a course can hold; the competency picker offers
  only the course's linked competencies — asking core for frameworks by walking *up* from the course
  context, because frameworks live at the system or a category and a walk down from a course finds
  nothing, on every site, always. What the form does not show, `extra_validation()` still refuses
  with a message on the field, under the same scope.
- **One answer for "no such notice" and "not yours".** `helper::resolve_notice_as_author()` folds
  the two refusals into the same redirect and message, on the editor and on both report pages, so
  a course author cannot learn by trying whether an id names a notice in someone else's course.
- **`viewreportscourse` alone opens the course's list read-only**: the entry in the navigation, the
  page, the preview and each notice's two reports, and nothing to create or change — the honest
  reading of the capability's name, rather than a report URL nobody is handed.
- **The five editor web services take `courseid`**, validate it as a context, gate on it as every
  author entry point does, and answer inside it. The audience estimate is confined to the course by
  the forced filter and comes back **without the per-rule chips**: each chip answers over the whole
  site by documented intent, and for a course author that is an oracle. Withheld at the read, so a
  job a site manager made for the same criteria — jobs are shared by criteria hash — still hands a
  course author none; a job outside the scope reads as no job at all. A competing notice outside
  the scope is reported as "a site notice" or "a notice in another course", not by its title, in
  the editor's warning and on the list's badge alike.
- **Deployment note.** A course-notice role needs enrolment, or `moodle/course:view`, beside
  `managecourse`: `require_login($course)` is a gate of its own, and the capability does not open
  it. No archetype holds either course capability; an administrator grants them per role. And a
  course notice's confinement is the page's, not the enrolment's: it appears on the course's pages
  to anyone who can open them, guests included where the course allows it, so a role or cohort rule
  is the way to narrow it further — the form and the README say so in those words.

Backup and restore still carry no notices, as `tool_monitor` carries no rules: a course notice does
not follow a course that is backed up and restored. The AMD modules that call the web services now
send the course with every request, and are rebuilt.

### A notice can belong to a course, and nothing a user can reach knows it yet (version 2026090400)

**The foundation for course-scoped notices, and only that.** `local_awareness.courseid` (int, NOT
NULL, default 0, foreign key to `course`) says which course a notice belongs to; 0 is the site,
which is what every existing row has always meant, so the upgrade backfills nothing.
`author_scope::of($notice)` is the one way that column is read, and every verb that acts ON a
notice — update, enable, disable, reset, delete, the file gate, both reports — now decides in the
notice's own scope rather than at the site: a course author reaches their course's notices and
nobody else's, and a site manager, whose capability inherits down, reaches them all, inside the
course's rules. Ownership is set by the scope at creation and pinned on every write, never read
from the submission: `sanitise_data()` keeps any key that is a property, and `courseid` is one now.
Moving a notice between scopes is not an edit; if it is ever wanted it is a verb of its own.

**`local/awareness:viewreportscourse` is declared**, `CONTEXT_COURSE`, `RISK_PERSONAL`, no
archetype, and the reports verb maps to it: a holder reads the acknowledgement and dismissal
reports of their course's notices and nothing else. The two system reports decide from their own
`noticeid` parameter and never from the context they were created in — the retrieve web service
takes both from the client — and they keep the system context in every scope.

**Deleting a course purges its notices**, their files and, under `cleanup_deleted_notice`, their
history, exactly as a manual delete does past its gate — and past no gate: the purge runs from the
`before_course_deleted` hook, where the person deleting the course may hold no notice capability
and `allow_delete` says nothing, because that setting governs whether a human may press Delete.
That hook and not the `course_deleted` event, whose observer would find the course and its context
already gone and fail inside a catch the event manager keeps to itself. A fault in the purge is
caught and reported rather than making a course undeletable; whatever it leaves behind is refused
to every course author, because `author_scope::exists()` is asked before any context is resolved,
and only the site capability at the system context may still disable or delete it — an orphaned
course notice is never read as the site, and never immortal either. A course notice's files, once
it is published, are served only to people who can access its course: `courseid` is a column on the
row the file gate has already loaded, so the question `check_filters()` asks with the page is asked
here the same way, `can_access_course()` with active enrolments only.

**What this deliberately does not ship: anything a user can reach.** No navigation entry, no course
mode on the manage or editor pages, no `courseid` on the five author-side web services, no form that
knows its scope. The feasibility document listed the navigation entry and the dual-mode pages here,
and the adversarial review of this cut showed why they cannot come alone: the editor's estimator,
both pickers and the collision warning are gated at the site scope, so a course author granted the
capability and handed a link would reach an editor whose central features fail. They land together,
as the course editor, in the next change — with the note that a course-notice role needs enrolment
or `moodle/course:view` beside `managecourse`, because `require_login($course)` is a gate of its own.
Backup and restore carry no notices, as `tool_monitor` carries no rules; said here so it is a
decision on the record.

### A required course that no longer exists withholds its notice

**A notice requiring completion of a course showed to everyone, for ever, the day that course was
deleted.** "Show until they have completed course X" was read as "show unless X is recorded
complete", and a deleted course records nothing: the display path skipped the course it could not
find and left the notice in — its own comment said so — the write-path gate fell through to true,
and the audience estimator's `NOT EXISTS` over `{course_completions}` went vacuously true because
deleting a course purges those rows, so the estimate grew to the whole site. Every other rule in
this plugin withholds a notice whose referent it cannot resolve; this one now does too, on all
three paths.

There is deliberately no `course_deleted` observer clearing the field: clearing it would widen
the audience, which is the outcome being fixed, and an observer can be missed — a course deleted
while the plugin was absent, a restore — where the three consumers cannot. The editor already
drops the dead course on the next edit and the author scope refuses it on save, so the notice
returns when an author says what it should require now. `tests/reqcourse_missing_course_test.php`
pins the three paths, each beside a notice whose course still exists and is incomplete, which
keeps showing and keeps counting, and each read before the deletion as well.

### One gate for every author, and an id that names nothing is refused (version 2026090301)

**A save posted against a notice that no longer existed created a new one.** `editnotice.php` read
the record with `IGNORE_MISSING` and branched on whether it found one, which is false both for "no
id" and for "an id that was deleted while this form was open" — so the save ran the create branch
and produced a duplicate with every acknowledgement gone, and nothing said so. `helper::resolve_notice()`
now turns the id a request names into the notice it means, before the form is built, and fails
closed; the editor redirects to the manage list with the message when the notice is gone.

**`helper::require_author($scope, $verb)` is the only place a plugin capability is checked.** Both
pages, the six helper verbs, the five author-side web services, the manage table, the two system
reports, their wrapper pages and the file-serving gate all pass through it with the site scope, in
place of the eleven separate `require_capability()` and `has_capability()` calls they carried. Under
a course scope it checks the site capability in the course's context — a site manager inherits
down — or the course capability there. `author_scope::context()` says where a scope is decided.

**`local/awareness:managecourse` is declared, and nobody holds it.** `CONTEXT_COURSE`, `RISK_XSS`
alone — a course notice is still unfiltered HTML into that course's modal, but changes no site
configuration, the line core draws between `tool/monitor:managetool` and `managerules` — and no
archetype, by decision. It exists now so that the seam's course branch is real code with real
tests rather than a name nothing resolves; no page grants it until the foundation lands.

**The collision web service no longer fails the whole response on a title with a bare `<`.** Its
return slot is `PARAM_TEXT`, whose cleaner runs `strip_tags()`, and `clean_returnvalue()` throws
when the cleaned value differs from the original. Titles are stripped for that slot now.

The reports' `can_view()` and wrapper pages keep the system context on purpose: their rows are
selected over a site-wide table, and the context and the row set have to move together, in the
wiring PR. The collision decision for a course author is written into
`docs/SCOPE-VALIDATOR-FEASIBILITY.md`.

### The datasource stress tests no longer depend on the clock

**`link_history_test::test_stress_datasource` failed once, on one leg of a local matrix, with
"Failed asserting that 4 matches expected 1".** Core's aggregation stress helper asserts that one
content fetch emits exactly one `debugging()` call per deprecated column — this plugin has one,
`notice:forcelogout` — and that call is emitted every time `datasource::get_active_columns()`
rebuilds its memo. The memo is reused only while its build time is later than the moment the
report's elements were last modified, both `microtime(true)` readings taken milliseconds apart;
a fetch reaches the method four times. So whenever the second reading is not strictly later than
the first — a backwards step, or an equal read under contention — every call rebuilds and the
assertion sees four. Reproduced by forcing the memo to miss:
exactly four, all the same message — and the failed leg's own log, kept by `mdl ci --matrix`,
shows the four identical messages with a backtrace into each call site. Measured: the Docker
Desktop VM's wall clock, watched against its monotonic clock for twenty-five minutes while the CI
legs ran, stepped seventeen times, up to 4.4 ms backwards; on the dev stack the first rebuild
follows the update by under a millisecond and the last by a few, so a step of that size covers the
window. Nothing in the plugin is wrong, and nothing in a test can steady the environment's clock.

The five datasource tests now extend `tests/reportbuilder/datasource/datasource_testcase.php`,
which brackets every content fetch: the report instance is rebuilt fresh, the "last modified"
stamp is set below any possible build time, and afterwards the columns and conditions the fetch
used are checked against the database rows — so the stamp cannot validate a memo that was never
rebuilt. Core's assertion is untouched and still runs, and so does the column stress helper's, which
has the same exposure; a forced clock step now yields one call, and with the step forced, removing
either half of the bracket turns the tests red. Under a well-behaved clock the stamp looks inert,
which is exactly why the flake was rare. The control costs two assertions per fetch, about 1800
fetches a suite, some 15 % of the suite's time on the CI runner.

### Every audience field is checked on the way in (version 2026090300)

**Nothing validated ten of the eleven audience and context fields a notice carries.** Three of
the form's pickers are ajax autocompletes, whose values core declines to validate server-side
("when this was an ajax request, we do not know the allowed list of values"); a non-ajax select
skips its allowlist whenever its option list is empty; and `helper::sanitise_data()` could never
have helped, because both write paths fold the filter fields into the opaque `filtervalues`
string before it runs. Only cohorts were checked. A hand-made request could save a notice naming
any course, category, role or competency id, installed or not — and the speculative audience
estimate, which runs before any save, counted active enrolments for any course id it was handed.

**`author_scope` is the boundary now, on every path that accepts criteria.** Both write paths
(`helper::create_new_notice()`, `helper::update_notice()`), the `estimate_audience` web service
and the form's own validation run the submitted fields through it first. Under the site scope,
the one every author has today, the rule is existence: a course, category, role, competency,
format or theme that is named has to be one the site actually has, and `filter_role_context` has
to be one of the four offered levels. The form reports the field to fix; a request that bypassed
the form is refused with `invalid_parameter_exception` rather than quietly edited. Cohorts keep
their documented behaviour and are narrowed silently.

**The course scope is written and tested, and nothing in production can construct it yet.**
`author_scope::course($courseid)` forces the course and `CONTEXT_COURSE`, forbids category,
format and theme, restricts the required course to itself or none, cohorts to the ones the course
enrols from, roles to the ones the site allows at course level and competencies to the ones
linked to the course, and leaves the page pattern alone. It exists so that the policy is settled
as code before any course-level capability is granted against it; the change that grants one is
wiring. Each rule's reason, and the two labels that changed under verification, are in
`docs/SCOPE-VALIDATOR-FEASIBILITY.md`.

**Already-stored notices are left as they are.** The check runs on write only; a notice saved
before this version with a referent that has since been deleted keeps whatever it did before, and
is corrected the next time it is saved.

### The write verbs say what they do to consent (version 2026082404)

**Every authoring action that saves a notice expires every acceptance on it, and none of their
names said so.** `core\persistent::update()` is `final` and stamps `timemodified` unconditionally —
whether or not anything changed — and that column is what both `must_reshow()` and
`acceptance_is_current()` judge a recorded interaction against.

So three actions supersede recorded consent:

| action | expiring consent is… |
|---|---|
| **Reset** | the entire point — its whole body is a no-op save |
| **Disable** | a side effect of the save; nothing in the name suggests it |
| **Enable** | the same, and it applies on its own |

**"Reset notice" is now "Ask everyone again", and it is confirmed before it fires.** The old label
described a mechanism; the new one describes the consequence. The confirmation names it in full —
everyone who accepted is asked again, and the acknowledgements already recorded are kept and stay
visible in the reports but stop counting as current. It used to happen on a single click.

**Disable and enable keep their behaviour and gain the warning where it will be read.** Re-showing a
notice on re-enable was always deliberate and is documented as such. What arrived later, with
`acceptance_is_current()`, is that the same timestamp now also decides whether recorded consent
still stands — so a visibility toggle became a consent operation without anyone deciding it should
be. Rather than change that quietly, the coupling is written at the predicate, at all three verbs,
and in `CLAUDE.md`.

**The warning is aimed at a caller that does not exist yet, which is the point.**
`acceptance_is_current()` has no production consumers today — it is the public answer built for a
course surface or an availability condition to gate on. Whoever wires one up inherits this: a course
or activity opened by acceptance closes again the next time an administrator toggles the notice's
visibility. That is a decision to make deliberately, and the docblock now says so before the fact
rather than after the incident.

`tests/consent_expiry_test.php` pins all of it, including an untouched control. Each verb is tested
in isolation — an earlier draft paired disable with enable, which proved nothing about the second,
because the first had already moved the timestamp. That version survived the very mutation it
existed to catch, and the isolation is what fixed it.

### The notices payload is a declared structure, and M7's refusal is written where it will be read (version 2026082403)

**WS-01 closed by work.** `get_notices` returned its payload as a `PARAM_RAW` JSON string, so
`clean_returnvalue()` had nothing to look inside: the allowlist was whatever the hand-written loop
in `execute()` copied, guarded by one PHPUnit assertion. It is now an
`external_multiple_structure` of `external_single_structure`, the `json_encode()` is gone, and the
guarantee belongs to the framework — an undeclared key is stripped by core before it leaves the
server. The test proves that directly rather than by proxy: it hands core a payload carrying a
field nobody declared and requires that it not come back.

Two details that decided the shape. The list is no longer keyed by notice id — `array_map()`
preserves the keys of a single array, so `json_encode()` had been emitting a JSON *object*; the
client never read those keys as ids, using them only to avoid showing an entry twice in one page
load, and it takes the real id from the payload. And the prose fields stay `PARAM_RAW` on purpose:
`title` and `content` carry rendered HTML that must arrive intact, while `modal_width` and
`modal_height` are `PARAM_RAW` in the persistent and so can hold a character `PARAM_TEXT` would
strip — and a `PARAM_TEXT` field whose cleaned value differs from the original **throws**, killing
the whole response for every reader rather than dropping one field. The allowlist is the key set.

**M7 closed by decision, and the decision is now where someone will read it.** The rate limit it
asked for stays refused: repeat clicks are the quantity being reported, so a throttle of any window
turns a reader who clicked twice into one who clicked once. What was missing was not the reasoning
— that was already written and already pinned by a test — but a warning at the method the reasoning
depends on. `linkhistory::count_clicked_links()` has **no production caller**, because nothing this
plugin ships displays a click count, so every tool and every sweep reads it as dead. It is the
measurement `test_two_clicks_on_one_link_are_two_clicks()` asserts through the real write path;
deleting it would take that guarantee away silently, with the suite green. Its docblock now says so.

While reading it: the comment in `track_link()` claiming an unbounded table "with no index on
either column it is queried by" is no longer true — both foreign keys carry an index — and growth is
bounded by age through the purge task. Corrected rather than left to mislead the next reader.

### Force logout is retired; insistence is one setting with three levels (version 2026082402)

**Force logout never did what it promised, and it was the option an author reached for when a
notice mattered most.** It was retroactive — the ejection arrived after the act, with the causal
link invisible; it compelled nothing, because the reader logged straight back in and met the same
notice; and it destroyed work, because this plugin injects itself into nearly every page, so being
ejected mid-attempt is real loss. It treated an accidental click exactly like a deliberate refusal.
For a guest it was incoherent twice over: guests share one account, so the ejection fired under a
shared identity that the estimator excludes from every audience count, and on 4.5 and 5.1 the guest
login button is shown by default, so the guest bounced straight back to the same notice.

**Three yes/no switches became one ordered question.** `Requires acknowledgement`, `Dismiss on
outside click` and `Force logout` had eight combinations between them, of which one was incoherent
(demanding acknowledgement while letting the reader click away) and one did nothing at all. The
author now chooses how insistent the notice is:

| level | the reader can | recorded |
|---|---|---|
| **Informational** | dismiss it, including by clicking outside | the dismissal |
| **Blocking** | accept it, or choose **Not now** — it cannot be clicked away, and it comes back | acceptance or refusal |
| **Must acknowledge** | as Blocking, and Accept waits for the tick-box | acceptance or refusal |

**The level is derived, not stored.** `awareness::get_insistence()` reads the two columns that
always held it, so there is no third copy of the truth to drift from the display path. The web
service now sends the resolved level instead of three booleans, so the client cannot recombine them
into a state the server never meant.

**On upgrade, insistence is preserved rather than reset.** A notice with Force logout on and no
acknowledgement requirement becomes **Blocking** — still hard to escape, still returning, but
without inventing a tick-box its author never asked for. One that already required an
acknowledgement is at the top level and is untouched; the `WHERE` clause says so rather than
relying on the assignment being a no-op. The `forcelogout` column is **kept**, and its report
column is marked deprecated rather than dropped: it records what an author once asked for, and
removing it would silently empty that column in every saved report carrying it.

**All three admin exemptions went with it.** `is_siteadmin()` appeared three times against this
feature, in two different spellings — truthiness on the two write paths, `=== 1` in `must_reshow()`.
They existed to stop an administrator being ejected, not to excuse them from reading notices; with
no ejection left there was nothing to protect, and leaving the third would have made Blocking the
one level an admin could dismiss for good by accident. A notice requiring acknowledgement has always
come back for admins too, so this makes the levels consistent rather than stricter.

**One class of existing notice changes behaviour without the migration touching it, and that is
worth knowing before upgrading.** A notice saved as *Requires acknowledgement = No, Dismiss on
outside click = No* is Blocking under the new mapping — that is the mapping, deliberately. But the
escalation happens in code, not in the `UPDATE`: previously neither `must_reshow()` clause fired for
that combination, so the reader closed it once and never saw it again. Now it returns until they
accept, and accepting writes an acknowledgement row for a notice whose author never asked for one.
The old help text for that setting said only that the reader "must use the close button or accept
button" and nothing about the notice returning, so an author who chose it was not told this could
follow. Sites that used the setting purely to stop stray backdrop clicks should review those notices
after upgrading and set them to Informational.

**A refused notice comes back, but does not jump the queue.** `must_reshow()` gained one clause
reading the level with `>=`, which subsumes the acknowledgement clause it replaces. It is
deliberately not promoted ahead of notices the reader has not seen yet: an exit that returns
immediately and forever is not an exit. It cannot be starved either, because the only tier above it
holds notices not yet shown, and one display empties it.

**A refusal is recorded from Blocking upwards, not only where a tick was demanded.**
`dismiss_notice()` used to gate the compliance row on `reqack`. Widening the manage list's report
buttons to the level without widening that gate would have produced the worst possible reading — a
Dismissed report that exists, is reachable, and is empty however many people refused. An empty
compliance report does not read as "not recorded"; it reads as "nobody refused". Informational stays
out: it asks nothing, so there is nothing to refuse, and it offers no report.

**Smaller things that went with the retirement.** `redirecturl` is gone from both write web
services and from the JS that read it — nothing has set it since the logout left, and `track_link`
had already documented that it never returned the field its client was checking. The acknowledgement
label no longer swaps its own text after render: the two exit buttons are both in the template and
one is hidden, because the swap was an un-awaited promise, and if it lost, the wrong wording simply
stood. That is how the checkbox came to claim a logout that no longer happened.

### Acceptance has an expiry date, and a public answer (version 2026082401)

"Has this user accepted this notice" had no stable answer. The only one available was **"a row
exists in `local_awareness_ack`"**, and that answer can only ever become *more* true: nothing
deletes the row, and the acknowledge path deliberately writes a fresh one once the notice is edited
or its reset interval elapses. **An author who sets a reset interval is saying the opposite** — that
acceptance expires and has to be given again — so the only available answer contradicted the very
setting it was most likely to be asked about.

**The staleness rule now exists once and serves both readers.** `must_reshow()` already knew when an
interaction had stopped speaking for the notice — edited since, or the repeat interval elapsed — but
it knew it privately, mixed in with rules about what the user actually *did*. Those two
time-only rules are now `interaction_is_stale()`, applied by `must_reshow()` to a recorded view and
by the new predicate to an acknowledgement row. One definition, two consumers, no third copy to
drift — the shape audit finding M12 was about.

**`helper::acceptance_is_current()` is the public answer**, and differs from the private predicates
next door in the three ways that made them unusable outside the display path: it reads
`local_awareness_ack`, the compliance record, rather than `local_awareness_lastview`, which records
that a notice was *met* without recording consent; it has no side effects, where
`check_if_already_acknowledged_by_user()` writes into `$USER->viewednotices` despite taking a
`$userid` parameter, so asking it about anyone else corrupts the viewing user's session; and it
expires. A dismissal never satisfies it — the two actions share a table and are told apart by the
action column, and a caller gating on consent must not be satisfied by a refusal.

**No schema change and no migration.** Supersession is decided on read, so the duplicate rows
already on existing sites become harmless rather than needing to be cleaned up: the predicate reads
the newest row and asks whether it still stands. Historical compliance records are left exactly as
they were, which is the right default for a table whose whole purpose is to be a record.

**One docblock was simply false and is now a difference rather than an absence.**
`has_acknowledgement_record()` claimed the duplicate check ran "at the only two writers". It has
exactly one caller. The acknowledge path's omission is deliberate — a repeat *dismissal* is the same
refusal recorded twice, while a repeat *acceptance* after an edit or a reset is a different fact,
and deduplicating it would silently discard periodic re-acknowledgement. That reasoning is now
written down, because the previous phase's post-mortem on M12 was that a drifted predicate is found
by reading a difference and missed by having to notice an absence.

### Accessibility — the notice dialogue, and two strings that described a different setting (version 2026082400)

Seven defects that shipped on 4.5, 5.1 and 5.2 at once, with CI green throughout. Nothing in the
pipeline reads any of them: phpcs reads PHP, the mustache lint reads structure, stylelint reads CSS,
and none of them resolves a string id or compares a CSS selector against the element a JS file puts
the class on.

**The close button announced itself as `[[close]]`.** Its `aria-label` asked for
`get_string('close', 'core')`, and that string does not exist — verified on all three branches, with
`closebuttontitle` as a positive control proving the search worked. A missing id neither throws nor
warns; `get_string()` returns the literal, so the only person who ever heard it was the one least
able to report it. Now `{{#cleanstr}}closebuttontitle{{/cleanstr}}`, which is what core's own modal
uses.

**The dialogue had no accessible name and no `aria-modal`.** Both attributes now sit on the
`role="dialog"` element, matching `lib/templates/modal.mustache`; the name used to sit one level in,
on the `role="document"` element, where it is not announced as the dialogue's name.

**The "your click was refused on purpose" feedback was dead CSS.** The JS put `jelly-anim` on the
root while the rule read `.awareness.jelly-anim .modal-dialog` — and `awareness` *is* the
`.modal-dialog`, so the selector asked for a descendant that cannot exist. A blocked backdrop click
produced nothing at all, which reads as a broken page rather than a deliberate one. The class now
goes on the dialogue and the rule targets it directly.

**The plugin carried a second Tab trap on top of core's.** `core/modal` calls
`FocusLock.trapFocus()` from `attachToDOM()`, and focuslock binds `keydown` in the **capture**
phase — so the plugin's jQuery handler always ran second, on a key core had already acted on. It
also matched a narrower set of elements than core's: it could not reach a `select`, a `textarea` or
anything with `tabindex` inside a notice body, all of which an author can add through the content
editor. Removed; core's lock is strictly better. What the override deliberately does *not* do is now
written in its docblock, because the previous absence had to be noticed rather than read.

**The close button was actuated document-wide.** `$('[data-action="close"]').trigger('click')` is
not private to this plugin — core matches the same selector in `tool_lp`'s scale configuration page
and in `mod_assign`'s grading filter dropdown, on every supported branch. Now scoped to the dialogue.

**Two strings described a setting other than their own.** `notice:reqack_help` promised, in both
packs, that a user who does not accept "will be logged out of the site". Requiring acknowledgement
does not log anyone out; that was the separate Force logout setting. An author who read the help
believed they had already asked for ejection. `modal:checkboxtext` — the label rendered before
JavaScript replaces it — made the same claim, so a notice that logs nobody out still said it would,
and if that string request lost the race the claim simply stood. Both now describe what
acknowledgement actually does: the box must be ticked before Accept becomes available, the dialogue
refuses backdrop clicks and Escape, and a notice closed rather than accepted comes back.

`tests/local/modal_contract_test.php` pins all seven. Every scan asserts it found something before
asserting anything about what it found, and the two language assertions carry a control proving the
vocabulary they search for can still fire — a "did not happen" assertion over a pattern that
silently stopped matching is indistinguishable from a passing one.


### Security — a write now requires that the notice was actually served (version 2026082306, audit M6, M8)

`dismiss_notice`, `acknowledge_notice` and `track_link` re-checked the notice's AUDIENCE and nothing
else. The page-dependent rules — category, course, format, theme, competency — cannot be re-checked
on a write, because a write request has no trustworthy page URL, and the docblock said so.

**What that allowed:** a user who is in a notice's cohort and holds its role, but is not in the
course the notice is targeted at, could post an acknowledgement. It landed in the compliance report
as consent given after display, indistinguishable from a real one. The report is the reason this
plugin exists.

The fix consumes a fact the server had already computed rather than certifying a new one.
`select_for_display()` already marks every notice it hands to the client, and it only ever sees
notices that survived the page-dependent rules. `may_act_on_notice()` now requires both halves: the
audience test, which catches state that changed since delivery, and that marker, which is the only
record those rules ran at all. **No token, no new storage, no change to the web-service contract.**

The guarantee, stated exactly so nobody over-reads it: **forging a write now costs what forging a
READ already costs, and no less.** `pathmatch` remains a client assertion — it is one on the read
path too. And one thing narrows: a notice delivered while live, then expired, then acted on after
the session was replaced is lost, because it will not be served again for the marker to be re-minted.

**An earlier draft of this entry claimed more than the code does.** "A plain notice can be
permanently self-suppressed site-wide by enumeration" does not survive the code beside it:
`must_reshow()` resurrects anything with `reqack` or `forcelogout`, and the shape that remains writes
no compliance row at all. The narrower claim above is the true one.

Thirteen test methods across four files were rewritten, and not by adding a delivery step. They now
**deliver, then change the state under test, then write** — because once the read path checks the
same clause, a negative test that simply never delivers is satisfied twice over and stops guarding
anything. Deleting the cohort block, the role filter or the enabled test now turns those tests red
again, which was verified one clause at a time.

### Added — link-click history has a retention story (version 2026082306, audit M7, partial)

Nothing ever removed a click row on a time basis: the only deletions happen when an author edits a
link out of a notice, or deletes the notice with a setting that ships off, or a privacy erasure runs.
A site kept every click for its whole life. A scheduled task now discards history past a configured
lifetime, a day at a time with a runtime ceiling, modelled on `logstore_standard`'s cleanup —
**including its default: zero means keep for ever**, so an upgrade discards nothing.

**The other half of M7 stays open, and the reason it was given before was wrong.** "The abuse is
visible" is false by default: nothing this plugin ships displays link-click history.
`count_clicked_links()` has **no production callers**, the only system reports are the acknowledged
and dismissed ones, and `link_history` is a datasource that exists only once an admin builds a report
from it. A forged click therefore inflates a number no default site reads, under the forger's own
user id, with per-row timestamps that give the run away the moment anyone looks.

What actually forbids the obvious fix is the meaning of the number: **repeat clicks are the reported
quantity.** Any throttle collapses a genuine second click into the first, buying a factor — the
attacker rotates links — at the cost of `clickcount` no longer being a count of clicks. That is
pinned by a test that fails if two clicks ever start counting as one.


### Changed — one web service per file (version 2026082305, audit WS-17)

`classes/external.php` was 822 lines holding all nine external functions and their twenty-seven
methods. It is now nine files under `classes/external/`, each a class carrying `execute()`,
`execute_parameters()` and `execute_returns()` over `core_external\external_api` — the fleet
standard, and the shape core's own plugins use.

**This was deferred once as churn, and that judgement was wrong — reversed by measuring rather than
re-reading.** The nine functions shared **no** private method and **no** static state, so there was
nothing to apportion and no logic to split down the middle; the whole cost was the ninety-three call
sites in the tests, which is volume, not risk.

`tests/external/services_contract_test.php` pins it in both directions: every class in the directory
is registered, and every registration resolves to a class with the three methods core will call. Both
halves matter for a different reason — a class nobody registers is dead code that reads as live, and
a `db/services.php` entry with a typo installs cleanly, appears in the admin list, and throws only
when a client calls it, which here means in the browser of whoever is editing a notice.

**WS-01 is unchanged and still partial.** Moving `get_notices`'s payload from a `PARAM_RAW` JSON blob
to a real `external_multiple_structure` changes the wire format the AMD modules consume, breaks
twenty call sites, and introduces a silent-drop mode — `clean_returnvalue()` discards undeclared keys
without a word. Putting each `execute_returns()` in its own file makes that change easier to review;
it answers none of the three objections.


### Fixed — the schema said one thing and the queries wanted another (version 2026082304, audit DB-04, DB-07, DB-10)

Three schema changes, each measured against every query in the plugin rather than guessed.

**`ack_action` indexed a column with two values.** Around half the table qualifies for either one,
so no planner would use it — it was paid for on every insert and read by nothing. Every predicate
here that names `action` names `noticeid` beside it: the dedup on the dismissal write path, both
system reports, and the two correlated subqueries behind the notice datasource's counts, which run
once per notice row. It is now `(noticeid, action)`. The honest cost is the two datasources that
filter on `action` alone, and one redundant leading column against the `noticeid` foreign key's own
index on a fresh install — both stated in the upgrade step rather than hidden.

**`local_awareness_lastview` had no way in by `noticeid`.** It is the plugin's largest table — one
row per user per notice — and deleting a notice removes its view rows by `noticeid` with no
`userid`, which the existing `(userid, noticeid)` index cannot serve. The foreign key is declared for
the index it carries. Only that one: `add_key()` matches an existing index by exact column set, so a
`userid` key would build a second index on a column the composite already leads with.

**`lastview.action` was a `char(1333)` holding the same 0/1 enum `ack.action` stores as `int(1)`.**
Nothing has ever written anything else. The rows are normalised before the type change rather than
trusted to it — PostgreSQL's cast is a hard error on a non-numeric row and MySQL's `ALTER IGNORE`
escape hatch is gated on a text column, not a char one, so an upgrade would have died mid-DDL. The
new column takes no `DEFAULT`, so an insert that omits the action still fails loudly, and the PHP
that handles the value is typed `int` in the same commit rather than left to coerce.

### Fixed — the data export was written for the database, not for the person (version 2026082304, audit PRIV-05)

`export_user_data()` looped over the contextlist without ever reading `$context`, so every context in
it received the identical, complete payload. It now exports only into the subject's own user
context — the same check `delete_data_for_user()` already carried, and an export that trusts what an
erasure verifies was the asymmetry worth removing.

The rows themselves went out as stored: unix integers for every timestamp and bare internal ids for
the notice and the link. A person reading their own export learned that they had met notice 7 at
1787500000. Timestamps are now dates, and each id is accompanied by the thing it names — resolved in
one query for the whole export, not one per row. The ids stay, because a data request is also a
record and dropping them would make it impossible to reconcile against the site. A notice deleted
since is simply left unnamed; click history deliberately outlives the notice it belongs to.

### Added — a data generator, and the language strings nobody used (version 2026082304, audit TEST-08, LANG-04)

`tests/generator/lib.php` provides `create_notice()`, routed through the awareness persistent, and
replaces the fourteen literal fields that five test files each hand-built. A test now states only
what it is actually about, and a column added to the table is a one-line edit rather than fourteen.

Five language strings were defined in both packs and used nowhere: three editor action labels, an
event column header and `notice:timemodified`. That last one had survived two audits because its only
apparent reference was the **distinct** key `report_notice:timemodified` — a substring match, which is
why the new guard matches on bounded keys rather than with `str_contains`.

`tests/local/lang_usage_test.php` now fails on a dead string and on the two packs drifting apart. The
convention exemptions are named individually — `_help`, `cachedef_`, `messageprovider:`, `task_` — because
each looks dead for a different reason and none may be deleted.

### Added — backfilled entry for the audience-estimate machinery (audit DB-01)

Recorded late, because it was never recorded at the time: the `local_awareness_audience_jobs` table
and its upgrade step (savepoint `2026051401`) were added along with the two web-service functions
`local_awareness_estimate_audience` and `local_awareness_get_estimate`, which queue an audience count
and poll it. The table holds one row per distinct criteria set asked about, keyed by a hash, and is
purged after a day by a scheduled task.


### Fixed — the competency picker wrote translated text into HTML sinks (version 2026082302, audit JS-06, JS-08, JS-09, JS-10, JS-11)

The picker builds its messages from language strings the server renders into `data-*` attributes,
and concatenated them into `innerHTML`. A translator's ampersand rendered wrong and an angle bracket
swallowed the rest of the fragment. Messages are now written as text nodes.

**The finding named two sinks; there were four.** Besides the two `innerHTML` sites, the same labels
reached `Modal.setTitle()`, which ends in jQuery `.html()`, and `Notification.addNotification()`,
which renders through a triple stash in `notification_base.mustache` — whose own docblock asks for
"a cleaned string". Both were verified identical on 4.5 and 5.2 before being escaped, because
escaping against a text sink would have been its own defect. Neither can take a text node, so they
are escaped exactly once on the way in, using the browser's own escaping rather than a hand-written
character table.

Two hardcoded English sentences became language keys in both packs. `preview.js` gained the
`.catch()` its chain never had — a failed modal previously produced an unhandled rejection and a
dead preview link with nothing reported. `modal_notice.js` lost a dead selector and two empty tooltip
stubs, and its close hook now runs through one constant instead of the same literal in three places
(the button carries both the id and the `data-action` hook — checked in the template first, because
the two selectors were not equivalent).

**The unused-string half of JS-08 was fixed by removing the indices, not the strings.** The estimator
requested 21 strings as a literal array and read them back as `s[0]`..`s[20]`. Deleting the three
that nothing reads would have silently re-labelled every audience chip after them. The list is now
requested and mapped **by key**, so the three could go and the whole class of error went with them.

`tests/local/picker_contract_test.php` pins all of this, because nothing in the pipeline reads a JS
string literal. Four of its assertions were red on their first run — bugs in the test, fixed at
source rather than loosened — and one mutation initially escaped it: a hardcoded label in the form
passed, because the scan only inspected attributes already written in the correct form and so was
blind to exactly the case it existed to catch.

### Fixed — three test-suite guards that asserted nothing (version 2026082302, audit TEST-02, TEST-03, TEST-05, TPL-05, TPL-06)

**`test_data_api_attributes_are_paired` reads zero lines.** The plugin wires nothing through
Bootstrap's markup data-API, so the sweep had no input and the rule could not fail. The detector is
now extracted and pinned with fixtures instead — a count guard would be red on a tree with no
offender, and fixtures prove the rule can still fail without one.

**The badge rule accepted `text-muted` and `text-body`** as a text colour for a saturated background,
and neither is a contrast answer. It now matches the specific colour the table names. Measured first:
all six live badges already carried the right one, so this closed a hole rather than a defect.

**The polyfill's `$structural` exclusion list had ten entries and nine were dead** — they named
classes `styles.css` does not define, and one belonged to a different plugin entirely. Measured, not
assumed. Only the body gate remains, and removing it turns the test red, which is what proves the
trimmed list is exact rather than over-trimmed.

Non-vacuity guards were added to the scans that lacked them. `find_reusable()`'s two dedup
predicates — READY status and the `DEDUP_WINDOW` — gained a negative control each; either could be
deleted with the whole suite green before, and either deletion is a real defect (a failed job served
as an answer, or a count from any point in the site's history served as current). And a dead cohort
branch that assigned a bare id where its four sibling loops assign a list was deleted.

### Changed — smaller things that were true and cheap (version 2026082302, audit RB-14, RB-16, WS-12, WS-18, TPL-08, TPL-09, LANG-18)

- **RB-14** — both system reports registered the notice entity and its LEFT JOIN, and neither used a
  column or filter from it. The report is already scoped to one notice by a base condition.
- **RB-16** — the five datasource tests move to `core_reportbuilder\tests\core_reportbuilder_testcase`.
  Moodle 4.5 already declares it under that namespace, so supporting 405 was never the blocker.
- **WS-12** — `validate_parameters()` now precedes `validate_context()` in all nine functions. Inert:
  the context is always the system context and is never derived from a parameter.
- **WS-18** — `'capabilities'` declared on the five services that require one at runtime, so the
  service-authorisation screen can warn when a token's user lacks it. The other four declare none
  because they need none.
- **TPL-09** — the inline `!important` in a Mustache `style` attribute is gone, and by removing the
  conflict rather than forcing it: `.px-2` was what made it necessary, because Bootstrap 5 generates
  spacing utilities with `!important` and Bootstrap 4 does not.
- **TPL-08** — the stylesheet header claimed every selector sat under `.local-awareness-editor`.
  Measured: 105 of 153 do not, and 65 of the 114 in that very section do not — the dialogue is
  attached by core to `document.body` and the polyfill hangs off a body class. What actually keeps
  this off the rest of Moodle is the prefix, and that is what it now says.
- **LANG-18** — docblocks for the 12 remaining undocumented test methods, written from the code. One
  proposed docblock described a "second pass" in the estimator that does not exist; it is a single
  statement with one `SUM(CASE …)` column per rule.

### Fixed — a section header this project's own tooling deleted (audit bookkeeping)

Two `###` headers went missing from `docs/RECONCILIACAO-2026-08.md` in versions 2026082300 and
2026082301. The script that flipped a finding's verdict delimited it by the next bullet, so a finding
that was the **last in its section** swallowed the heading that followed. Restored, and the delimiter
now stops at whichever comes first, a bullet or a heading.


### Fixed — the report builder emitted stored notice HTML unrendered (version 2026082301, audit RB-01)

`notice:content` was `add_fields()` with no callback, so it printed the stored string — including a
literal `@@PLUGINFILE@@` wherever the author had embedded a file, and unfiltered markup where the
modal would have run `format_text()`. It now renders exactly as the modal does, through a shared
`helper::render_content_parts()` so the two cannot drift.

**Read this before scoping a report audience.** Resolving the placeholders is what makes the images
work, and it also means a **PDF export** of a report carrying this column embeds those files
directly from storage: core's PDF writer looks them up by path hash
(`lib/classes/dataformat/base.php`, `dataformat/pdf/classes/writer.php`) with no capability or
audience check of its own. Anyone in the report's audience therefore receives attachment bytes that
`local_awareness_pluginfile()` would have refused them. The on-screen table and the html dataformat
still go through the plugin's gate; PDF does not. This is a deliberate, documented trade — a report
carrying `notice:content` must have its audience scoped as if it carried the attachments, because it
does.

Two branch traps are guarded in the code. The callback falls back to the raw value when the extra
fields are absent, because Moodle 4.5's `countdistinct` extends `base` rather than `count` and runs
column callbacks without rebuilding the column's fields — without the guard a 4.5-only aggregation
would wrap a count in a `text_to_html` div. And `content` must stay the FIRST field, because the
callback is handed `reset($values)`; DML returns every column as a string, so a wrong order fails
silently rather than throwing, and a test row in `FORMAT_MOODLE` is what pins it.

### Fixed — the two scheduling-window predicates disagreed (version 2026082301, audit BIZ-11)

`get_enabled_notices()` and `is_within_active_window()` were separate hand-written predicates. They
are now three projections of one truth table in `local\window`, and **a zero bound means unbounded
on that side** — core's convention for enrolments, and already this plugin's own in
`audience\estimator`.

|  timestart | timeend | open when |
|---|---|---|
| 0 | 0 | always |
| 0 | Y | now < Y |
| X | 0 | now >= X |
| X | Y | X <= now < Y |

The measured divergence was that "no start date, expires on Y" was dropped by the query entirely,
and "a start date with no expiry" was reachable in the editor but never displayed — the plugin
carried a warning class, `editor_state::WINDOW_OPEN_ENDED`, whose own docblock said it existed
because the predicate compared `now` against a `timeend` of zero. That cause is gone, so the warning,
its two lang strings and its Behat scenario went with it; the scenario is now inverted and asserts
the notice displays.

**The asymmetry between the SQL and the PHP is deliberate and is the thing most likely to be
"tidied" into a bug.** `awareness::get_enabled_notices()` caches its rows in a `MODE_APPLICATION`
store with **no TTL**, purged only when a notice is written. A condition that turns from true to
false is safe there, because nothing brings the row back; a condition that turns from false to
**true** is not, because no write happens at that instant and the stale cache never notices. So the
query carries the upper bound only, and the lower bound is applied against a live clock on what
comes back. Making the two symmetric would stop a scheduled notice appearing at all.

That is pinned twice, and the second one is not redundant: `window_test` checks the relation in pure
logic against a PHP model of the prefilter, and `enabled_notices_window_test` runs the **real query**
against a database. Mutation-checked — making the prefilter symmetric is caught only by the
database-backed test, because the pure-logic one models the SQL rather than executing it.


### Fixed — admin-set names reached the course and category pickers unescaped (version 2026082300, audit WS-06)

`search_courses()` returned `$course->fullname` straight out of the database. The label travels
through `course_search.js` into core's autocomplete, which appends it to the hidden select and
re-renders it through the **triple stash** in `form_autocomplete_suggestions.mustache` — so a
fullname carrying markup arrived in the notice author's DOM as live markup, and a multilang fullname
arrived as literal `{mlang}` text. A course fullname is settable by anyone holding
`moodle/course:update`, a strictly lower privilege than `local/awareness:manage`.

`format_string()`'s default escape is the right spelling for that sink, and it is applied exactly
once: nothing between `json_encode()` and the stash escapes anything.

**Deliberately not `\core_external\util::format_string()`.** That helper honours
`external_settings`, whose constructor only sets `filter = true` when the request is neither
`AJAX_SCRIPT`, `CLI_SCRIPT` nor `WS_SERVER` — and this function is only ever reached over AJAX. The
core helper would therefore have left the multilang markup unresolved, which is half of what the
finding named. The comment records this so the plain call is not "modernised" into the broken form.

**The picker has two halves, and the finding named only one.** The same field is emitted by
`notice_form` for the pre-loaded selection (`reqcourse` and `filter_course`) and by
`helper::get_category_options()` for the category list, all three into core's
`element-autocomplete.mustache`, which is also a triple stash. Fixing the AJAX half alone would have
left the suggestions and the stored selection disagreeing about the same course. All three now go
through `format_string()`; the course label is a single `notice_form::course_label()` so the two
course fields cannot drift.

The LIKE still matches the **raw** stored fullname, which is what keeps a course called
"R&D methods" findable by typing the text its author actually entered. That is the opposite of what
WS-03 had to do for roles, and it is pinned by its own test so nobody "makes them consistent".

### Fixed — two 'write' web services fired no event, and ordinary dismissals were unlogged (version 2026082300, audit WS-10)

Three halves, all closed.

`local_awareness_tracklink` and `local_awareness_estimate_audience` are both declared `type =>
'write'` in `db/services.php` and neither fired an event. Two new classes, `awareness_link_clicked`
and `awareness_audience_estimated`, now do.

**Dismissing a notice that does not require acknowledgement left no trace anywhere an admin could
reach.** The `awareness_dismissed` trigger sat inside the `reqack` branch, and `local_awareness_ack`
only ever holds reqack rows while `local_awareness_lastview` records that the notice was met without
recording who acted. The trigger moved out of that branch; the guest guard stayed, because every
guest session shares one user id and the log would otherwise read as a single person dismissing the
same notice for ever.

**The estimate event is fired from job creation, not from the web service, and that distinction was
the whole difficulty.** Audience-job rows are created in **two** places: the web service, and
`notice_audience::refresh()` — which is what a notice save *and* the editor's Recalculate button
both go through. Instrumenting only the web service would have logged the editor's debounced
previews, which mostly reuse an existing job and create nothing, while missing every deliberate
recalculation. The trigger therefore lives in `audience_job::trigger_created_event()` and is called
from both sites.

`tests/event/events_test.php` grew six cases and its reachability sweep was widened. That sweep used
to read `classes/helper.php` alone — an inclusion list of size one — so the first trigger to land
anywhere else would have been reported as dead code, and the obvious repair would have been to add a
second filename rather than to notice the shape of the mistake. It now sweeps the plugin root with an
exclusion list, with a non-vacuity guard on the file count.

### Changed — event names are readable (version 2026082300, audit LANG-05)

`get_name()` returned bare lowercase verbs — `dismiss`, `create`, `enable` — which is what an admin
saw in the Events reference and in every log report. They now read `Notice dismissed`,
`Notice created`, `Notice enabled` and so on, in both packs. Each of these strings has exactly one
consumer, the matching event class, so nothing else moves.

### Fixed — the report builder printed the reset interval as a raw second count (version 2026082300, audit RB-03)

`notice:resetinterval` rendered `86400`. It now renders `1 day` through core's
`format::format_time()`, and a notice that never repeats renders an empty cell — which is what the
manage table already does, so no second vocabulary is invented.

Two constraints are not obvious and are recorded in the code. The column keeps `TYPE_INTEGER`:
under `TYPE_TEXT` the sum/avg/min/max aggregations become incompatible and a **saved** report using
one would throw on view, which is the trap RB-02 already worked around in this file. And the callback
takes `?float`, not `?int` — `avg()` is compatible with an integer column and hands the callback the
averaged float under strict types — and stays nullable, because four datasources LEFT JOIN this
table.

### Fixed — every system-report download had the same filename (version 2026082300, audit RB-06)

Both reports named their export after the datasource, so the acknowledgement export for *every*
notice arrived as `Acknowledged notices` — byte-indistinguishable, which defeats keeping one as a
compliance record. The name now carries the notice id and its title.

The id is what carries the distinction, because two notices may legitimately share a title. The
title is formatted with `'escape' => false`: the sink is a plain-text `Content-Disposition` header,
and the escaped spelling would leave a literal `amp;` in the filename once `clean_filename()` strips
the ampersand.

The test needs `\core_reportbuilder\manager::reset_caches()` between the two builds and would pass
vacuously without it — report instances are cached under `<reportid>:<userid>` with the parameters
**not** in the key, so both notices resolve to the same instance and the two names match because
they are the same object. Mutation-checked in both directions.

### Changed — role scoping binds its context values as placeholders (version 2026082300, audit SQL-05)

`role_scope::sql()` concatenated the system context id and two context levels into the SQL. The
values are core-derived integers so nothing was injectable, which is why the audit rated it
informative — but the fleet rule is placeholders. The two new names carry the same `$suffix` the
`get_in_or_equal` prefixes beside them already carry, because the estimator emits this fragment
several times in one statement and Moodle counts placeholder *occurrences*.


### Security — notice attachments were readable outside the notice's audience (version 2026081613, audit SEC-05)

`local_awareness_pluginfile()` checked only the `enabled` flag. A file URL carries a notice id and
nothing about where the reader came from, so **the attachments of a cohort-targeted notice were
served to any authenticated user who guessed the id** — while the notice body itself was correctly
withheld from the same user by `get_notices()`. The plugin's security model treats audience
targeting as a confidentiality boundary; the file callback did not.

Who is affected: any site publishing a notice that carries an attachment and targets a subset of
users by cohort or by role. No capability is needed to exploit it — only a session and the notice
id, which is a small integer.

The callback now resolves the audience through `helper::is_notice_available_to_user()`, the same
gate the web-service writes use. That closes the enabled, not-yet-started, cohort and role legs.

**It is partial by construction, and the code says so.** The page-dependent rules in
`check_filters()` — category, course, format, theme, competency — cannot be answered without a page
URL, which this request does not have. Notices targeted only by those rules still serve their
attachments to any authenticated user. That limit is written into the comment so a later reader
does not "simplify" the gate against a guarantee it never made.

Managers keep their bypass, so the editor and the manage table can still render an unpublished
notice — the case the old enabled-only test existed for.

**Reproduced, not reasoned about.** With the old gate in place the new test does not return false:
it reaches `send_stored_file()`, writes the attachment to the output, and terminates the process.
That is the mutation result, and it is why this went into its own release rather than behind the
cleanup work.

### Changed — the manage table renders through templates (version 2026081612, audit TPL-01, LANG-06, X3-01)

**Zero `html_writer` in plugin code.** The fleet rule is that markup goes through
`renderable` + `render_from_template()`, and this was the last and largest cluster breaking it —
25 call sites, 21 of them building the notice table's cells by string concatenation.

Seven templates now: `manage/cell_status`, `cell_chips`, `cell_validity`, `cell_audience`,
`cell_title`, plus `manage/resultcount` and `manage/backlink` for the two report pages. Each carries
the reasoning that used to live in the PHP — why every badge states its text colour, why the
conflict badge explains itself twice, why the audience count is never shown without a statement of
what it counts.

Two escaping details moved with the markup and are worth stating, because Mustache's defaults are
the opposite of `html_writer`'s. The title arrives already through `format_string()` — filters
resolved, core's cleaning applied — so it is emitted with a triple stash; escaping it again would
show a multilang or emphasised title as literal markup. The path pattern is the opposite case and
is now passed **raw**, for the template to escape, rather than pre-escaped with `s()`, which would
have double-escaped it.

**A query-count test failed during this work, and the measurement is the interesting part.** It
guards that the audience column resolves in-flight jobs once per page rather than once per row, and
it went from 2 reads to 9. That looked like the refactor introducing an N+1. It was not: the first
`render_from_template()` of a request pays a one-off setup cost, and rendering one cell before
starting the count brings the ten rows to **zero** reads. The test was attributing core's theme and
template initialisation to this column. It warms the renderer before counting now, with the
measurement written down — and the per-row behaviour is better than before, not worse.

### Changed — a notice requiring a course now behaves like every other notice (version 2026081611, audit BIZ-08)

**This changes behaviour on live sites.** A notice with a required course had its recorded view
discarded by one SQL clause, so `resetinterval` had no effect on it and the notice returned at the
start of every session however the author had configured it. Worse, with `reqcourse > 0` +
`reqack = 1` + `resetinterval = 0`, pressing **Accept recorded nothing at all** — the reader was
shown a notice they had already accepted, by a button that could not clear it.

`reqcourse` is an **audience rule**, and six other places in the plugin already treat it as one: the
form puts it under the audience header, the estimator counts it as an audience rule labelled "Has
not completed required course", `is_notice_available_to_user()` and `collect_user_notices()` use it
as an availability gate, and the manage table chips it as targeting. This clause was the only site
reading it as "re-show for ever", and it carried no comment saying so.

The clause is gone. A reqcourse notice now obeys its reset interval, an accepted one stays
accepted, and someone who completes the course leaves the audience. `notice:reqcourse_help` is
reworded in both packs to say what the field actually does — that it targets, and that display
frequency belongs to the reset interval.

Administrators should know that a reqcourse notice configured with no reset interval and no
required acknowledgement now shows **once** rather than on every login. That was the intended
reading of an audience rule; it was not the previous behaviour.

Mutation-tested: restoring the clause turns both new tests red.

### Fixed — the first wave of standards cleanup

Eleven more findings, and eleven others confirmed as already fixed by earlier phases — they only
read as open because the census was written before those phases ran (LANG-03, LANG-07, LANG-10,
LANG-17, TEST-06, TPL-13, WS-16, REPO-08, REPO-13, PRIV-06, SEC-08).

- **The five oldest AMD modules had no GPL header, no `@module` tag and a forbidden `@author`**
  (audit JS-04). `notice.js`, `modal_notice.js`, `preview.js`, `notice_form.js` and
  `course_search.js` now carry the fleet header, and each docblock says what the module is for
  rather than who wrote it.
- **`modal_notice.mustache` used `class="close"`** (audit TPL-12), a Bootstrap 4-only name.
  `btn-close` is inside Moodle 4.5's own forward bridge, so it resolves on both branches.
- **The estimate task had no language string** (audit DB-08), so its name was untranslatable in the
  ad-hoc queue while the purge task beside it had one.
- **`track_link_returns()` declared a `redirecturl` the implementation never returns** (audit
  WS-15) — a contract telling its reader that a click-tracking call might navigate the browser.
- **`create_new_acknowledge_record()` typed its action as a string** (audit LANG-02) while the
  values are the int constants `ACTION_DISMISSED` / `ACTION_ACKNOWLEDGED`.
- **`renderer.php` had no file-level docblock** (audit LANG-16) — the block after the `use`
  statements documents the class.
- **`libxml_use_internal_errors(true)` was never restored** (audit BIZ-10), silencing XML warnings
  for everything later in the request.
- **A Behat step carried a copied comment about forum discussions** (audit LANG-19).
- **`tests/external/audience_external_test.php` declared the wrong namespace** for its directory
  (audit TEST-04).
- **`showAction()`'s JSDoc was wrong** (audit JS-07) — and the fix is the docblock, not the code.
  The calculate button stays visible on purpose: it is the author's manual recalculate control, and
  hiding it whenever an estimate is queued would remove the one thing they can do about a slow
  count. Changing the code would have been a regression dressed as a cleanup.

### Fixed — five behavioural defects the previous summary had written off (version 2026081610)

This release exists because of a mistake in the last one's summary. It said no substantive work
remained and that the open findings were cosmetic. That was wrong: the census never said it, and
the error was collapsing *Low severity* — a label inherited from the August audit — with
*cosmetic*. A re-reading of the open set found eight candidates with behaviour at stake. Six were
real; two were refuted (WS-13, BIZ-09).

- **The "Is perpetual" help never reached a single author (audit LANG-01).** The help string was
  defined in both language packs and maintained — and `addHelpButton()` was never called, so the
  sentence explaining what the field does existed and was invisible. Nothing in the pipeline can
  see that: a help string with no button is not an unused string, and not a broken one. The test
  now walks the language pack and requires every rendered field with a `_help` string to show it.

- **The reqcourse report column summed course ids (audit RB-02).** The column declares
  `TYPE_BOOLEAN` while the stored value is a course id, and Report Builder aggregates such a column
  arithmetically — so a percent aggregation produced a seven-digit percentage and an average
  produced the mean course id. The display callback hid it, because it only asked whether the value
  was empty. Normalised in SQL with a searched `CASE`, which keeps the declared type, stays plain
  ANSI for MariaDB, and leaves stored aggregations valid.

- **Typing a title re-queued an ad-hoc task (audit M4).** Auto mode fires on every change to the
  form, including the title and the body, and `trigger()` never compared the criteria it had just
  read against the previous ones. So each pause in typing blanked the reach figure, queued a job
  row that nothing deletes, and spent a round trip restoring the number already on screen. The
  comparison happens **before** any side effect — bumping the sequence or cancelling the poll first
  would abandon an estimate the author is still waiting for — and the buttons pass `force`, because
  pressing Calculate is the author asking for a recount and a dead Calculate button is a defect
  this panel has already shipped once.

- **Criteria lists reached the database unbounded (audit WS-14).** They arrive as client JSON and
  reach `get_in_or_equal()` with one bound parameter per id, against a PostgreSQL ceiling of 65535
  and a planner being handed something nobody intended long before that. Capped at 500 at the web
  service boundary, and deliberately **not** inside `estimator::normalise()` — that also runs over
  an already-stored notice, so capping there would let the estimate and the hash describe the first
  500 ids while `check_filters()` kept honouring all of them, which is the panel quietly ceasing to
  describe the notice.

- **A failed estimate looked like a measured zero, and stuck (audit TEST-09).** `resultcount` is 0
  on an errored job, and `record()` wrote that 0 with a fresh criteria hash — so the editor showed
  "0 people" as though counted, and the stored hash then matched the criteria, which stopped the
  next unforced refresh from retrying. `record()` now refuses a job that is not `ready`.

Mutation-tested: removing the cap call kills a test, trimming everything to one kills a test,
removing the status guard kills a test, reverting the reqcourse `CASE` kills a test, removing the
help button kills a test, and removing the unchanged-criteria short-circuit kills two.

The 4.05 leg again caught what the others did not — the form render reaches TinyMCE's autosave
plugin, which reads `$PAGE->url`, and an unasserted `debugging()` fails PHPUnit only on 4.5.

**Still open, and a product decision rather than a defect to fix quietly: audit BIZ-08.** A notice
with a required course ignores the recorded view, so `resetinterval` has no effect on it and the
notice returns every session. In the combination `reqcourse > 0` + `reqack = 1` +
`resetinterval = 0`, pressing Accept records **nothing**. The two available fixes are not
equivalent — adding `OR resetinterval > 0` to the predicate is the minimal change and closes half;
dropping the `reqcourse = 0` clause entirely makes `reqcourse` the pure audience rule that the
other six call sites already assume and closes both halves, at the cost of rewording a shipped help
string. That choice belongs to whoever owns the product behaviour.

### Fixed — the privacy declaration now matches what is actually exported (version 2026081609, audit PRIV-01, PRIV-04)

- **The declaration named a subset of what the export ships.** `export_user_data()` selects
  `lv.*`, `ack.*`, `his.*` and `job.*` — whole rows — while `get_metadata()` declared between one
  and five columns per table. Eighteen columns therefore reached a data-subject's export file
  without appearing in the plugin's privacy declaration, which is the half of the contract a person
  reads *before* deciding whether to ask. A narrower declaration than the export is not a smaller
  disclosure; it is an inaccurate one. All four tables now declare every column they ship.

- **`local_awareness.usermodified` was not declared at all.** `core\persistent` stamps the author
  into it on every create and update, so a user id is stored in that table and has to appear in the
  declaration. It is declared and **deliberately** not exported or erased: a notice is site
  configuration, and blanking the column would rewrite the record of who published a site-wide
  announcement. Core treats its own admin-authored configuration identically — `analytics_models`,
  `analytics_models_log` and the `oauth2_*` tables each carry a `usermodified`-only entry with no
  export and no erasure. The test asserts both halves, so a later reader cannot "complete" the
  provider by wiring the table into the delete paths.

Fourteen new language keys in both packs, in alphabetical lockstep (273 keys each).

The first test compares the declaration against the **real columns of each table**, read from the
database, rather than against a list written in the test. A hand-written list would have to be kept
in step with the schema by the same discipline that failed here in the first place; reading
`get_columns()` means adding a column without declaring it turns the test red on its own.

Mutation-tested: dropping `noticetitle` from the acknowledgement declaration kills a test, reverting
the whole audience-jobs widening kills a test, removing the notice-table declaration kills a test,
and erasing `usermodified` along with the user kills a test.

**With this the census has no substantive item left.** The 74 findings still open are cosmetic —
header and docblock drift, the `html_writer` usage that grew from 4 sites to 24, and Mustache
docblocks that no longer describe what their templates read. None of them changes behaviour.

### Fixed — two asynchronous defects in the JavaScript (version 2026081608, audit JS-02, JS-03)

- **A stale estimate could overwrite a fresher one.** `pollOnce()` read the job id at send time and
  never checked the answer still belonged to the current request, and `trigger()` started a new
  estimate without stopping the poll already in flight. Since the editor debounces on typing, every
  pause can start a round trip — so an older answer landing last would repaint the reach figure for
  a question the author had already changed, with nothing on screen to say so. A monotonic
  `state.sequence`, captured at send time and compared on **both** the success and failure paths,
  plus `stopPolling()` at the head of `trigger()`. The counter discards an answer already on the
  wire; `stopPolling()` stops one not yet sent — neither covers the other. Spelled exactly as
  `collision_warning.js` spells it, which already shipped this pattern.

- **A failed dismissal looked exactly like a successful one.** Both click handlers called
  `modal.hide()` synchronously, before the web service had answered. An expired session, a dropped
  connection or a 500 therefore produced the same thing a success produced — the notice vanished —
  while the error went to the browser console and the acknowledgement report simply had no row. For
  a plugin whose purpose is evidence that a notice was seen, that is the worst available failure
  mode. The hide now happens in exactly one place, the empty-queue branch of `nextNotice()`, so a
  call that did not reach the server leaves the notice on screen.

  The re-entry guard that comes with it is required, not scope creep: `modal.hide()` on click was
  what made a second click impossible, and `modal_notice.js` routes outside-click and escape into a
  synthetic close-button click, so the window is not only a fast double-tap. `inflight` is set on
  entry to both write paths and released in `.always()`.

`amd/build` is rebuilt and committed in the same change, and a test asserts the bundles carry the
guards — a source fix shipped without its bundle changes nothing on any site, and fails silently.

**On how these are tested.** Neither defect is reachable by the tests this fleet runs: PHPUnit
never loads a JS file, and Behat drives a real browser where a response arriving out of order is
the one thing that will not reproduce on demand. The observer is therefore a source contract,
`tests/local/async_contract_test.php`, on the same footing as `criteria_contract_test` and
`bootstrap_compat_test` beside it. A source scan pins a shape rather than a behaviour, which is a
real limitation, so each assertion names the defect it exists for.

Two of those assertions were too weak on the first draft and mutation testing is the only reason
that is not still true. One asserted merely that `state.sequence` appeared somewhere in
`pollOnce()`, and passed with the `.then` guard deleted, because the capture line still mentioned
it — it counts the guard now, and requires one on each path. The other scanned a function body
extracted with a hard-coded four-space terminator, which over-read in `notice.js`, where functions
sit at eight inside the `define()` wrapper: the body of `dismissNotice()` came back with
`acknowledgeNotice()` attached, so a guard deleted from the first was still found in the second.
The terminator is explicit per module now, and the reason is recorded in the file.

### Fixed — the site switch now reaches the web services (version 2026081607, audit WS-08)

`local_awareness/enabled` is the only way an administrator can stop this plugin talking to users,
and it reached the footer hook alone. With it off the JavaScript was never injected — but all four
reader-facing web services stayed answerable to a direct POST, so on a site whose administrator had
switched the plugin off a notice could still be read, dismissed, acknowledged and click-tracked.

`helper::is_delivery_enabled()` is the shared reader, and it is called at the four entry points in
`classes/external.php` rather than inside the delivery helpers. The switch is off by default, so a
plain truthy read is correct here — this is not one of the default-ON checkboxes where only a
stored `'0'` counts as off. A disabled plugin returns an empty list and silently records nothing,
rather than raising: it should look like a plugin with nothing to say.

**Where the check goes was the whole problem, and getting it wrong first is what showed why.** The
obvious placement — inside `retrieve_user_notices()`, `is_notice_available_to_user()` and
`track_link()` — broke **34 tests**, because those helpers answer "what would this user be shown",
a question worth being able to ask with the switch off. The lesson was not that 34 tests needed
patching; mass-editing tests to restore green is exactly how this repository has produced tests
that pass while exercising nothing. It was that the switch belongs at each **entry point**, which
is where `hook_callbacks::should_load_on()` has always checked it. Moved there, the blast radius
fell to 14 tests, all in the one file that tests that boundary.

Those 14 now state the precondition once, in `setUp()`, with the reason written down — and
`test_the_site_switch_gates_every_delivery_web_service()` asserts the gate separately, so switching
delivery on for the rest of the file cannot hide the behaviour it was turned on to allow.
Mutation-tested: neutralising any one of the four gates kills a test.

### Fixed — three functional defects, and the repo files that were never there (version 2026081606)

Fourteen more findings closed. Five of those were already fixed by earlier phases and had only
been reading as open because the census listed the same defect under two ids (TPL-04, TPL-07,
RB-05, WS-11, DB-05); the census now says so.

- **The role picker could not find most standard roles (audit WS-03).** `search_roles()` filtered
  in SQL over `role.name` and `role.shortname`, but a standard role ships with an **empty**
  `role.name` and takes its label from the language pack through `role_get_name()`. So "Non-editing
  teacher", "Course creator", "Authenticated user" and "Authenticated user on site home" matched
  nothing in English — and under a translated pack, no standard role matched anything at all. The
  autocomplete does no client-side filtering: it sends the typed string and renders the answer
  verbatim, so what the query missed the admin could not select. The match moved to PHP and
  compares the displayed label, the stored name and the shortname; the stored name stays in because
  `format_string()` entity-escapes an ampersand, and a custom role called "R&D coordinator" has to
  be findable by the text its author typed rather than only by "R&amp;D". The 50-row cap now
  applies **after** filtering — capping in SQL limited the rows considered, hiding matches behind
  fifty non-matches.

- **The dismissed report counted page loads, not people (audit BIZ-04).** A notice requiring
  acknowledgement is deliberately shown again to someone who dismissed it, so the dismissal path
  runs on every page load until they accept — and each run inserted another acknowledgement row.
  The report headed "List of users who dismissed the notice" therefore listed the same person once
  per refusal. Now one row per reader per notice. The **event** still fires every time: a repeated
  refusal is a real event, it is the compliance row that must not duplicate.

- **A path rule matched any URL ending with it (audit BIZ-07).** `check_path_match()` appended a
  trailing `$` and no leading anchor, so a notice scoped to `/mod/quiz/view.php` also fired on
  `/anything/mod/quiz/view.php`. Anchoring the start is the fix, but not on its own: a Moodle
  installed in a subdirectory reports `/moodle/mod/quiz/view.php` while the author writes the path
  they see in the URL bar, so the pattern is tried against the target and against the target with
  the wwwroot's own path segment removed. Anchoring without that would have traded one defect for a
  quieter one — every path rule silently dead on subdirectory installs.

### Added — the fleet-template files, and a per-repo CLAUDE.md (audit REPO-03, REPO-05, REPO-06, REPO-09, REPO-12)

`phpcs.xml`, `.phpcsignore`, `.moodle-plugin-ci.yml`, `.stylelintrc.json` and the pull-request
template were all missing. `.gitattributes` had listed every one of them since before they existed,
so they are already kept out of the release zip — verified with `git archive`. `.gitignore` was
also actively preventing `.stylelintrc.json` from ever being committed, which is why the CHANGELOG
entry claiming it had been added stayed false.

`CLAUDE.md` now exists and records what is true for this plugin and not derivable from the code:
that `docs/RECONCILIACAO-2026-08.md` is the open-work list and the audit is not; that `page_probe`
reimplements `check_filters()`' logic, so tests there guard a different copy of the rules; the
`can_access_course($course, null, '', true)` enrolment trap that makes un-enrolled test users fail
every branch for the wrong reason; why titles and `pathmatch` need `format_string()`/`s()`; why
guests get a session marker rather than a rejection; and that `filter_role_context` is a modifier
rather than a rule, which has been mis-filed as a defect once already.

The README advertised `make ci-awareness-datasource-tests` against a repo with no Makefile, and
described audience targeting as cohort-only when the form offers seven criteria plus an
asynchronous reach estimate. Both corrected.

### Added — coverage that executes the class it claims (audit TEST-07)

`bootstrap_compat_test` declared `@covers \local_awareness\local\bootstrap` while every one of its
rules was a scan over source **text**, so neither `is_bs4()` nor `mark_page()` had ever run. Two
tests now cross the 405/499/500/502 boundary and assert the marker reaches the body on 4.5 and only
there. They swap in a fresh `moodle_page` and restore it: this is a `basic_testcase`, which does
not call `reset_all_data()`, so without that the body class would outlive the test and the negative
assertion would be reading a class left by an earlier run.

Mutation-tested: removing the start anchor kills 3 tests, removing the wwwroot allowance kills 1,
removing the dismissal guard kills 1, keying that guard on the notice alone kills 1, dropping
either the label or the stored name from the role match kills 1 each, inverting `is_bs4()` kills 2,
and making `mark_page()` unconditional kills 1.

**Deliberately left for their own slices**, with the reason recorded rather than forgotten: WS-08
(the site switch does not reach the web services) changes behaviour for many tests that never set
that config, and patching them en masse to stay green is precisely how vacuous tests get made;
PRIV-01 and PRIV-04 need twelve to thirteen new language keys in both packs; JS-02 and JS-03
require an AMD rebuild and form a natural JavaScript-only slice.

### Added — the coverage gaps the reconciliation named (version 2026081605)

The census in `docs/RECONCILIACAO-2026-08.md` found that the remaining debt was not broken code
but missing tests: nine of the thirteen Medium findings still open were coverage holes or blind
spots in `bootstrap_compat_test` itself. This closes them, and — as in the previous release — the
tests found defects that reading had not.

**Two live defects, both found by widening an existing observer (audit M31, M32, M33).**

- `report/acknowledged_systemreport.php` and `report/dismissed_systemreport.php` never called
  `bootstrap::mark_page()`, so the Bootstrap 4 polyfill in `styles.css` — which is gated on the
  body class that call adds — never reached either page. They rendered unstyled on Moodle 4.5
  while every static gate stayed green. `test_entry_points_mark_the_bootstrap_version()` could not
  see them because it globbed `*.php` in the plugin root only.
- `markup_files()` scanned three named directories, so `report/`, `renderer.php` and every
  root entry point were outside *every* assertion in that file. It now walks the plugin root with
  an exclusion list, which also means a directory added later is covered by default rather than
  invisible by default.

The BS5-only family map gained `ratio*`, `vr`, `fst-normal`, positional `top-*`/`bottom-*`, and
the missing siblings `form-select-lg`, `gap-{breakpoint}-*` and `translate-middle-x/-y`. The
positional pattern needs a `(?<!border-)` lookbehind: `\bbottom-0\b` matches inside
`border-bottom-0`, which is a border utility present on both branches, and without the lookbehind
the widened test reported two false positives in `modal_notice.mustache`.

**The guest account was excluded by a hard-coded id of 1 (audit SQL-04).** `estimator`'s base
predicate bound `guestid => 1`, which is only the guest on a site Moodle installed itself. After a
migration the literal put the real guest back into every audience count while excluding whichever
innocent user inherited the id. It reads `$CFG->siteguest` now; the username predicate beside it
stays, as a second net rather than a substitute.

**New tests (58), each mutation-tested:**

- `tests/helper_capability_test.php` — the plugin's only write gate, `check_manage_capability()`,
  had no negative test at any of its six call sites (audit M28). Each entry point is now run twice:
  refused for a plain user, accepted for a holder of `local/awareness:manage` granted through
  `assign_capability()` rather than `setAdminUser()`, which is what shows *which* capability the
  gate reads.
- `tests/lib_test.php` — `local_awareness_pluginfile()` had no test at all (audit M26), including
  the gate standing between a direct file URL and the attachments of a disabled notice. Removing
  that gate makes the callback **serve the file**, which is what the new case catches.
- `tests/reportbuilder/systemreports_test.php` — `local/awareness:viewreports` had **zero**
  coverage anywhere in the plugin (audit M11). Both reports get the same triple: refused for a
  plain user, refused for a holder of `manage` alone, granted for `viewreports` alone. The middle
  case is the one that matters — it is what would fail if `can_view()` ever read the wrong
  capability.
- `tests/external/search_courses_external_test.php` — `search_courses()` had no test of any kind
  (audit M11, M29) despite carrying a capability check and reaching every course on the site by
  name. Calls go through `call_external_function()`, so `execute_returns()` is applied.
- `tests/check_filters_test.php` — `check_path_match()` had no direct test (audit M30); its only
  coverage ran through `page_probe`, which *reimplements* the category/course/format logic, so
  those tests guarded a different copy of the rules. Four `check_filters()` branches had no case
  asserting false. Note the trap the controls exist to avoid: `check_filters()` resolves the course
  through `can_access_course($course, null, '', true)`, so an un-enrolled user gets `$course = null`
  and every branch returns false for the wrong reason.
- `tests/audience_estimator_test.php` — `test_estimate_excludes_deleted_and_suspended_users` was
  vacuous (audit M27): the deleted user was created already deleted, could not be added to the
  cohort at all, and the assertion was satisfied by the membership clause. Members are now added
  first and flagged afterwards, which is what puts the row in front of the predicate. Removing
  `u.deleted = 0`, `u.suspended = 0`, `u.confirmed = 1`, or both guest predicates now turns it red.
- `tests/external/audience_external_test.php` — a negative test for `get_estimate()`, and the
  first round trip of either audience function through the web-service layer, so
  `estimate_audience_returns()` and `get_estimate_returns()` are applied to a real payload. Those
  declarations are allowlists and `clean_returnvalue()` strips unnamed keys silently.

One mutation survived and is recorded as an equivalent mutant rather than a gap: deleting the
`!$course` guard from the category branch changes nothing, because `null->category` yields null and
the `in_array()` below it returns false anyway. Removing the branch entirely does turn the test red.

### Fixed — the audit reconciled, and the residue it exposed (version 2026081604)

`docs/AUDIT-2026-08.md` had always said it was the snapshot of the starting point rather than the
list of what was open, and that list had never been made. It exists now:
`docs/RECONCILIACAO-2026-08.md` gives all 198 findings a verdict against the current tree with
current-tree evidence. All ten blockers are closed; 87 findings are settled, 111 still want a
decision. Read the reconciliation, not the audit, to know what is open.

Four defects it exposed are fixed here.

- **A site-wide fatal waiting on any `Error` (audit C6).** `hook_callbacks::should_load_on()` caught
  `\Exception`, not `\Throwable`, around the notice pipeline — and it runs during footer generation
  on essentially every page. A `TypeError` from a typed setter, or a bad argument reaching
  `completion_info`, would have taken the whole site down for every logged-in user, recoverable only
  by disabling the plugin from the database. `page_probe` already used `\Throwable` at each of its
  four boundaries; this one had been left behind.

- **Notice titles were never filtered (audit C4, remainder).** An earlier release moved notice
  *content* to the correct arrangement — stored as authored, `format_text()` at render, so a
  multilang notice reads in each user's own language. The title was left on the old path: raw out of
  `to_record()` into the modal payload, and raw into the manage table's title cell and its `title`
  attribute. A multilang title therefore showed its markup literally in the heading above a body
  that resolved correctly. Both paths now go through `format_string()`. `pathmatch`, `PARAM_RAW` and
  emitted through `html_writer::tag()` two lines below, is escaped for the same reason.

- **`awareness_enabled` and `awareness_disabled` had never fired (audit X1-01).** `enable_notice()`
  and `disable_notice()` both created `awareness_updated`, under comments reading "Log enabled
  event" and "Log disable event". The two dedicated classes were complete, carried maintained
  strings in both packs, and appeared in the admin event reference — where an admin could build an
  event-monitor rule that could never fire. This was recorded as closed in the phase-4 plan and had
  not in fact been done; the new event tests are what make that impossible to repeat.

- **Erasure ignored the approver (audit PRIV-02, PRIV-03).** `delete_data_for_users()` took the
  userid from the context and ignored the approved userlist entirely, so a user the data-request
  approver had withheld was erased anyway — a refusal turned into a deletion. It is driven by the
  approved ids now, with the context still bounding what may be touched.
  `delete_data_for_user()` likewise processed only the first context and read the userid from it
  rather than from the contextlist.

### Added — the tests that guard the privacy work (audit M20, TEST-01)

The provider's four repairs (audit H5, H6, M18, M19) had no test of their own: core's compliance
test checks that a table carrying a userid is *declared*, and never calls `export_user_data()` or
any delete method, so every one of them could have been reverted with the suite green.

- `tests/privacy/provider_test.php` — 16 tests. Each of the four user-linked tables is seeded
  **alone**, because a user holding all four rows at once would satisfy the assertions just as well
  against the lastview-only SQL the findings describe. Covers the contextlist, the userlist, export,
  all three delete paths, the MUC view-cache purge, and non-user contexts.
- `tests/event/events_test.php` — 8 tests. Nothing had ever asserted that any of the eight event
  classes was constructed, which is how the enable/disable defect above survived. Each case asserts
  the event *class*, and one case asserts the three update verbs are distinguishable from each other
  — three tests each asserting `awareness_updated` would have passed throughout.

Mutation-tested: reverting the enabled event kills 3 tests, dropping the audience-jobs branch from
the contextlist kills 1, dropping two branches from the userlist kills 2, removing the cache purge
kills 2, and restoring the context-instanceid shortcut in `delete_data_for_users()` kills 1.

### Fixed — the Mustache example context that rendered its loop empty (audit TPL-03)

`editor/audience_panel.mustache` documented and exemplified `summary` as `{labelkey, value}` while
the template reads `{{label}}` and `{{key}}` and the exporter emits `key,label,value`, so the lint
rendered that loop with empty `dt`/`dd`. Exactly the failure the `mustache-continue-on-error`
override used to hide before audit H1 removed it.

### Fixed — the editor, reviewed against the rendered page (version 2026081603)

Five things the page showed that reading the code did not.

- **No section ever collapsed, and the accordion was mine to break.** The two-column layout was
  declared on `.fcontainer` — which is the element Bootstrap collapses. `display: flex` there scores
  (0,3,0) against Bootstrap's `.collapse:not(.show)` at (0,2,0), so removing `.show` changed nothing
  on screen. The layout rule is gated on the collapse state now.

  Two reports followed from that one defect. "Expand all" looked wrong because the form collapses
  its optional sections when they carry no values, and the CSS was showing them anyway: core's label
  described the state honestly while the screen contradicted it. And a Behat scenario had come to
  depend on reaching a field inside a collapsed section, which only worked while collapsing did not.

- **The action buttons are in core's sticky footer**, through `set_sticky_footer('buttonar')` — with
  `closeHeaderBefore('buttonar')` before it, which is not optional: the renderer wraps the group IN
  PLACE, so without it the footer is emitted inside the last section's container and collapsing
  "Modal appearance" took Save and Cancel with it.

  Centring them took more than a `justify-content`. The bar carries Bootstrap's
  `.justify-content-end`, and Bootstrap 5 generates its utilities with `!important`, which Moodle's
  stylelint forbids this plugin from outbidding. Giving the group the full width leaves the parent
  nothing to distribute and the centring happens a level below, where no utility competes.

- **Preview is a real preview now, and it moved into the button bar.** It used to draw a mock of the
  notice modal inside a core modal, showing truncated plain text with the formatting stripped — a
  picture of a dialogue, inside a dialogue, that had to be kept in step with the real thing by hand.
  It now puts the content itself into a `core/modal_cancel`, the same shape the manage list uses.
  Gone with it: the mock template, its module, ~2.5 KB of CSS, two renderable helpers and seventeen
  language strings in two packs.

- **The section descriptions read as a caption for the Title field.** Added in the previous release
  as `addElement('static')`, they inherited the label/element grid. They span the row now, under the
  header they describe.

- **The list's actions menu is right-aligned.** The column carried `text-end`, which aligns text and
  does nothing to a flex row; core renders the menu as a `.menubar` with `display: flex`.

The preview button shipped inert for one Behat round, for a reason worth recording: inside the
sticky footer core renders the group from a different template, without the `#fgroup_id_buttonar` id
the module was looking for. The CSS had already been corrected against the measured DOM and the
selector in the JavaScript had not.


### Changed — the editor stops promising things it does not do (version 2026081517)

Phase 4 of `docs/PLANO-correcoes.md`. Mostly removal, plus the one feature that was designed and
never built.

**The autosave was already there, in core.** The owner asked for it to be implemented; measuring
first changed what implementing means. `MoodleQuickForm_editor` declares `'autosave' => true` among
its defaults on both supported branches, `helper::get_file_editor_options()` never overrides it, and
`tiny_autosave` ships in `lib/editor/tiny/plugins/autosave` with its own tab arbitration and its own
privacy provider — so the notice body, the one field where losing work hurts, has been autosaved all
along. `formslib` already wires `core_form/changechecker`, so the tab-close warning is here too. A
plugin draft store would have duplicated the largest and most sensitive field, and would have had to
write into a moodleform to restore it — the pattern the fleet standards ban and the one that
produced this page's last two shipped defects. What ships instead is a save-state line that says
something true: when the notice was last saved, becoming "Unsaved changes" the moment the form is
touched.

**The required-fields banner became a will-not-display banner.** The string it was built for
promised a completeness check the form already enforces — `HTML_QuickForm::validate()` applies
`required` rules regardless of the `client` marker, so an empty title or content is refused server
side and that banner could never fire. What the form genuinely cannot express is a relationship
*between* fields, so the banner now names the three windows no instant can satisfy: expired,
inverted, and a start date with no expiry. The last is the one worth naming — it reads to an author
as "from March onwards" and behaves as "never", because the window check compares `now < 0`.

**The status badge gained a third state.** It read "Live · being shown" from the `enabled` flag
alone, which is true about the flag and can be false about the world. A published notice nobody can
reach now says so, from the same predicate the banner uses, so the chip and the sentence under it
cannot disagree.

**Removed:** the two legacy report pages and everything only they used — both table classes, the
report filter, its two forms and the renderer's two methods, about 1030 lines. Nothing linked to
them; they were reachable only by typing the URL, and they checked the wrong capability, so a
holder of `viewreports` could not open them anyway. The `user_notices` cache, declared, purged and
translated but never read or written, which `docs/ACHADO1-decisao.md` had already decided to delete
and never did. `preview.modal_height`, exported and documented and applied by nothing. The `$formid`
and `$cancelurl` the editor renderable stored without exporting, and the regular expression in
`editnotice.php` that existed to compute the first of them. Sixteen orphaned language strings from
both packs.

**Rendered rather than removed:** the five per-section descriptions, which existed in two languages
and never reached an author. `addElement('static')` is how a moodleform carries prose — no markup
injected, no row relocated.

Two consequences of the deletion, recorded rather than quietly absorbed. The M24 escaping fix from
phase 1 went with the class it lived in; deletion is the stronger fix, and the plugin no longer has
a table that renders `idnumber` at all. And `linkhistory::count_clicked_links()` now has no
production caller — report-builder covers click history with individual rows — but it keeps the
tests written for audit finding M17, so it is flagged in the plan rather than deleted in the same
breath as something it was not part of.


### Fixed — seven correctness and cost defects (version 2026081515)

Phase 3 of `docs/PLANO-correcoes.md`. Every item was re-confirmed against the code as it stands
after phases 1 and 2 before anything was changed; all eight were still real, and one was deferred
rather than fixed.

- **A linked-to filtered list rendered an empty search box, and the first click widened it.**
  `managenotice.php` accepts the filter values as URL parameters on purpose, and the server honoured
  them, but the value reached the template as `filters.namevalue` and no markup consumed it. The
  reader saw a short list with nothing explaining why — then touching Status made the JavaScript
  read the empty box and push a filterset without the name, silently restoring every row. The
  "Clear filters" button had the matching half of the bug: it is revealed by the same function that
  applies filters, which nothing calls until something is touched, so a deep link offered no way out.

- **Recording an audience count re-showed the notice to everyone.** `record()` wrote through the
  persistent, and `core\persistent::update()` is final and stamps `timemodified` unconditionally —
  and in this plugin `timemodified` is not metadata, it is the "the author changed this" signal that
  `must_reshow()` reads and that `reset_notice()` consists entirely of. So clicking Recalculate was
  a silent Reset, and since nothing dedupes acknowledgements, people could write a second row. The
  three measurement columns are written around the persistent now, which also stops `usermodified`
  being falsified by whoever happened to queue a cron job.

- **A second notice stole the first one's queued estimate.** `refresh()` joins an in-flight job by
  criteria hash, and a hash names a set of filters rather than a notice — two site-wide notices with
  no filters hash identically. `attach()` then overwrote the job's owner, leaving the notice that
  raised it waiting for a result that would never be written to it. The fix refuses to *join* rather
  than refusing to attach: a no-op attach would have moved the defect to the other notice.

- **The theme rule never matched a course or category theme.** It read `$PAGE->theme->name` inside
  the get_notices web service, where `$PAGE` never had `set_course()` called, so
  `moodle_page::resolve_theme()` skipped exactly the branches the rule exists for and always
  answered the site theme.

- **Deleting a notice left its files behind for ever.** Nothing removed the `content` and `bgimage`
  file areas, so every uploaded image survived in moodledata and `{files}` — and was unreachable at
  the same time, because the pluginfile gate resolves the notice first and refuses one that is gone.
  The files go with the notice now, not with the optional cleanup setting.

- **The notice list re-scanned the cohort table once per cohort per row.** Measured: 40 reads for a
  page of ten notices with two cohorts each, now 2. The memo lives on the table object, which exists
  for one render — deliberately not the `static` the audit recommends, because
  `phpunit_util::reset_all_data()` resets a hardcoded list of core caches with no hook for plugin
  ones, so a plugin static survives `resetAfterTest()` and leaks across test methods.

- **The audience column issued the per-row query its own comment claimed it avoided.**
  `state_of()` falls through to the jobs table whenever the stored hash does not match, which is
  every notice predating the audience upgrade. The in-flight hashes are resolved once per page now,
  in the same place the clash titles already were. Measured: 10 reads, now 2.

**Deferred, with a reason.** "Remove selected" on the report filter is wired to nothing — confirmed,
but its entire blast radius is inside the two legacy report pages that plan item 4.6 proposes
deleting. Fixing a button on a page that may not survive the next phase is work with a short life,
so it moves behind 4.6 rather than being done here.

Seven mutations, seven dead tests, each with the mutated line printed before the run.

### Fixed — five audit findings that were written down and never fixed (version 2026081514)

Phase 2 of `docs/PLANO-correcoes.md`. Each has carried its own section in `docs/AUDIT-2026-08.md`
since August; each was still true in the code.

- **M3 — the audience estimate answered a different question from the one the editor asked.**
  `audience_criteria.js` never sent `filter_role_context`, so the server read 0, meaning "any
  context": a rule scoped to one course was estimated across the whole site, and where the role was
  the site's default the estimator took its `1 = 1` shortcut and reported the entire user base. The
  runtime honoured the stored context all along, so the panel and the notice disagreed by orders of
  magnitude. A new `criteria_contract_test` now asserts that the editor sends every field
  `estimator::normalise()` reads, and nothing it does not — the field was *absent*, not wrong, and
  nothing in the pipeline reads a JavaScript file looking for an absence.

- **M12 — a dismissed forced-logout notice could never be cleared.** The display path re-shows one;
  the acknowledge path did not carry that condition, so it reported the notice as already handled
  and `acknowledge_notice()` returned before writing the row, before the event and before the
  logout. The user got the modal back on every page load with an Accept button that did nothing,
  and Close — which logs them out — as the only control with an effect. The two lists of conditions
  are one predicate now, `must_reshow()`, because they drifted precisely by an absence that a
  reader had to notice rather than see.

- **M13 — a notice aimed at a hidden cohort reached nobody.** Three code paths disagreed about what
  membership meant: the form offered hidden cohorts as targets, the estimator counted their members
  with no visibility predicate, and the runtime used `cohort_get_user_cohorts()`, whose SQL demands
  `c.visible = 1`. An author picked one — the ordinary way to model a staff-only audience — the
  panel confirmed a number, and nothing was ever shown, with nothing logged. There is one resolver
  now. Visibility governs who may *target* a cohort, which phase 1 already enforces at save time;
  whether somebody is *in* one is not a question about who is looking.

- **M14 — fixing a typo in a link's label threw away its click history.** Link identity included the
  anchor text, so a renamed label minted a new id and retired the old one; the history rows stayed
  behind an id nothing joins to any more, invisible to every report and impossible to clear by hand.
  A link is identified by where it goes now, and a link that really is removed takes its history
  with it. One consequence worth knowing: two anchors in the same notice pointing at the same URL
  share one tracked link, so their clicks are counted together.

- **M16 — a read-typed web service wrote into core's tables.** The competency rule was evaluated
  through `core_competency\api::get_user_competency_in_course()`, which creates the
  `user_competency_course` relation when none exists. Reached from `local_awareness_getnotices`,
  declared `'type' => 'read'`, it meant that merely opening a course page covered by a
  competency-filtered notice materialised competency state for a user nobody had assessed, and
  core's competency reports began listing them. The row is read directly now; a missing one means
  not proficient, which is what the absent relation meant anyway.

Six mutations, six dead tests: the `filter_role_context` send, the `forcelogout` condition, the
membership resolver, both halves of the link fix and the competency read were each reverted in turn
with the mutated line printed, and the matching test failed every time.

### Security — phase 1 of `docs/PLANO-correcoes.md` (version 2026081513)

Four items, none of them a privilege escalation: each needs `local/awareness:manage` already. They
are controls that did not do what they said.

- **`allow_update` did not protect the write.** `editnotice.php` consulted it only in
  `case 'edit'`, which decides whether to *display* the form, and the save branch runs before that
  switch is reached — so a POST updated a notice with the setting off. The asymmetry is what made it
  easy to miss: `delete_notice()` has re-checked its own setting inside the helper all along.
  `update_notice()` now does the same, and the page says so rather than redirecting in silence.

- **A cohort id off the wire was a membership oracle.** The estimator's predicate is a bare
  `cohortid IN (…)` with no visibility join, so any id a manager cared to type came back with a
  population size — including cohorts in categories they cannot see. Ids are now dropped to the set
  the caller may target, on the web service *and* on the save path, which was the same oracle by a
  slower route: save the notice, read the audience column.

  Not with `cohort_get_cohort()`, which the fleet note names. Measured on the running stack: it
  tests `in_array($cohort->contextid, $currentcontext->get_parent_context_ids())`, and for the
  system context that list is empty, so it returns false for **every** cohort — a visible
  system-level one included, even for an admin — and a site-wide plugin has no narrower context to
  give it. The check goes through the same call that builds the form's menu, so the two cannot drift.

- **Audit M24: `idnumber` reached the acknowledged report unescaped.** `other_cols()` returned
  `null` for every non-numeric column instead of deferring to `parent::other_cols()`, which exists
  precisely to return `s($row->$column)` for `email` and `idnumber`. The table declares an
  `idnumber` column and has no `col_idnumber()`, and users can set their own idnumber on most sites.

- **The capabilities now declare their real risk.** `local/awareness:manage` carried only
  `RISK_CONFIG` while letting its holder put arbitrary markup in front of every logged-in user —
  content is `PARAM_RAW` throughout, `render_content()` passes `'noclean' => true`, and the result
  reaches `Modal.setBody()`, which is innerHTML. That is `RISK_XSS`. `viewreports` declared no risk
  at all and shows users' email and idnumber; it is `RISK_PERSONAL`. The `noclean` stays — notice
  bodies legitimately carry embedded media — but trusting the author is a choice that has to be
  declared, not left implicit.

- **Audit M22 came along for the ride.** Neither table class declared the `$page` property they
  assign in their constructors, so PHP 8.2+ raised a deprecation on every report load. It is fixed
  here rather than in its own phase because the new table test cannot pass while it stands: CI runs
  PHPUnit with `--fail-on-warning`.

Every one of the four fixes was mutation-tested: the guard, the cohort filter on the save path, the
cohort filter on the web service and the escaping were each reverted in turn, the mutated line
printed, and the matching test confirmed to fail.

### Changed — the preview is a dialogue, and the button that opens it now does something (version 2026081512)

- **The preview opens as a `core/modal`.** It was a panel below the form; the approved model asks
  for a dialogue, and the page head has carried a Preview button since the redesign began —
  wired to nothing. A grep for its `data-action` found it in the template and in the design notes,
  and nowhere else: the button was dead markup for the whole of phases 1 and 2.

- **`core/modal`, not a dialogue of our own.** The focus trap, Escape, and returning focus to the
  button that opened it are the reasons — none of which the HTML prototype in `docs/mockups/` does,
  as its own comment says. A Behat scenario asserts Escape closes it, so replacing core's dialogue
  with a hand-made one cannot be a silent change; nothing else in the pipeline would notice.

- **The markup waits in a `<template>` element**, rendered server side once and handed to the modal
  as its body, so the slots keep the values no JavaScript recomputes and the strings resolve once.
  Template content is genuinely inert — not laid out, not focusable, not exposed to assistive
  technology. That distinction is the whole history of this page: the shape it replaced kept the
  form off screen with a 1×1 clip, which is the technique whose *purpose* is to keep content
  available to a screen reader, and shipped two fields a keyboard could reach and an eye could not.

- **The preview reads the form when it opens, instead of mirroring it as the author types.** The
  dialogue covers the form, so there is nothing to mirror while it is open. Reading late also fixes
  audit finding M5: the module used to bind to TinyMCE at boot, which is before core has finished
  injecting it, so `window.tinymce` was normally still undefined, the whole binding was skipped, and
  the content pane stayed empty for the session with nothing logged. At open time the editor is
  there. The reset interval is now read the same way, from the duration selector's own option text,
  rather than left at whatever was saved.

- **The mock modal's action buttons are `<span>`s.** They are a picture of the notice, so real
  buttons made them focusable and announced as actionable inside a dialogue where activating them
  does nothing.

- **Desktop and Mobile are `aria-pressed` toggles, not tabs.** They resize one preview rather than
  switching between two panels, and the previous `role="tab"` markup controlled no `tabpanel` — a
  promise to a screen reader that nothing kept. Their hit area went from 27×15 to 28 px tall, past
  the 24×24 WCAG 2.2 asks of a pointer target.

### Fixed — three things only the rendered page could show (version 2026081512)

Found by running an accessibility probe against the live DOM of each surface, captured from a Behat
faildump and served from the stack's own webroot so that the document, its stylesheet and its fonts
share one origin. Measured, not reasoned about.

- **The preview dialogue rendered with no colour at all.** The plugin's `--la-*` tokens were
  declared on `.local-awareness-editor`; core attaches a modal to its own element on `document.body`,
  a sibling of the editor rather than a descendant, and custom properties inherit down the DOM tree.
  Every `var(--la-*)` inside the dialogue therefore resolved to nothing — which does not fall back
  to the literal, it makes the whole declaration invalid at computed-value time. The hero lost its
  brand fill, the stage its scrim, and "Got it" became white text on nothing. The token block is
  declared on the preview root as well now.

- **The required-field marker was still at the far end of the row.** The previous release recorded
  it as fixed; it was not. Core's `.mform:not(.full-width-labels) .col-form-label .form-label-addon`
  scores (0,4,0), and so did the override, which leaves source order to decide — and in the compiled
  sheet core's rule lands at byte 1295582 against the override at 525383. Matching core's own
  `:not()` takes the override to (0,5,0) and settles it. The screenshot is what caught this: the
  rule was written, shipped, and never applied.

- **The "Notice" chip on the preview's hero read at 3.84:1.** A translucent *white* scrim over the
  brand colour lightens it, so white text on top loses. Darkening instead clears 4.5:1 over every
  brand tried, down to a white one, and over a background image as well.

- **The notice table now has a caption**, hidden visually because the heading above already says it
  in print. A screen reader lists a page's tables by name; unnamed, this one announced as "table".

Everything else the probe reports on these three surfaces belongs to core: the edit-mode switch in
the navbar, three items in the TinyMCE status bar, and the 16×31 close button in core's own modal
header — the last of which the dialogue's full-size footer Close button already satisfies as the
equivalent control WCAG 2.2 SC 2.5.8 allows.

### Fixed — two the review panel found in the dialogue itself (version 2026081512)

- **The Mobile viewport reported itself as pressed over a desktop-width preview.** The dialogue is
  built once and hidden rather than destroyed, so the toggles' pressed state outlives a close — but
  the width was decided in two places, the click handler setting the mobile width and `sync()`
  resetting it to the form's on every open. Reopening therefore redrew the mock at desktop width
  with `aria-pressed="true"` still on Mobile: a screen reader was told a viewport was selected that
  was not on screen, and getting it back meant clicking a control that already claimed to be
  pressed. One function decides the width now, from the one piece of state that should decide it.
  A scenario asserts both halves, because the button alone was already right while the bug was live.

- **The viewport toggles wore the browser's focus ring instead of the plugin's.** Same root cause as
  the token block above — the rule was scoped to `.local-awareness-editor` and the dialogue is not
  inside it. Measured rather than assumed: the toggles do take focus and Chrome does draw
  `outline: auto 1px`, so this was never a bare 2.4.7 failure, but they were the only controls on
  the plugin's surfaces not wearing its 3px brand ring.

### Fixed — the required marker sat at the far end of the row, and the editor gained tests (version 2026081511)

- **The required-field marker is back beside its label.** Boost pushes it away with
  `.mform:not(.full-width-labels) .col-form-label .form-label-addon { margin-left: auto }`, which
  reads correctly while the label column is a narrow `col-md-3` and reads as a stray icon once the
  column spans the row, as it does here. Core's own escape hatch is `set_display_vertical()`, which
  adds `.full-width-labels` — not used, because its effect could not be observed cleanly: the
  compiled stylesheet on the dev stack mixes in a sibling plugin's `.mform.full-width-labels` rules,
  which draw borders and backgrounds from that plugin's own variables. Overriding the one property
  is smaller and has no such reach.

- **Three Behat scenarios pin the editor's structure**, the first of them on the regression the
  rebuild exists for: every field is on the page, named individually for the two that used to be
  lost. It would have failed against the previous release.

- **The validation-error risk recorded in the design proposal needs no code.** A section holding an
  error is expanded by core itself — `formslib.php` calls `setExpanded($header, true, true)` for any
  header whose section contains one — which the plugin now gets simply by letting the form declare
  its own sections. Writing the test is what surfaced that: the modal-width rule is a *client*-side
  one, so the form never posts and there is no server-side error to provoke; the scenario asserts
  what actually happens, and the server-side guarantee is cited rather than faked.

### Fixed — three things the editor rebuild left behind (version 2026081510)

Found by looking at the rendered page, which the previous change had not done.

- **The content editor and the file picker sat in half-width columns**, with "Content" broken
  across two lines. The rules meant to make them span the row matched on the widgets' internal
  markup — `:has(.editor_tiny_wrapper)` and friends — and those class names were guesses, so they
  matched nothing at all. They are listed by field id now: an id cannot miss quietly, because a
  renamed field makes the rule stop applying visibly.

- **Labels sat beside their fields inside a 45 % column.** moodleform lays a row out as
  `col-md-3` + `col-md-9`, which leaves the label a quarter of a half. They stack above the field
  now, which is also what the approved mockup does.

- **The audience estimator had stopped reacting to field changes.** It located the form as
  `form.la-shell`, or inside `#la-moodleform-source` — both removed by the rebuild — and its
  `bindFormChanges()` returns early when it finds neither, so the auto-recompute died without a
  word and every Behat scenario stayed green, because they click Calculate explicitly. It finds the
  form by `form.mform` inside the editor region now. The dead `formSourceId` config the page still
  passed to the AMD module went with it.

Verified on the rendered page: one `h1` where there had been two, and `filter_role_context` is a
normal visible form row rather than a clipped one.

### Fixed — two form fields were reachable by keyboard and painted nowhere (version 2026081509)

The editor hid the whole moodleform in a 1×1 clipped container and moved its rendered rows into
hand-made cards with JavaScript, driven by a map of field names. Anything the map forgot stayed in
that container — and the container is hidden by the *clip* technique, the one that keeps content
available to assistive technology. **`filter_role_context` and the competency filter's label were
invisible on screen while remaining focusable and announced.** A keyboard user tabbed into nothing;
a screen-reader user could set a role-context filter that nobody looking at the page could see or
undo.

- **The form declares its own sections now.** `setDisableShortforms(false)` and one `header` per
  section makes each a core collapsible fieldset, which brings the accordion behaviour, the keyboard
  handling and the expand/collapse-all control with it. Short forms had been disabled precisely
  because core's collapse JS never settled on a hidden form — the reason disappears with the hiding.

- **The relocation is gone**, and with it the field map, the hidden copy, the side nav, the
  scroll-spy and the regex surgery that rewrote the form's own `<form>` tag into a `<div>`. This is
  a class of bug being removed, not an instance: any field added to the form in future is visible by
  construction rather than by remembering to update a list in JavaScript.

- **Sections are reordered around what they answer**: content, display, audience, display
  restrictions, modal appearance. The competency rules moved out of the display restrictions and
  into the audience, which is the question they answer.

- **The last two sections start collapsed, unless the notice already uses them** — and then they
  open past any stored user preference. A collapsed section holding a value is worse than an
  expanded empty one: the author cannot act on a filter the page will not admit is there.

- The sticky action bar is the form's own button group, styled in place. Buttons outside the form
  would need a `form=""` attribute — valid HTML, but the mustache lint cannot validate it in a
  partial rendered on its own, and it would mean two submit paths where one will do. Cancel stays
  native, so `is_cancelled()` keeps working.

- Preview and audience moved from a right-hand rail to panels under the form. The rail was
  `display: none` below 1280 px of *viewport*, which removed both without a substitute on every
  laptop and tablet.

### Added — the notice list has a filter bar, and it refreshes over AJAX (version 2026081508)

The front half of the change whose SQL landed in 2026081505.

- **A filter bar over the list**: search by name, status (active / draft / competing) and validity
  (permanent / current / scheduled / expired), with a "clear filters" button that appears only when
  there is something to clear. The filters are also URL parameters, so a narrowed list can be linked
  to and survives a reload; the AJAX path carries them in the filterset instead, and both end up in
  the same object.

- **No web service of the plugin's own.** `amd/src/manage_list.js` translates the controls into a
  filterset and hands it to `core_table/dynamic`; core fetches and swaps the table's markup. The
  module knows nothing about how a page of notices is loaded.

- **The result count and the empty state are rendered by the table, not by the page around it.**
  Both live inside the region the AJAX refresh replaces, so neither can end up describing a
  different list than the rows on screen. The first attempt put the count in the page and had
  JavaScript read `data-table-total-rows` back out and re-fetch a language string on every
  keystroke; moving it into `wrap_html_start()` deleted that whole path. The empty state has two
  shapes on purpose: a site with no notices is invited to create one, and a filter that matched
  nothing is offered a way back out instead.

- **The debounce registers pending work.** `setFilters()` registers its own, but the 250 ms window
  before it is a gap where nothing is in flight and the page looks idle — long enough for anything
  watching for quiescence to conclude the list had settled and read the previous rows.

- A strip of site totals sits above the table: active, drafts, combined reach and competing. These
  describe the **site**, not the filtered set — the dynamic-table service returns table HTML and
  nothing else, so filtered totals would need a service of the plugin's own, and the result count
  already answers "how many matched".

- Five Behat scenarios cover the filters end to end, including that searching "manutencao" finds
  "Manutenção" through a real browser against a real database. One of them asserts through the
  result count rather than a "should not see" on the other title: the conflict badge names its rival
  inside a visually-hidden explanation, so that title is legitimately in the page text even when its
  row is gone — which is the point of the badge, and makes whole-page negative assertions near it
  unreliable.

- `templates/editor/manage_shell.mustache` is deleted; the manage page had been borrowing the
  editor's chrome.

### Added — the notice list filters and pages in SQL (version 2026081505)

Back end only; the filter bar that drives it lands next.

- **`query_db()` is a real query now.** It read the whole thing through
  `awareness::get_records()`, whose filter argument is equality and nothing else — no `LIKE`, no
  date ranges — so filtering could only have happened in PHP after the fetch. That is the trap this
  change exists to avoid: narrowing rows after the query makes paging lie, fetching a page of 25 and
  rendering however many survived while the pager keeps counting the unfiltered total. A test
  asserts the total describes the filtered set and that every row on every page is one the filter
  kept.

- **`all_notices` implements `\core_table\dynamic`** with an `all_notices_filterset` of three
  optional filters: name, status (live / draft / **competing**) and validity (permanent / current /
  scheduled / expired). No new web service: core's `core_table_get_dynamic_table_content` serves it,
  the way the participants page is served. The constructor's arguments after `$uniqueid` became
  optional because that service builds the table with the unique id alone — a detail that would
  otherwise have failed only over AJAX, never on a page load and never in a test written the way the
  page builds it. A test asserts the whole contract for that reason.

- **The name search is accent-insensitive**, which is what `sql_like_ai()` was ported for: searching
  "manutencao" finds "Manutenção". The test asserts the accent-folding half only where the database
  can do it, and the case-folding half everywhere.

- **"Competing" cannot be a SQL predicate**, because whether two notices clash is decided by
  comparing page-reach patterns through `check_path_match()`. `collision::clashing_ids()` resolves
  the set once and the query narrows with `id IN (...)`, so the predicate stays inside the SQL and
  paging stays honest. It shares its overlap test with the badge, so filter and badge cannot
  disagree about what a clash is. The empty case is its own branch: an empty `IN ()` is not
  portable, and getting it wrong would show the entire table under a filter meaning the opposite.

- Each occurrence of "now" in the validity predicates carries **its own placeholder name**.
  `fix_sql_params()` counts placeholder occurrences against the parameter array and throws
  `duplicateparaminsql` when a name appears twice, so one value compared against both ends of a
  window is two names bound to the same value.

### Changed — the notice list is six columns instead of twelve (version 2026081504)

- **Four yes/no columns became chips in one "Behaviour" column, and only the settings that are ON
  are drawn.** An on/off pair told apart by colour is invisible to a reader with a colour vision
  deficiency and slow for everyone else; absence carries "off", and each chip that is there says
  what it is in words. A notice with nothing special set says so.

- **"Reset every" no longer prints "1 day(s), 0 hour(s), 0 minute(s) and 0 second(s)"** — three
  wrapped lines per cell for a value that is almost always round. It is `format_time()` now: "1 day".

- **Status is a column of its own** rather than a badge glued to the title, so it reads as the data
  it is. The conflict badge now explains itself twice: `title` for the pointer and a
  `visually-hidden` sibling for assistive technology. It relied on `aria-label` on a bare `<span>`,
  which has no role to attach to and is not announced reliably.

- **"Active from" and "Expiry" became one "Validity" column** — "Permanent", or the window in short
  dates with its state (current / scheduled / expired) underneath. The two full `userdate()` columns
  wrapped to two lines each.

- **"Time modified" is gone.** It guided no decision on this page; the value still lives on the
  notice. **"Cohort" is gone as a column** and became a muted line under the audience count, which
  is what it is a property of — and a notice targeting everyone now says nothing instead of spending
  a column to say "All users". **"Content" is gone as a column**: its one link is the Preview action.

- **Row actions are a core `action_menu`.** Edit, enable/disable and preview stay visible;
  recalculate, reset, the two reports and delete move into the kebab menu — seven inline links
  became three plus a menu. It also fixes a clipping bug by construction: `action_menu` emits a
  `.dropdown`, which is what Boost's `.table-responsive .dropdown { position: static }` rule keys
  off so the menu escapes the scroll container's overflow. The old inline links measured 27×15 px,
  under the 24×24 floor of WCAG 2.2 SC 2.5.8; they are 24×24 now.

- The Bootstrap 4 polyfill gained `visually-hidden`, which 4.5 does not define under that name —
  caught by `test_every_bs5_utility_used_is_polyfilled` on the first run after the badge started
  using it, which is what that test is for.

### Changed — the admin stylesheet reads the theme's tokens instead of inventing a palette (version 2026081503)

First slice of the admin-surface redesign; it changes no layout and no markup, only where the
colours and the type come from.

- **Every colour now resolves through `var(--bs-x, var(--x, literal))`.** Measured on the running
  stacks: Moodle 4.5 defines the Bootstrap 4 names on `:root` (`--primary`, `--success`, `--danger`,
  `--warning`) and 5.1/5.2 define the `--bs-*` set — neither defines both, so the chain is what
  works on both branches. The plugin had `--la-brand: #2c4a8a` cravado while Boost's primary is
  `#0f6cbf`, which meant every site with its own brand colour saw the plugin's navy instead of its
  own.

- **The pages follow the site into dark mode.** 5.1 and 5.2 ship it (`.theme-dark` ×77 and
  `[data-bs-theme="dark"]` ×15 in the compiled sheet) and the plugin had thirteen hardcoded light
  values and no handling at all, so the editor rendered a light slab inside a dark page. Reading the
  theme's tokens is the whole fix; there is no second palette to maintain.

- **Gone:** the two `radial-gradient`s behind the editor, the `monospace` family on numbers, pills
  and metadata, and `margin: -1rem -1rem 0`, which made the block 32 px wider than `#region-main`
  and let it ride over the admin tab bar when that bar wrapped. Digits still line up, now through
  `font-variant-numeric: tabular-nums`, which aligns them without changing the typeface.

- A `prefers-reduced-motion` block slows the spinner and drops the button transition.

### Added — the Bootstrap contract now also bans deprecated Bootstrap 4 names (version 2026081503)

- `bootstrap_compat_test` gained `test_markup_carries_no_deprecated_bootstrap4_names()`. The
  asymmetry runs both ways: `ml-1`, `text-left`, `sr-only` and friends *do* resolve on 5.x, but only
  through `bs4-compat.scss`, which wraps each in `@include deprecated-styles()` — a red outline under
  behat-site and themedesignermode — and which Moodle 6.0 removes (MDL-84465). Their Bootstrap 5
  spellings are all inside the 116-line forward bridge 4.5 ships, so the BS5 name alone is correct
  on both branches and the paired form buys nothing.

- It caught one live offender on its first run: the collision badge carried `ml-1 ms-1`. Now `ms-1`.

- The BS5-only detection list was re-measured and widened from five families to twenty-one. It is a
  detector, not a polyfill, so the extra entries cost nothing until somebody reaches for one — and
  the accompanying "polyfill carries nothing unused" test still holds the polyfill itself to exactly
  what the markup uses.

### Added — accent-insensitive search helpers, ported from local_dimensions (version 2026081503)

- `helper::has_unaccent()`, `helper::ensure_unaccent()` and `helper::sql_like_ai()`, so a search for
  "manutencao" also finds "Manutenção". On MySQL/MariaDB the collation already does this; on
  PostgreSQL it needs the `unaccent` extension, which the plugin now provisions from the new
  `db/install.php` and from an upgrade step.

- **Provisioning is DDL, so it never touches a request path.** A least-privilege database account
  cannot create extensions at all; the failure is swallowed and the site simply keeps
  accent-sensitive search, which `sql_like_ai()` learns from `has_unaccent()` rather than from a
  statement that would fail on every keystroke of every search box.

- `has_unaccent()` asks the `pg_extension` catalogue on every call instead of caching. PostgreSQL
  PHPUnit wraps each test in a rolled-back transaction, so a cached "created" flag goes stale the
  moment the `CREATE EXTENSION` is undone, and the next query references a function that no longer
  exists.

- The PostgreSQL technique follows the `local_aise` plugin ("Accent Insensitive Search Enabler",
  © 2023 Austrian Federal Ministry of Education, GPL v3 or later), as `local_dimensions` does.

- The helpers ship ahead of their first caller: the notice-name search in the reworked manage list
  is what will use `sql_like_ai()`.

### Changed — the audience estimate is one pass over {user}, whatever the rule count (version 2026081502)

- **The total and every breakdown chip are now conditional columns of a single statement.** They
  were N+1 separate queries, each a full pass over `{user}` differing only in its predicate — so on
  a site with hundreds of thousands of users the rule count multiplied the cost of a number the
  author reads once. With all seven rules set that was eight scans; it is one.

- Each rule's predicate is **rebuilt under its own suffix** rather than reused between columns.
  Moodle's `fix_sql_params()` counts placeholder *occurrences* against the parameter array and
  throws `duplicateparaminsql` when a name appears twice, so a fragment that appears in the total
  and again in its own chip has to carry two sets of names — and two sets of subquery aliases, so a
  correlated competency lookup cannot bind to the wrong copy of the enclosing course row.
  `role_scope::sql()` takes a suffix for the same reason; called without one it produces exactly the
  SQL it did before, which is what `helper::user_matches_role_filter()` still gets.

- The four course-scoped rules stay **one combined EXISTS** in the total rather than becoming four.
  They are answered against the same course at runtime, and splitting them would quietly change the
  question to "some eligible course satisfies each rule" — a wider audience than the notice has.

- Pinned by two tests that no result can show: one sets **every rule at once** (the only shape that
  can trigger a placeholder collision, and the one no other test reached), and one asserts the
  estimate issues **the same number of reads for seven rules as for one**.

- The `$withbreakdown` flag stays, with its rationale corrected: skipping the chips no longer saves
  a table scan per rule, but each is still a conditional column with its own EXISTS evaluated per
  row, so dropping seven roughly halves the work for the list column's refresh.

### Changed — the audience estimate belongs to the saved notice, not to the form (version 2026081501)

Sized for the sites this plugin actually runs on, which carry more than 200,000 active users. At
that size the estimate is not an interactive operation, and the previous design — a live widget
re-estimating as the author typed — was wrong in kind, not merely in tuning.

- **The editor no longer estimates on its own above the interactive limit.** The auto-trigger had no
  user-count gate at all: it fired 800ms after each form change, so an author on a large site
  queued a scan of every user row by typing a title. Sites at or below the new limit (default
  **1000** users, down from a 25000 that was reasoned rather than measured) keep the live behaviour
  and answer during the request; above it the panel waits to be asked. One limit governs both, in
  `audience\live_mode` — separable settings would allow the worst combination, an editor that
  auto-fires a job it then waits on cron for.

- **The site's user count is cached** (MUC, one hour) and is not counted at all when the limit is 0.
  It is a full scan of `{user}`, and it was previously paid on every estimate on exactly the sites
  where it is expensive, only to reach the same "too large" answer.

- **A saved notice now carries its audience size**, with the criteria hash it was computed from and
  the time it was computed. The manage list gained a **Target audience** column reading those
  columns directly, and a per-notice **Recalculate audience** action. Saving recomputes only when
  the hash changed, so editing a title costs nothing; on a large site the work is queued and the
  author is notified when it lands, as asynchronous course backup does.

- **The stored number is labelled with what it is a statement about.** A count describes a
  particular set of filters, so once they change it is not merely old — it is about something else.
  Comparing hashes separates "old but true" from "about filters that no longer exist", which a
  timestamp cannot, and the column says "Filters changed since …" rather than presenting a wrong
  number as current.

- **`COUNT(DISTINCT u.id)` became `COUNT(*)`.** The FROM clause is `{user}` alone and every rule is
  an EXISTS, so a user matches at most once and DISTINCT only bought a sort over the whole table.
  The per-rule breakdown is now skipped when refreshing a notice's stored total: it costs one extra
  full pass per rule — eight scans instead of one with every rule set — for chips only the editor's
  panel draws.

- A real audience of zero rendered as "not calculated", because the panel tested the count itself as
  a Mustache section. It tests a separate flag now.

**Still open, deliberately:** the per-rule breakdown could be one pass instead of N with conditional
aggregation (`SUM(CASE WHEN … END)` per rule). It is a real win but a self-contained rewrite of the
query builder, and it now runs in a worker rather than in a request, so it is left to be reviewed on
its own rather than bundled with a schema and UX change.

### Changed — the audience estimate answers on the click, deduplicates, and names what it counts (version 2026081402)

- **The estimate no longer needs cron on an ordinary site.** It is a handful of `COUNT` queries, and
  handing every one of them to an adhoc task cost the author minutes of "Calculating in the
  background…" for work measured in milliseconds — and on a site whose cron is not running it never
  resolved at all, ending in a timeout after five minutes. Sites at or below the new
  **Audience estimate inline limit** setting (default 25000 users) compute it during the request;
  larger ones keep the queued path, where the cost is real. Setting it to 0 always queues. An unset
  setting means the default rather than 0, so a site that has not yet stored it does not silently
  fall back to the old behaviour.

- The task's body moved to `estimate_audience::resolve()` so the inline and queued paths cannot
  drift apart, and it keeps the try/catch — an inline caller cannot turn a failed estimate into a
  failed request. The client now polls immediately for any non-pending status instead of testing for
  `ready`, so an error surfaces as fast as a result.

- **Identical estimates no longer pile up as duplicate adhoc tasks.** Only completed jobs were
  deduplicated, so the editor re-estimating on every form change queued a burst of identical tasks —
  each a full estimate the site ran and discarded, because the client was already polling a later
  one. A request now joins a job already queued for the same criteria, within the same window the
  client is still willing to wait (`audience_job::PENDING_WINDOW`). Past that window it starts a
  fresh job, so a stuck queue cannot trap every later caller behind one dead entry.

- **Chips name their values instead of showing raw ids.** "Course category: 4" is the one thing an
  author cannot check against the form they just filled in; it now reads "Course category:
  Engineering school", with courses, formats and themes resolved the same way and long lists
  collapsed to the first few plus a count. Resolution happens in `audience\rule_describer` at READ
  time, never stored on the job: jobs are shared between callers by criteria hash, so a name baked
  into the stored result would serve the next reader the first reader's language. A test asserts the
  stored breakdown carries no names, which is the mechanism rather than the symptom.

### Fixed — Calculate reach answers for every filter, and for no filter at all (version 2026081402)

- **The button did nothing on a notice with no audience filter.** `trigger()` returned early
  whenever the criteria named none of cohorts, role or required course, reprinting the sentence
  already on screen — so pressing Calculate reach on a fresh notice was indistinguishable from a
  dead control. An empty criteria set is now a question with an answer: every real, active user on
  the site, reported with its own status line rather than the filtered one.

- **Four of the seven filters were left out of the number they belong to.** Course category,
  course, course format and competency were classified as page-context restrictions and only ever
  rendered as chips. They are page rules and user rules at once: `check_filters()` admits them only
  on a course page the user can enter, so they bound who can ever see the notice. Each now
  contributes to the count and gets its own breakdown chip. `pathmatch` and the theme filter stay
  context-only — neither says anything about a user.

- The new predicate inlines core's `get_enrolled_join($onlyactive = true)` because it asks about a
  set of courses in one statement. It deliberately does **not** carry over that helper's SITEID
  exemption, under which every user counts as enrolled on the front page: `check_filters()` resolves
  a course only above id 1, so importing it would report the whole site for a rule that reaches
  nobody. It models the enrolment branch of `can_access_course()` and not the viewer branch, making
  the estimate a lower bound; a test pins the size of that gap so it cannot drift.

- **Context chips rendered their values as empty.** The rule labels were fetched with `param: ''`,
  which makes `get_string()` substitute `{$a}` server-side, so every chip read "Course category: "
  with nothing after it. The strings are fetched without a param and substituted client-side, and
  the breakdown chips now share that one code path instead of formatting labels separately.

### Fixed — the notices payload no longer ships targeting metadata to the browser

- **`get_notices` serialised each displayed notice's whole record into the response.** Verified on
  a live 5.2 site: the JSON carried `pathmatch`, `filtervalues`, `cohorts`, `timestart`/`timeend`,
  `resetinterval`, the timestamps and `usermodified` — a user id — to any user the notice was
  displayed to, while the modal reads nine fields (`id`, `title`, `content`, `reqack`,
  `forcelogout`, `bgimageurl`, `modal_width`, `modal_height`, `outsideclick`). The returns
  declaration is PARAM_RAW JSON, so `clean_returnvalue()` strips nothing; the payload is now built
  from an allowlist of exactly those nine fields, with values picked from the record unchanged so
  the client keeps receiving the types it always has. No JavaScript change and no AMD rebuild.

- Pinned by an exact-set test on the payload keys, which fails in both directions — a leaked extra
  field and a dropped needed one.

### Changed — the notice module loads only where a notice could appear (version 2026081400)

- **Every page view used to cost one authenticated AJAX request even where nothing could be
  shown.** The probe that decides whether to load `local_awareness/notice` deliberately ignored the
  page rules, so a site whose only notice was restricted to the Dashboard still fired
  `local_awareness_getnotices` — a full authenticated Moodle bootstrap, serialised on the user's
  session lock — on every page, for every logged-in user, to receive an empty list. The cost grew
  with users × page views, independent of the number of notices.

- **The decision moved from the navigation callback to the `before_footer_html_generation` hook**
  (the architecture `tool_usertours` uses for the same problem). The navigation callback fired
  mid-header, where `$PAGE->url` is not always set yet — measured across both supported branches:
  ~94% of page renders had the URL at navigation time (`/contentbank/index.php` initialises
  navigation before `set_url()` on both), 100% had it at footer time. The callback also ran on the
  navigation-expansion AJAX endpoint, where the queued module can never execute — a pure-waste
  probe that disappears with the move. The module itself, and the web service contract, are
  untouched: the AJAX call remains the definitive filter and the only source of notice content.

- **The probe now judges the page, using only rules that are zero-query and safe.** `pathmatch` is
  evaluated with the display path's own matcher against both URL representations (the path the
  browser will report, and the wwwroot-relative one — so patterns keep working on subdirectory
  installs); the course, category and format filters are judged against `$PAGE->course`, the same
  object the client's `courseid` is derived from; the theme filter only while course and category
  theme overrides are off, because with either on this render can resolve a different theme than
  the web service request will. Role, competency and course-access rules cost queries and always
  count as a match. Every uncertainty — no trustworthy URL, an exception, a missing course
  property, an unknown page layout — loads the module: the acceptable failure is one wasted
  request, never a notice that fails to appear.

- **Page layouts `maintenance`, `print`, `redirect`, `embedded` and `popup` never load the module**
  (the first three follow `tool_usertours`; the last two had no module before either). `secure` is
  a deliberate change, not preservation: with a sticky Navigation block the old callback could
  deliver a notice — including one with a forced logout — inside a securewindow quiz attempt; it
  no longer does.

### Fixed — the course-completion rule cost a query per notice, before the first byte (version 2026081307)

- **Every notice with a required course fetched that course again, inside page generation.** The
  rule loops the notices and, for each one with `reqcourse`, read the course row and asked
  `completion_info` about it. Two notices requiring the *same* course fetched it twice. Courses and
  completion answers are now resolved once for the whole set, in the shape the cohort rule ten lines
  above already uses.

- **Position is what made this the urgent one.** The rule runs with the page rules switched off,
  which means it also runs in `has_candidate_notices()` — the probe every page load calls before any
  HTML is sent. It was the only per-notice cost in the plugin sitting inside the TTFB, and therefore
  the only one delaying first paint; the rest of the per-notice work happens in the asynchronous
  call, after the page is already on screen.

- Reads per page-generation probe, by number of notices requiring a course:

  | notices | 1 | 3 | 6 |
  |---|---|---|---|
  | before | 1 | 3 | 6 |
  | after | 1 | **1** | **1** |

- Behaviour is unchanged, including the edge the guarded fetch produced: a notice whose required
  course no longer exists is still shown rather than withheld.

### Fixed — a cached empty result was treated as a cache miss (version 2026081306)

- **Both caches re-ran their query on every call whenever the answer was empty.** The lookups were
  guarded with `if (!$result = $cache->get(…))`, and an empty array is falsy — so the value was
  stored, found, judged a miss, and fetched again. Comparing against `false`, the only value the
  cache uses to say it does not hold something, is the whole fix.

- **It broke in the state nearly every site is in nearly all of the time:** the plugin installed
  with no notice currently live. That site paid a database read on every page load, for ever, to be
  told there was nothing to show. Measured on a running site with no live notice, reads per call to
  `helper::has_candidate_notices()` across six page loads: **1, 1, 1, 1, 1, 1** before, **1, 0, 0,
  0, 0, 0** after. The same fault hit `noticeview` for every user who had never acted on a notice.

- Covered by tests that count statements rather than inspect the cache, since the cost is the point,
  and paired with tests that a notice created after an empty answer is still found — so the cheap
  result cannot be reached by simply serving nothing.

### Added — the editor warns about a competing notice while you are still choosing (version 2026081305)

- **The collision warning is now live in the notice editor**, not only after saving. A new
  `local_awareness_check_collision` web service answers "who would this compete with", and
  `amd/src/collision_warning.js` asks it as the page-reach and repeat-interval fields change,
  writing the answer next to the page-reach field.

- **Gated on `local/awareness:manage`.** The reply names notices the caller may have no other way of
  seeing, so the capability check is the point rather than a formality. Only titles cross the
  boundary — a notice's page reach and audience are not the editor's to hand out.

- Requests are debounced so typing a path does not fire one per keystroke, and replies carry a
  sequence number so a slow answer cannot overwrite a newer question.

- The warning reads the notice id from the form's hidden field rather than taking it as an init
  argument, which keeps the PHP side of the editor's AMD call unchanged.

### Added — repeating notices that compete for the same pages are flagged (version 2026081304)

- **Two repeating notices aimed at the same pages take turns interrupting the same people.** Now
  that notices are shown one at a time that is a real consequence, and it is invisible while editing
  either notice on its own. `local\collision` finds them, and the author is told in two places: a
  **Competing** badge on the notice list, with a tooltip naming the rivals, and a warning after
  saving a notice that lands in one.

- **Told, never blocked.** Two repeating notices on the same pages is a legitimate thing to want, so
  this is a warning on the way out of the editor and never a validation error refusing the save.

- **Page reach is compared, not audience.** Two notices on the same pages but aimed at disjoint
  cohorts never actually meet, so this over-reports on purpose: computing audience overlap while
  someone types costs more than an occasional unnecessary warning, and a warning that is sometimes
  absent is worse than one that is sometimes redundant. Overlap is judged by asking
  `check_path_match()` — the display path's own matcher — about landmark pages, so the answer cannot
  drift from what actually happens; the `FRONTPAGE` / `MY` / `MYCOURSES` tokens overlap in ways the
  strings do not show.

- Notices that do not repeat are never flagged: one takes its turn and leaves, so it competes with
  nobody. Notices scheduled to start later are flagged, so the author hears about it before it
  starts rather than after.

- The badge is a plain `title` attribute rather than a Bootstrap tooltip, which would need the JS
  data-API and its differing attribute names on 4.5 and 5.x. It carries `text-dark` with
  `bg-warning`, as `tests/local/bootstrap_compat_test.php` requires.

### Changed — one notice at a time (version 2026081303)

- **Arriving at the site no longer stacks modals.** Every applicable notice used to be sent in one
  response; the module rendered them in sequence, so closing one immediately produced the next and
  a user with three pending notices had to clear all three before reaching what they came for.
  `helper::select_for_display()` now hands over the head of the queue only, and the next notice
  waits until the user reaches its situation again — in practice, the next page load where it still
  applies.

- **The queue has two tiers, separated by whether the user has met the notice before.** One at a
  time on its own would starve the queue, because anything that keeps coming back would hold the
  only slot for ever. So a **first occurrence** goes to the front — a repeating notice is seen
  promptly the first time, which is the point of setting one up — and **anything seen before** goes
  to the back. That last group covers three routes to the same problem: a repeat of a repeating
  notice, an acknowledgement closed without accepting, and a notice simply ignored. Repeats of
  repeating notices sort behind everything else, so they really do wait for the queue to clear.

- **One exception to one-at-a-time:** repeating notices in their first occurrence are delivered as a
  group. Deferring one behind another only delays a notice that is going to interrupt again anyway.

- Notices handed over are remembered in the session rather than the database. Recording a display
  would put a write on the read path, which is the one cost this plugin cannot afford on every page
  view.

- No JavaScript change and no AMD rebuild: the module already stopped when it ran out of notices, so
  the queue is expressed entirely by what the web service sends.

### Changed — the role rule's context scoping is now written once

- **`classes/local/role_scope.php` replaces two copies of the same thirty lines.**
  `helper::user_matches_role_filter()` and `audience\estimator` each built the join and where
  fragments that narrow a `{role_assignments}` lookup to the contexts a role rule names. Diffed with
  whitespace stripped, the two blocks differed only in what the local variables were called
  (`$filters` / `$criteria`, `$params` / `$inparams`) — the same question, asked twice, kept in step
  by nothing.

  They now call one builder. What stays separate is how each consumes the answer: the estimator
  tests membership inside an `EXISTS` over every user, the helper reads the roles back for one. The
  deliberate divergence survives untouched — a default role collapses to `1 = 1` in the estimator,
  because counting cannot enumerate an implicit assignment with no rows in `{role_assignments}`.

  A side effect worth having: the characterisation tests in `tests/role_filter_test.php` cover
  context levels the estimator has no tests of its own for, and now pin its scoping too, because it
  is the same code.

No version bump: this moves code without changing behaviour, so there is nothing for a site to
upgrade.

### Fixed — the audience breakdown ignored the scope of the role rule (version 2026081302)

- **A role rule scoped to a course or category was counted across the whole site in the editor's
  breakdown.** "Calculate reach" renders one chip per audience rule beside the combined total.
  Isolating a rule for its own chip built `[$rule => $criteria[$rule]]`, which for `filter_role`
  dropped `filter_role_context` and the course and category lists that scope it — so a notice
  meaning "teachers of this one course" produced a chip counting *every teacher on the site*, next
  to a total that had it right. The larger the site, the wider the disagreement.

  "The rule alone" means without the *other* rules, not without its own settings. The isolation now
  carries the keys that modify a rule rather than being one. Only `filter_role` has any, and
  `filter_category` / `filter_course` are read nowhere else in the count, so no other rule widens.

- **The bulk count is now pinned against the per-user rule it mirrors.** `estimator` is a second
  implementation of the role rule, `helper::check_filters()` the first, and until now they were kept
  in step by care alone. A test asks both about every user the count claims to cover and requires
  the same answer, for an unscoped rule and a course-scoped one. Verified by mutation in both
  directions: breaking the scoping on either side alone fails it.

### Changed — `check_filters()` no longer takes a page URL it never read

- **The `$pageurl` parameter was dead.** It sat between `$filtervalues` and `$courseid` and was not
  read once in the body: path matching belongs to `check_path_match()`, and the course context is
  decided by `$courseid` alone. Its presence invited the reader to assume the URL was consulted —
  the exact assumption that has to be right when judging who may see a notice — and forced every
  caller that wanted a course id to pass an empty string past it positionally, which is a mistake
  waiting to be made rather than one already made.

No version bump: nothing about this reaches a running site, so there is nothing to upgrade.

### Fixed — the role rule is now enforced when a notice is written to (version 2026081301)

- **A notice targeted at a role could be acknowledged, dismissed or click-tracked by anyone in the
  right cohort.** `helper::is_notice_available_to_user()` is the gate the write web services use.
  It checked `enabled`, the start of the scheduling window, cohort membership and the required
  course, but nothing inside `filtervalues` — because those rules lived in `check_filters()`, which
  needs the page URL a write request has no trustworthy source for.

  That reasoning holds for five of the six rules. It does not hold for the role rule, which asks
  what the user *holds*, not where they *are*, and so can be answered without a page. Until now it
  was not, and the acknowledgement report — the reason this plugin exists — could not be trusted
  for any notice targeted by role.

- **The rule now has one definition.** The role block moved out of `check_filters()` into
  `helper::user_matches_role_filter()`, called from the same position on the display path and from
  the write gate. The moved code is byte-identical to its previous form apart from indentation; the
  only deliberate change of shape is that the "no role filter set" guard now lives inside the
  method, where no caller can forget it.

  The **whole** filters array is passed, not just `filter_role`. `filter_category` and
  `filter_course` carry a second meaning inside that block — they scope which contexts the role
  assignment is searched for in — so dropping them would silently widen "teacher in this one
  course" into "teacher anywhere on the site" on the write path.

- **Two behaviours nobody had written down are now pinned by tests** (`tests/role_filter_test.php`),
  written against the previous implementation and kept unchanged across the move: a course-scoped
  rule takes the **union** of the course list and the category list, not their intersection; and a
  category-scoped rule reads the category list only, never the course list, unlike the
  course-scoped one which consults both.

- The docblock of `classes/audience/estimator.php` — a third implementation of the same rule, in
  bulk SQL — now points at `user_matches_role_filter()`, and records that its collapse of a default
  role to `1 = 1` is a deliberate divergence rather than drift. A second reference in that file
  cited `helper.php:491-502`, which had already drifted onto the wrong block; it now names the code
  instead of the lines.

### Fixed — an omitted page URL disabled every audience filter (version 2026081300)

- **`local_awareness_getnotices` declared `pageurl` optional, and an empty value meant "apply no
  page rules at all".** `retrieve_user_notices()` guarded both `check_path_match()` and
  `check_filters()` behind `if (!empty($pageurl))`, so any authenticated caller that left the
  parameter out received every enabled notice that passed the cohort and required-course checks —
  including those targeted at other roles, categories, courses, course formats, themes and
  competencies. The response carries the body rendered by `helper::render_content()`, so this
  disclosed notice **content**, not merely the existence of a notice.

  Demonstrated before the fix, with the same user and the same notice: a notice targeted at editing
  teachers returned zero results for a user without the role when a page URL was supplied, and
  returned that notice's title and rendered body when the parameter was omitted.

  `pageurl` is now `VALUE_REQUIRED`, and `get_notices()` rejects the empty string that a required
  parameter still admits. The plugin's own AMD module has always sent
  `window.location.pathname + window.location.search`, so no supported client is affected.

- **The permissive mode is now something a caller asks for by name, not something it falls into.**
  The skip was inferred from an empty string, and one function served both the display path and the
  navigation probe — which is what let the web service opt out of filtering by omission.
  `retrieve_user_notices()` now takes the page URL as a mandatory argument and refuses an empty one;
  `local_awareness_extend_navigation()` calls the new `helper::has_candidate_notices()`, which
  answers the page-independent question it actually has (should the JS load at all?), returns a
  bool, and renders nothing. Both routes share one private implementation whose page rules are
  driven by an explicit argument.

### Added — audience-estimate jobs are now purged (version 2026081201)

- **New scheduled task `local_awareness\task\purge_audience_jobs`.** Every click of "Calculate
  reach" wrote a row to `local_awareness_audience_jobs` and nothing ever removed one, so the table
  grew without bound — carrying a user id, the criteria JSON and timestamps for the life of the
  site. Jobs older than a day are discarded nightly; a completed job stops being reusable after
  `audience_job::DEDUP_WINDOW` (5 minutes), so the window is generous by two orders of magnitude.
  Deletion keys on `timecreated`, not `timecompleted`: a job that errored, or whose ad-hoc task
  never ran, has no completion time and would otherwise be kept for ever.

### Fixed — two long-standing metadata defects (version 2026081201)

- **`$plugin->release` was `'2026061600'`** — a version number in the release field, and one dated
  before the version it shipped with. It now reads `v1.0`, matching the convention used across the
  fleet.
- **The date selectors were hard-capped at the year 2030.** `stopyear` was a literal, so from 2030
  the "Active from" and "Expiry" pickers would offer no selectable year and scheduled notices could
  no longer be created or edited. It is now computed as ten years ahead.

### Changed — file headers follow the house standard, and restore upstream attribution

- **`@copyright  Catalyst IT` is restored on the 39 files derived from
  `catalyst/moodle-local_sitenotice`,** alongside the current maintainer's notice. Those headers had
  been replaced outright. This plugin is a declared GPL-3.0 derivative, and removing the original
  copyright notice from a derivative is a licence-compliance problem, not a formatting preference.

  The derived set was determined by comparing this tree against the upstream `MOODLE_403_STABLE`
  tree — 27 files match by path, and 12 more by the `sitenotice` → `awareness` rename (the eight
  event classes, `classes/persistent/awareness.php`, `lang/en/local_awareness.php`,
  `tests/awareness_test.php` and the Behat context). Every upstream PHP file has a counterpart here.
- **`@author` removed everywhere**, per Moodle convention and the house standard. Authorship stays
  in the git history and in the README credits; `@copyright` is what the licence requires.
- The stray "Forked and adapted by ..." prose line wedged between tags is gone, and every header now
  emits `@package` / `@copyright` / `@license` in that order with the house spacing. Other tags such
  as `@covers` are preserved.

No version bump: this commit changes comments only, so there is nothing for a site to upgrade.

### Fixed — notice content is stored as authored (version 2026081200)

- **Filters and file URLs are applied when a notice is rendered, not when it is saved.**
  `update_hyperlinks()` ran the content through `file_rewrite_pluginfile_urls()` and `format_text()`
  before storing it, which baked three things into the row: absolute `/pluginfile.php` URLs that
  break when `wwwroot` changes, the output of every text filter — freezing a multilang notice into
  whichever language the author happened to be using, for every reader — and a full
  `<!DOCTYPE html><html><body>` wrapper from `saveHTML()`. The parse now uses
  `LIBXML_HTML_NOIMPLIED|NODEFDTD` so it stays a fragment, and the new `helper::render_content()`
  resolves URLs and runs filters at display time. It leaves absolute URLs alone, so notices written
  under the old format render unchanged.
- **The upgrade unwraps existing rows.** Only the document wrapper is removed; the absolute URLs and
  already-expanded filter output cannot be reversed reliably from the stored text and keep rendering
  correctly. A notice is never blanked: if unwrapping yields nothing, the original is kept.
- **AJAX failures are no longer invisible.** Every rejection handler in `amd/src/notice.js` was
  `this.console.log(ex)` — inside a jQuery `fail()` callback `this` is the deferred, not `window`,
  so the handler itself threw and the failure disappeared. They now go through `core/notification`.
  `JSON.parse()` of the payload is also guarded: it runs inside `done()`, where `fail()` cannot see
  it, so a malformed response used to kill the modal silently.

The last item is not theoretical. The first draft of this change moved
`file_rewrite_pluginfile_urls()` onto the read path, which runs inside the web service, where
`lib/filelib.php` had never been loaded — a fatal that surfaced only as "the modal does not appear".
`helper.php` now requires `filelib.php` explicitly. PHPUnit could not catch it (its bootstrap loads
`filelib` for every test); Behat did.

### Fixed — click-history indexes and CI trigger (version 2026081103)

- **`local_awareness_hlinks_his` is indexed on the two columns it is queried by.** The table grows
  one row per link click and had only its primary key, while every read filters on `hlinkid` (the
  join in `linkhistory::count_clicked_links()`) or `userid` (its WHERE clause, and the privacy
  erasure path) — both full scans on a table with no upper bound. Declared as foreign keys, which
  in Moodle create the indexes without emitting a real constraint (`sql_generator::$foreign_keys`
  is false on every driver), so sites carrying click rows whose link no longer exists upgrade
  cleanly.
- **`db/install.xml` carries a current `VERSION`.** It still said `20220321`, against the fleet
  rule that the savepoint version, `version.php` and the install.xml `VERSION` move together.
- **CI no longer runs twice per pull request.** `on: [push, pull_request]` fired both triggers on
  every branch push that had a PR open, running 42 jobs where 21 cover the same commit. `push` is
  now limited to `main` and release tags, with `workflow_dispatch` as the manual escape hatch for a
  branch that has no PR yet.

### Fixed — course access is now judged on active enrolment (version 2026081102)

- **A suspended participant no longer receives the course's notices.** `can_access_course()`
  defaults its `$onlyactive` argument to `false`, which accepts any `{user_enrolments}` row at all
  — including suspended enrolments and ones whose time window has closed. `check_filters()` now
  passes `true`, restricting it to active enrolments in enabled plugins within their time
  restrictions, which is what "is currently in this course" has to mean for a targeted notice.

Recorded alongside it, because it reads like a bug and is not: a course-targeted notice does **not**
appear on that course's own enrolment page, since a user who has not enrolled yet fails the access
check. That is intended — the alternative leaks targeted content to anyone who guesses a course id.
Use a cohort or category filter for notices meant to reach people before they enrol.

### Fixed — audit remediation, second block (version 2026081101)

Repository hygiene and the web-service audience checks.

- **The release zip no longer ships development files to production sites.** The repo had no
  `.gitattributes`, and the install package is built with `git archive`, so `.github/`,
  `.gitignore` and `.claude/` were published with every release. The fleet template is now in
  place; `tests/` still ships, per Moodle convention.
- **The orphan gitlink is gone.** `.claude/worktrees/intelligent-lederberg-6f6840` was committed
  as a bare submodule entry (mode 160000) with no `.gitmodules`, so every CI checkout emitted
  `fatal: No url found for submodule path`. Untracked and added to `.gitignore`.
- **The interaction web services check the audience.** `dismiss_notice()`, `acknowledge_notice()`
  and `track_link()` took a notice or link id straight from the client and wrote a row for it. Any
  authenticated user could acknowledge a notice never shown to them, pre-dismiss one before it was
  published, or fabricate click history for arbitrary ids — which made the acknowledgement reports,
  the reason this plugin exists, untrustworthy. They now go through
  `helper::is_notice_available_to_user()`, and `track_link()` additionally requires the link to
  exist and to belong to a notice the caller can see.
- **Guest interactions are no longer persisted, but are remembered for the session.** Every guest
  session shares the single guest user id, so the first guest to close a notice hid it from every
  guest who came after. Guests now get the in-session marker only. Both halves are required:
  `retrieve_user_notices()` suppresses a notice solely by finding it in `$USER->viewednotices`, so
  skipping the marker as well would reopen the modal on every page load — and with `reqack` the JS
  blocks the backdrop and Escape, leaving the guest no way out.
- **A late acknowledgement is no longer discarded.** The write path checks only that the notice has
  STARTED, not that its window is still open. Blocking an unpublished notice is the point of the
  gate; throwing away a genuine Accept because the notice expired while the modal was open would
  lose the record this plugin exists to keep.
- **`get_notices()` no longer trusts the client's course id.** `check_filters()` used it to decide
  that a course- or category-targeted notice applies, so naming a course you cannot enter pulled
  that notice's content. The course is now dropped unless `can_access_course()` allows it.
- **`search_roles()` requires `local/awareness:manage`.** It was the one external function with no
  capability check, letting any authenticated user enumerate every role on the site.

The scheduling-window predicate was extracted into `helper::is_within_active_window()` so
`retrieve_user_notices()` and the new audience check cannot drift apart.

Nine external-function tests were added, each paired with a control that must record, and all
verified to fail without their fix.

### Fixed — audit remediation (version 2026081100)

Ten defects found by a full audit of the plugin, in the order they affect a running site.

- **Editing a notice no longer deletes the files embedded in its content.** `core\form\persistent`
  builds the editor's text/format pair but supplies no `itemid`, so `MoodleQuickForm_editor` minted
  an empty draft area and the save synced it over `local_awareness/content/<noticeid>`, destroying
  every embedded image. `notice_form::get_default_data()` now prepares the draft from the notice's
  own item id; the stray preparation against item 0 in `editnotice.php` is gone.
- **Notices created on a site with no cohorts are visible again.** The cohorts autocomplete posts a
  hidden `_qf__force_multiselect_submission` marker, and core only strips it inside the
  `!empty($this->_options)` branch of `HTML_QuickForm_select::exportValue()` — with no cohorts the
  option list is empty and the literal was stored as the audience, matching nobody.
  `awareness::normalise_cohorts()` now casts the selection to ids on both the create and update path.
- **The manage-notices page survives a deleted cohort.** `helper::get_cohort_name()` indexed the
  options array unguarded, so a removed (or invisible) cohort made the whole listing fatal.
- **The link-click report works on MySQL/MariaDB.** `linkhistory::count_clicked_links()` selected an
  unaliased `COUNT()`, whose result column is named `count` only on PostgreSQL; it is now aliased
  `clickcount` and both consumers were updated.
- **Report Builder no longer fatals when the action columns are aggregated.** The display callbacks
  were typed `?int` and Report Builder invokes them from a `strict_types=1` file, so Average handed
  them a float and raised a TypeError. `noticeview:action` is also declared `TYPE_TEXT` now, matching
  the char column it reads — claiming `TYPE_INTEGER` let Report Builder generate
  `AVG(1.0 * action)`, a hard PostgreSQL error.
- **Report Builder text columns are escaped.** Identity, notice-title and hyperlink columns emitted
  raw database values; they now pass through `s()` or `format_string()`, as core's own entities do.
  The hand-built link cell in the acknowledged-notice table is escaped too.
- **Privacy: `local_awareness_audience_jobs` is covered.** The table holds a `userid` and was absent
  from the provider's metadata, export and all three deletion paths — which also made core's
  `core_privacy\privacy\provider_test::test_table_coverage` fail. Deletion is now shared by one
  helper so a new table cannot be wired into one path and forgotten in the others, and it purges the
  `notice_view` cache that bulk deletes leave behind.
- **Privacy: users are found by every table, not just `lastview`.** A link click or an audience
  estimate can exist with no view record, and those users came back with an empty context list — so
  export returned nothing and erasure deleted nothing while reporting success.
  `get_contexts_for_userid()` and `get_users_in_context()` now test all four tables.
- **The Mustache gate is enforced again.** `mustache-continue-on-error: true` was set on all four CI
  legs for two `form="…"` attributes on buttons that `editor/shell.mustache` already renders inside
  the form. The redundant attributes are gone and the override is removed from every job.
- **The datasource stress tests run in CI.** They were gated behind `PHPUNIT_LONGTEST`, which
  moodle-plugin-ci never defines, and were hiding three real failures. Ungating them takes the
  suite from 280 to 3289 assertions.

Regression tests were added for the file-area, cohort-marker, missing-cohort and `COUNT()`-alias
defects, each checked to fail without its fix. The two audience-task tests that printed to stdout
(and one that asserted nothing) were fixed to capture and assert the task's output.

### Added
- GitHub Actions workflows for CI and Moodle plugin release.
- Baseline repository files for quality tooling (`.gitignore`, `.stylelintrc.json`).
- Core Report Builder integration for Awareness:
	- entities for notice, acknowledgement, notice view, and hyperlink click history
	- datasources for all notices, acknowledged notices, dismissed notices, notice views, and link history
	- system report pages for acknowledged and dismissed interactions
- New capability `local/awareness:viewreports` for report access control.
- New Makefile targets to execute datasource tests in CI/local workflows:
	- `ci-awareness-datasource-tests`
	- `ci-awareness-datasource-tests-quick`

### Changed
- Rebranded documentation and test navigation paths from "Site Notice" to "Awareness".
- Expanded plugin documentation with full feature and usage guidance.
- Updated Behat administration navigation path to `Awareness > Settings`.
- Notice management report actions now route to the new system report pages.
- Action links in manage-notice table improved for accessibility (`title`, `aria-label`) and clearer visual grouping.
- Plugin metadata support range updated to Moodle 4.5-5.2 (`supported = [405, 502]`).
- CI migrated from the Catalyst reusable workflow to moodle-an-hochschulen/moodle-workflows (`moodle-plugin-ci.yml`), called once per supported Moodle branch (5.02 full PHP×DB matrix; 5.01/5.00/4.05 PostgreSQL-only).

### Fixed
- PHPUnit data provider typo in awareness tests (`allowdeltion` -> `allowdeletion`).
- CI reusable workflow input mismatch (`disable_phpcpd` removed).
- AMD JSDoc compatibility issue in `amd/src/course_search.js`.
- Frontend now passes core grunt without `disable_grunt`: BEM `__` CSS selectors renamed to hyphenated form (core `selector-class-pattern`), missing AMD JSDoc added across `audience_estimator`/`live_preview`/`notice_editor`/`role_search` (core `eslint`), and AMD bundles rebuilt with source maps.
- Brought the plugin to a fully green MAH CI across Moodle 4.5–5.2: `phpcs`/`phpdoc` compliance, alphabetical lang-string ordering (en + pt_br), the remaining core eslint rules (`promise/*`, `capitalized-comments`, `consistent-return`) and stylelint nits, plus removal of a stray `test_roles.php` debug script.
- Behat: disabled collapsible short-forms so core `collapsesections` no longer hangs on the relocated editor form; let clicks fall through the sticky action bar to the fields behind it; and made the estimator's "Calculate reach" button always available as a manual recalculate.
- Mustache lint set to non-blocking (`mustache-continue-on-error`) for the editor's intentional cross-form `form=` submit pattern that standalone HTML validation rejects.
- Compatibility fixes for Report Builder API differences across Moodle versions:
	- `system_report_factory::create()` used instead of non-existent `make()`
	- system reports rendered via `$report->output()` instead of `$OUTPUT->render($report)`
	- datasource/system report SQL params updated to generated Report Builder-compliant parameter names
- Datasource test stability fixes for typed IDs and strict callback handling.
