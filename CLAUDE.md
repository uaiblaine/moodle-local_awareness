# Claude instructions for `local_awareness`

This file is auto-loaded whenever Claude works in this plugin's directory tree.
**Fleet-wide standards live in `~/dev/CLAUDE.md`** (coding style, CI gates,
lang-string rules, the `mdl` environment, git rules) — they are not repeated
here. This file keeps only what is true for this plugin.

Plugin context: a Moodle **local** plugin ("Awareness") that shows site
announcements to users in a modal, optionally requiring an acknowledgement and
recording who acknowledged or dismissed each notice. It owns seven tables
(`local_awareness` plus `_ack`, `_lastview`, `_hlinks`, `_hlinks_his`,
`_audience_jobs`, `_slides`). Four hold user-linked rows and are exported and
erased by the privacy provider; `local_awareness` and `_slides` are declared for
their `usermodified` author stamp only and deliberately left out of the
contextlist, export and delete paths.
`tests/privacy/provider_test.php::test_every_user_id_column_is_declared` sweeps
every `userid`/`usermodified` column against `get_metadata()`, because core's
compliance test finds user columns only through foreign keys to `{user}`. It
integrates with core Report Builder (five datasources, three
system reports), the Cohort, Competency and Role subsystems, and injects itself
into every page through the `before_footer_html_generation` hook.

**One branch per Moodle version.** `main` is the Moodle 5.3 branch, the same
commit as `MOODLE_503_STABLE`; `MOODLE_502_STABLE`, `MOODLE_501_STABLE` and
`MOODLE_405_STABLE` are 5.2, 5.1 and 4.5. Each branch declares
`$plugin->supported = [N, N]` and its core's `$plugin->requires`, numbers its
versions inside that core's range (5.3 `20261005XX`, 5.2 `20260420XX`, 5.1
`20251006XX`, 4.5 `20241007XX`; the first release is the `requires` value), and
has one job in `.github/workflows/ci.yml` naming its core (the moodle-an-hochschulen
reusable workflow). `version.php`, `ci.yml` and the README's requirements line
diverge on purpose: keep each branch's values when merging or cherry-picking,
then bump that branch's counter, and check all five `$plugin->` lines afterwards.
New work lands on `main` and is backported. Releases are tags `v<moodle>-r<N>`,
the same name in `$plugin->release`, with the `git archive` zip attached to the
GitHub release; there is no moodle.org release workflow. Version 2026101303 was
the last date-numbered one: its upgrade steps were removed, `db/upgrade.php`
starts with a schema check refusing a site that never ran them, and
`CHANGELOG.md` says how a site switches. A new step goes below that check.

Checkouts, each mounted at `local/awareness`: `~/dev/moodle-local_awareness`
(`main`, on m503 and m503b), `-502` (m502, m502b), `-501` (m501) and `-405`
(m405). `<stack>` below means the stack of the checkout you are in.

## Agent orchestration budget (fleet rule, repeated here on purpose)

Section 6 of `~/dev/CLAUDE.md` (`moodle-dev/CLAUDE.fleet.md`) is the authority and says why.
This short copy reaches sessions that do not load that file: cloud sessions and checkouts
outside `~/dev`. Every subagent gets the model and effort of its role from its agent
definition, and none runs on the session model.

| Role | model | effort | agent |
|---|---|---|---|
| Mechanical sweeps, greps, renames, counts, log reading | `haiku` | `medium` | `fleet-sweeper` |
| Checklists against evidence (handoff counts, spec lines against a sweep log, lang lockstep) | `haiku` | `high` | `fleet-checker` |
| Readers, measurers, graders | `sonnet` | `medium` | `fleet-reader` |
| Refuters and verifiers of a blocking finding | `sonnet` | `high` | `fleet-verifier` |
| Well-scoped implementation (established cause, settled design, written recipe) | `sonnet` | `medium` | `fleet-fixer` |
| Non-trivial implementation (open design, several files, long tasks) | `opus` | `medium`, `high` for tier 3 | `fleet-implementer` |
| Consolidators, critics, estimators, ADR and documentation drafters | `opus` | `medium` | `fleet-synthesist` |

- Launch the `Agent` tool with `subagent_type: "fleet-*"`; the definition carries the role's
  model and effort (`mdl claude-setup` installs them). Where they are not installed, pass
  `model` and `effort`. Aliases only; never `fable`; raise an implementer to `high` for a tier-3
  change (SQL, upgrade steps, privacy, web services, authentication, capabilities, file serving),
  to `xhigh` only for a long-horizon task whose prompt says why; never `xhigh`/`max` on Sonnet or
  Haiku.
- No long command inside a subagent: `mdl ci --matrix`, `mdl mutate` and Behat run from the
  main session in a background Bash command; a subagent runs the fast gate its prompt names and
  reports the command with its counts.
- Workflows only on the user's opt-in, every `agent()` with `agentType: 'fleet-*'`, under 10
  agents. Advisor off by default.
- Check once, in proportion: the tests of what you changed once, the tier's gate once on the
  final head, no benchmark or re-run of a passing test unless asked. Checks a rule requires
  (refusal tests, mutation sweep) stay, and a tier-3 change or a bug that is hard to reproduce
  gets as much checking as it needs.
- Do what was asked; list other work worth doing at the end and leave it alone. The same defect
  at a sibling is part of the fix.
- Think independently: another agent's finding or objection is a claim to check against the
  source, not an order, and only the owner authorises a commit, a push or a merge.

## Commands

```sh
mdl ci moodle-local_awareness --matrix --behat       # main (5.3); -502, -501, -405 for the others
mdl phpunit <stack> local_awareness
mdl behat <stack> @local_awareness
mdl grunt <stack> local/awareness
```

**A backport is tested on its own branch's legs.** On three consecutive
releases the 4.05 phpcs leg failed on something the local suite and the 5.02
leg both accepted (lowercase inline comments twice, a multi-line `foreach`
once), so a change merged into `MOODLE_405_STABLE` runs the matrix of that
checkout. moodle-cs also cannot see PHP attributes on 4.05, which is why test
metadata stays in docblocks there — see below.

**Never run Behat and `mdl ci` at the same time.** Measured: the suite went from
9 to 110 minutes and produced two WebDriver session failures that were not
defects. After any `version.php` bump, run `mdl upgrade <stack> && mdl behat-init
<stack> && mdl phpunit-init <stack>`, and confirm the init *finishes* — a half-upgraded
Behat site fails every scenario on the same core locator and looks like your bug.

## Where the real documentation is

- **`docs/RECONCILIACAO-2026-08.md` is closed except REPO-10**, the missing
  release tag and released CHANGELOG section, which is a release decision for
  the owner, not a defect. It gives every one of the 198 findings in
  `docs/AUDIT-2026-08.md` a verdict against the code with current-tree evidence.
  **Read it, never the audit** — the audit is explicitly the August snapshot of
  the starting point, and treating it as an open list sends you to re-investigate
  a hundred settled findings.
- The September 2026 comment audit and its fixes (PR #74, version `2026092401`)
  closed a further 73 findings, outside those 198. Its reports are kept outside
  the repo, in `~/dev/moodle-dev/data/comment-audit/local_awareness-2026-09-23/`.
- The August audit's M12, M13, M14 and M16 are pinned in `tests/helper_test.php` by
  `test_a_refused_blocking_notice_can_still_be_acknowledged`,
  `test_a_notice_targeting_a_hidden_cohort_reaches_its_members`,
  `test_renaming_a_link_keeps_its_identity_and_its_history` and
  `test_reading_a_competency_rule_creates_no_competency_state`, for cross-referencing the
  reconciliation.
- `docs/PLANO-correcoes.md` — the four-phase plan, closed at 27/27.
- `docs/mockups/` — the approved HTML prototypes the admin surface was designed
  against, and `docs/README.md` records the design decisions that shape the markup.

## Architecture gotchas

- **The page probe is a superset of the display decision, on purpose.**
  `classes/local/page_probe.php` answers "could anything show here?" from the
  page alone, cheaply and fail-open; `helper::check_filters()` makes the real
  decision. `page_probe` **reimplements** the category/course/format logic, so a
  test passing there guards a *different copy* of the rules — `check_filters()`
  needs its own tests, which is why `tests/check_filters_test.php` exists.

- **`check_filters()` resolves the course through
  `can_access_course($course, null, '', true)`.** In tests an un-enrolled user
  gets `$course = null` and every branch returns false *for the wrong reason* —
  the negative cases pass while exercising nothing. Enrol the user.

  **`$onlyactive = true` constrains one leg of that function, not the function.**
  This note used to say it "demands an ACTIVE enrolment", and that is only true
  of the `is_enrolled($coursecontext, $USER, '', $onlyactive)` call. Execution
  continues to a **temporary guest-access** leg (`lib/accesslib.php:2070-2082`,
  identical on 4.5, 5.1 and 5.2) which walks the course's enabled enrol instances
  calling `try_guestaccess()` and returns true if any grants it. So on a course
  with guest access switched on, a **non-enrolled** user — and the guest user —
  passes, and a course-targeted notice DOES reach them. The old claim that such a
  notice never appears on the course's enrolment page holds only where guest
  access is off.

- **A named placeholder may appear only once per statement**, and the privacy
  provider's four-way `EXISTS` union is the place this bites. See the fleet file.

- **Notice content is stored as the author wrote it** — `@@PLUGINFILE@@`
  placeholders, unfiltered markup — and resolved at render by
  `helper::render_content()`. Do not filter at save time: doing so froze
  multilang notices into the author's language for every reader, baked absolute
  URLs that break when `wwwroot` changes, and wrapped the body in a full HTML
  document from `saveHTML()`. Titles go through `format_string()` at every
  output point for the same reason.

- **The body is parsed and written back only through `local\html_fragment`.** libxml holds one element
  at the top of a document: given a body with several, it put the later ones inside the first, and
  wrote none of them back when the first was an image or a rule. The class parses inside an element of the
  plugin's own, which is no HTML element, so no end tag in the body closes it.
  `html_fragment_test` saves each shape of body three times; rows saved before 2026100515 are still nested.

- **`pathmatch` is matched piece by piece, never as a regular expression**
  (`helper::reach_matches()`): the page URL is the client's, and several `%` against a long URL
  that almost matches is unbounded backtracking. Anchored at the start, `%` is any run, the end is
  anchored only without a `%`; `check_filters_test` pins the cases and runs one with the
  expression engine allowed no backtracking.

- **`title` and `pathmatch` are `PARAM_RAW`** in the persistent, and
  `html_writer::tag()` does not escape its contents. Anything emitting either
  needs `format_string()` (title, which is prose) or `s()` (pathmatch, which is
  a URL pattern).

- **The form refuses a title or a slide caption `PARAM_TEXT` would change, instead of cleaning it**
  (`notice_form::text_problem()`): a "<" joined to the next character reads as a tag there and in
  `format_string()`, so the text would lose its end without a word. Both fields are therefore
  `PARAM_RAW_TRIMMED` in the form, and `local\notice_save` cleans the captions of rows a layout
  hides, which the form does not judge.

- **The hook callback runs on essentially every page**, so its `catch` is
  `\Throwable`, not `\Exception`. An `Error` escaping there is a site-wide fatal
  recoverable only from the database, and there is no failure of this pipeline
  worth taking the site down for.

- **Guests and "Log in as" sessions are not rejected; they are given a session-only marker.**
  `helper::is_nobodys_own_session()` is the one question, asked by the three writes: an acceptance
  recorded while staff use a reader's account is consent the reader never gave (owner, 2026-12-22).
  A session limited to one course by `loginascontext` is answered for that course only
  (`course_open_to_session()`), by the display and by the file gate. It still receives the site
  notices chosen by the person's other facts (cohort, role): accepted. For guests: all guest
  sessions share one user id, so writing shared rows for them let the first
  guest's dismissal suppress the notice for every later guest and corrupted the
  acknowledgement report. `dismiss_notice`, `acknowledge_notice` and `track_link`
  each handle this; do not "simplify" them into a blanket `isguestuser()` reject
  without deciding what guests should see.

- **How insistent a notice is has ONE source of truth, and it is derived.**
  `awareness::get_insistence()` maps the two stored columns (`reqack`,
  `outsideclick`) to Informational / Blocking / Acknowledge; the form, the web
  service payload, `must_reshow()`, the manage-list chips and the report column
  all read the level rather than the columns. Force logout was retired in phase
  23 — the column survives for history and its report column is deprecated, but
  nothing reads it at runtime, and there is no `require_logout()` and no
  `is_siteadmin()` exemption anywhere in this plugin any more. Callers ask
  `>= INSISTENCE_BLOCKING`, never `=== `, so a level added above Acknowledge
  does not silently fall out of those tests. `helper::acknowledge_notice()` records nothing below
  Blocking, as `dismiss_notice()` writes no compliance row there: a default notice is Informational
  (`outsideclick` defaults to 1), so a test that acknowledges sets `reqack` or `outsideclick => 0`. The Behat generator maps an
  `insistence` column through the same `awareness::INSISTENCE_*` constants: only
  the file's top level runs before `config.php`, and a step body runs after it,
  so the classes autoload there. Only the two `>=` comparisons are repeated
  beside `helper::sanitise_data()`, which is private. The slide step likewise
  uses `slide::FILEAREA`.

- **Every authoring action that SAVES a notice expires every acceptance on it.**
  `core\persistent::update()` is final and stamps `timemodified` unconditionally,
  and that column is what both `must_reshow()` and `acceptance_is_current()`
  judge a recorded interaction against. So `reset_notice()` — whose entire body
  is a no-op save — and `enable_notice()`/`disable_notice()` all supersede
  recorded consent. Re-displaying on re-enable was always deliberate; expiring
  consent arrived with the acceptance predicate, which reads the same column.
  The rows are never deleted, so the reports still show them; what changes is
  whether they count as current. `tests/consent_expiry_test.php` pins it with an
  untouched control. Anything that gates ACCESS on acceptance inherits this: a
  thing opened by acceptance closes again the next time an admin toggles the
  notice's visibility.

- **Every rule withholds a notice whose referent it cannot resolve, `reqcourse` included.** A
  deleted required course used to show its notice to everyone for ever, on the display path, the
  write-path gate and the estimator, whose `NOT EXISTS` over `{course_completions}` went vacuously
  true because deletion purges those rows. All three now fail closed, and there is deliberately no
  `course_deleted` observer clearing the field: clearing it widens the audience, and an observer
  can be missed where the consumers cannot. The editor does not show the dead course, and refuses the
  next save until the author ticks its removal (next entry). `tests/reqcourse_missing_course_test.php` pins the three beside a
  live control; keep them in step. The theme rule does too: `check_filters()` returns false when
  `current_theme_name()` throws (a course in a missing category under category themes, or a page
  with no context), pinned by `check_filters_test::test_an_unresolvable_theme_withholds_a_theme_notice`.
  `get_notices` validates its context first, so an ordinary request never lands there, and
  `page_probe` still admits on uncertainty, so it stays a superset.

- **A stored audience value the editor cannot offer is never lost by a save, and never kept silently.**
  An empty rule is the widest one, and a form posts only what it could show, so an author who cannot
  list the notice's cohort used to open it to everybody by editing the title. `local\unoffered_values`
  owns the rule: `refusals()` compares the row read at save time with what `author_scope::offered()`
  says the editor shows this author, and is asked by `notice_form::extra_validation()` (message on
  the field) and `helper::update_notice()` (under a lock for the notice, after re-reading the row).
  The way out is the `removeunoffered_<field>` checkbox beside the field, rendered only while there
  is such a value; it counts only for the values the server finds unavailable, and its presence in a
  post, ticked or not, tells the save the form did not show everything: when the value is offered by
  then, the save is refused until the notice is opened again. Nothing it prints says which value,
  how many, or whether hidden or deleted. `offered()` is what the form SHOWS, not what `apply()`
  accepts. The ajax pickers print an option they do not know as a bare id, so `get_default_data()`
  leaves such values out. A field added to `author_scope::RULES` that names something goes into
  `unoffered_values::FIELDS`, `offered()`, the form's `field_label()`, `$foreignfields` and a
  `define_removal()` call; `tests/unoffered_values_test.php` enumerates the table. The scope's
  silence about a cohort POSTED outside it is another rule and stands. Switching, resetting and
  deleting do not rewrite the rule and ask nothing.

- **Every author write on a stored notice runs in `helper::under_notice_lock()`**: save, enable,
  disable, reset and delete. It re-reads the row into the object the write uses, because a persistent
  writes every column, and asks `require_group_reach()` on what it read. A reader's answers have a lock
  of their own, per reader and notice (`under_reader_lock()`): `_ack` has no unique index.
  `notice_audience::record()` takes the notice's lock (`helper::lock_notice()`) to store a count, so
  `refresh()` is never called with it held: a lock is not taken twice by one request.
  `notice_writes_lock_test` pins the first, `notice_external_test` the second.

- **A notice is whole at every moment of its save** (`local\notice_save`): what is new is added first,
  PARKED (files with a sort order below zero, slides under the NEGATIVE of the notice's id); then links,
  slides, the row and which files are parked change in one transaction, with no file content in it; then
  what is parked goes. Parked means stored and nobody's: every reader of the `content` and `bgimage` areas
  asks `notice_save::is_the_notices()`, and an editor opens them through `notice_save::open_area()`, never
  `file_prepare_draft_area()`, or what a killed save left comes back. An update never switches the notice
  off: another author's editor would show "No" and save it, and a reader's answer would be refused. A
  slide whose picture changes is a new slide, because the picture is filed under its id. A picture
  uploaded again under its name is replaced right after the rows, in place; that is the one moment that
  mixes the two. A creation is inserted switched off and with its lock already held. What an area takes
  is asked of `accepted_files()`, before anything is stored. A new part of a notice is placed in one of
  the three steps. `notice_save_test` stops and kills a save at each write.

- **A save is tested with data the editor's form made**, through `tests/fixtures/editor_submission.php`
  (open, change, post), never with an object put together by hand: `get_data()` adds `id = 0` on a
  create, and with every suite building its own data no creation worked in the editor and all were green.
  It posts what a browser does: `hideIf()` disables what it hides, so a hidden field is NOT posted, and
  `get_data()` answers with its default. A save therefore reads nothing of a field its layout hides:
  the slides outside the carousel and the background where the layout has none stay as stored. The one
  thing it does read there is `slide_removed`, the ids of the rows the author deleted before leaving the
  carousel (`notice_form::carry_removed_slides()`): they pick among the notice's own slides only.
  `notice_save_test::test_the_page_creates_and_updates_a_notice` runs the page itself.

- **A repeated element gets no `'default'` when its value is stored**: core keeps that default under the
  literal name (`slide_media[1]`) and reads it before the array `get_default_data()` gives, so the stored
  value never opens. A stored video opened as an image, and pressing Save took its link.

- **A deletion runs the other way** (`helper::purge_notice()`): the notice is withdrawn first, which is
  logged as a disable, and its row goes last, because everything else is found through it
  (`interrupted_deletion_test`). A course deletion takes each notice's lock; one it cannot delete does not
  keep the course, and is logged as `awareness_left_behind`, in the system context, where an
  administrator reads the log: `debugging()` says nothing on a production site.

- **`core\persistent` never checks a length**, so a text longer than its column is a database error in
  the middle of a save. `local\text_limit` reads the limits from the columns; the form asks it for the
  message and `helper::make_storable()` asks it before the first write, both on the text as it is
  stored: core's persistent form hands `extra_validation()` the content without its draft area, which is
  read from the request. A new char column of the notice is judged
  by both without a change; one of another table is not, and is added to both.

- **The cached list of live notices is dropped by whoever read it while a notice was being written.**
  `awareness::purge_caches()` changes a `stamp` before it deletes `records`; `get_enabled_notices()`
  compares the stamp after its own `set()`. The list has no TTL, so without this an old list set after
  the write stayed until the next one (`cache_reuse_test`).

- **A category rule means the category itself, not its subcategories** (owner, 2026-12-22: state it,
  do not change the reach). `helper::category_paths()` gives the full path every surface shows.

- **An H5P package in a notice is NOT guarded by the notice, and that is the accepted behaviour**
  (owner, 2026-12-22, the decision `local_page` records as its SEC-01). `/h5p/embed.php` reads the
  package through `\core_h5p\api::get_content_from_pluginfile_url()`, which for a file in the system
  context asks only for a login that is not a guest's and never calls `local_awareness_pluginfile()`.
  The README section "H5P packages in a notice" and `notice:content_help` tell administrators and
  authors; keep them in step. Closing it means refusing `.h5p` in the editor and on save.

- **`getModal()` IS the `.modal-dialog` element**, so a search for that class inside it finds nothing;
  the author's width did nothing for that reason. The module hands the width to the stylesheet
  (`--local-awareness-width`), which applies it from 576px up only. `modal_contract_test` pins it.

- **Boost stretches every dialogue of a course page under 576px** (`.path-course-view
  .modal-dialog.modal-lg` and `.path-course-view .modal-content`, for its activity chooser), and the
  plugin's sheet is compiled before it, so `styles.css` answers with one class more than each and says
  the edge placements' margins again there. A placement or a layout whose phone margin or height
  changes is changed in both places. `modal_contract_test` pins it. Below 576px every notice has a
  width of its own in the sheet, two classes strong: without one an automatic margin is nothing there,
  and a corner touches the far edge. A layout with its own width sets it below that block. The previews run on admin pages,
  which core does not stretch: check a layout on a course page.

- **The notice list's filters give each request a table element of its own.** Core's
  `core_table/dynamic` replaces the element a request was sent for, so `manage_list.js` puts a copy in
  place before each request and an older answer lands on an element no longer in the page.
  `async_contract_test` pins it.

- **`filter_role_context` is a MODIFIER of `filter_role`**, not a rule of its
  own: it is absent from both `estimator::AUDIENCE_FIELDS` and `CONTEXT_FIELDS`,
  and never reaches `rule_describer::describe()`. The six keys `describe()`
  handles are exactly the six `audience:rule:*` strings carrying a `{$a}`;
  `ruleLabel()` in the JS discards `display` when the label has no placeholder.
  This has been mis-filed as a defect once — it is not one.

- **Never relocate moodleform rows with JavaScript.** The editor did this once,
  hiding the source form with the clip technique, which is the technique that
  deliberately keeps content available to assistive technology: two fields were
  focusable and announced while painted nowhere. Let the form declare its own
  `header` sections and style the fieldsets.

- **`author_scope` is the boundary for every audience and context field; nothing else is.**
  The form's three ajax autocompletes are not validated by core, a non-ajax select skips its
  allowlist when its option list is empty, and `sanitise_data()` cannot see any `filter_*` key —
  they are folded into the `filtervalues` JSON before it runs. Both write paths, the
  `estimate_audience` web service and `notice_form::extra_validation()` call the scope, in that
  shape, and existence checks stay OUT of `estimator::normalise()`, which is a pure shape-and-hash
  function unit-tested with literal ids. `helper::require_author($scope, $verb)` is where every
  plugin capability is checked — every page, verb, web service and report passes through it — the
  pages and web services with the scope of their request, every verb that acts ON a notice with
  `author_scope::of($notice)`, the notice's own scope read from its `courseid`. The one check made
  elsewhere is the site list's `admin_externalpage` in `settings.php`, which core makes before
  `managenotice.php` or `editnotice.php` runs in site mode: it names `local/awareness:manage` and
  `local/awareness:viewreports`, and `check_access()` admits either, so a reports-only user opens
  the list and `editnotice.php`, which shares the page for its navigation, still refuses them
  through `require_author($scope, 'manage')`. `local/awareness:managecourse` and
  `viewreportscourse` are declared with no archetype; an administrator grants them in the course.
  `helper::resolve_notice()` is how a page turns an id into a notice; it fails closed, because the
  editor's create-or-update branch once keyed on "not found". Ownership is pinned on every write
  path and never read from the submission; a course whose row is gone makes
  `author_scope::exists()` false, and `require_author()` asks that before it resolves a context, so
  an orphan is refused to course authors, not fatal, not promoted to the site, and still reached by
  the site capability at the system context. `group_scope::groupmode()` reads a missing course as
  `NOGROUPS`, so an orphan aimed at groups confines nobody, and `render_notice` validates the
  system context for it; `tests/local/group_scope_orphan_test.php` pins both. `editnotice.php`
  builds `notice_form` only for `create` and `edit`, and refuses both for an orphan with a redirect
  to the site list (`notification:orphannotice`): its forced course filter matches no page, and the
  course-scoped form and save read a context and groups the course no longer has (`group_scope`
  reaches `groups_get_all_groups()`, which calls `context_course::instance()`). The list's other
  actions (delete, disable, enable, reset, recalculate) need no form and work on an orphan, and an
  orphan's URLs carry no `courseid`, and the list offers an orphan no Edit
  (`all_notices::is_orphan()`). A saved link naming a deleted course is gated on the URL's missing
  scope before any notice is resolved: whoever holds the site capability for the page's verb (either
  verb for `managenotice.php`, manage for `editnotice.php`) is redirected to the site list with
  `notification:coursenotfound`, and anyone else gets core's `invalidcourseid`;
  `tests/deleted_course_link_test.php` pins it.
  `tests/editnotice_orphan_test.php` pins it. `helper::may_serve_files_of()` is the file gate:
  author bypass in the notice's scope, then the delivery switch, then, for a notice that has ended,
  a delivery to this session, then course access for a course notice, then the audience.
  Course deletion purges through the `before_course_deleted` hook —
  the `course_deleted` event fires after the course and its context are gone — via
  `helper::purge_notice()`, which is not a verb and asks nothing; `delete_notice()` is the verb.
  **The course editor** (phase 31) is where a course scope becomes reachable: the navigation
  callback (guarded for the site course, which core hands it on front-page activity pages), the
  two pages in course mode with `author_scope::for_request()` turning the URL into a scope — the
  URL's scope gated BEFORE the notice is resolved, the notice's scope winning after — the manage
  table reading its scope from the filterset (absent filterset → the site), the form reading its
  scope from customdata (absent → the site) and rendering only what the scope admits, and the six
  editor web services (`check_collision`, `estimate_audience`, `get_estimate`, `preview_notice`,
  `search_courses`, `search_roles`) taking `courseid`, gating on it and answering inside it. Their
  JavaScript reads the scope through one module, `local_awareness/editor_scope` (`courseId()`),
  from the `data-courseid` that `editor_page` renders on `[data-region="local-awareness-editor"]` from the scope
  the page resolved; no editor module reads it from the URL, where a course notice opened without
  `?courseid=` would read as the site. `tests/local/editor_js_contract_test.php` pins it. The
  per-rule chips are withheld at the READ for a course scope, because jobs are shared by criteria
  hash across scopes; a rival outside the scope is described, never named. A course-notice role
  needs an active enrolment or `moodle/course:view` beside `managecourse`, and
  `helper::require_author()` itself asks it whenever the capability is not held at the system
  level: a suspended or ended enrolment keeps its role assignment, and core's report web services
  and `download.php` ask only `can_view()`. A hidden course also asks
  `moodle/course:viewhiddencourses` (`helper::may_enter_course()`), as `require_login()` does
  before it looks at the enrolment. Tests granting a course role must enrol the user
  (`enrol_user(..., 0)`, no extra role); `course_place_test` pins the suspended, ended, hidden
  and category-manager cases. A save joins an editor's draft audience job only when the job's `userid`
  is the saver's (`notice_audience::refresh()`): the hash names no author or scope, and the job's
  user is who is told the result.

- **The dialogue's layout, position and entrance are `local-awareness-*` classes with hand-written CSS, and
  nothing in it may be a Bootstrap 5 utility.** The dialogue is injected on every page by the hook,
  and a backport of its markup lands on the 4.5 branch, where `modal-fullscreen`, `rounded-3`,
  `sticky-bottom`, `visually-hidden` and `fw-bold` resolve to nothing on any page. Specificity is
  rarely the problem: `.local-awareness-notice.local-awareness-x` (0,2,0) beats core's layout rules on `.modal-dialog`, and
  Bootstrap's `.modal.fade .modal-dialog` and `.modal.show .modal-dialog` (0,3,0) set only the
  transform and transition, which the plugin does not fight. What cannot be beaten is a utility,
  generated with `!important`, so the template carries no `bg-*`, and its one border utility is
  `border-0` on `.modal-content`, which both branches define; an edge the plugin wants is drawn
  some other way (the banner's brand edge). The keyboard focus ring is
  `.local-awareness-notice .modal-content button:focus-visible` (and `input`), (0,3,1), a 3px outline in
  `var(--la-focus)` (the brand's emphasis colour, light in the dark palette; the carousel's dark well
  sets it back to the brand): core's `button.btn-close:focus` and `input[type="checkbox"]:focus` zero the
  outline at (0,2,1) and come later in the compiled sheet, so a two-class selector ties and loses.
  `motion_contract_test::test_the_dialogue_keeps_a_visible_focus_ring` checks the specificity and
  refuses any `outline: 0` or `outline: none` in a dialogue focus rule. The vocabularies live on the persistent (`awareness::TEMPLATES`, `POSITIONS`,
  `ANIMATIONS`, `positions_for()`, `accepts_acknowledgement()`) and its `choices` gate is the one
  server-side check — the PARAM types only constrain the character set. `notice_form.js` and
  `modal_notice.js` carry hand copies of the corners and the sized/compact layouts;
  `tests/local/motion_contract_test.php` pins them against the persistent.

- **A layout is three lists on the persistent, and the JavaScript copies them by hand.**
  `insistence_levels_for()` says which levels a layout can honour (banner and image: Informational
  only — a close and nothing else; card and minimal: no acknowledgement box), `positions_for()`
  which positions (banner: the two edges, `POSITIONS_STRIP`), `COMPACT` which layouts drop
  `modal-lg` and ignore the author's size, `BAND` which paint the image in the media band rather
  than as a cover. `notice_form.js` mirrors the ceilings and the strip, `modal_notice.js` the
  compact and band lists, and `motion_contract_test` pins every mirror against the persistent — a
  layout added to `TEMPLATES` without a decision in each fails there, not in front of a reader.
  A layout whose header `styles.css` takes out of the flow, over the picture, is also in the module's
  `PICTURED` (hero, image): with no picture, or one that does not load, `losePicture()` makes the
  dialogue wear `classic`, so the class on the dialogue is what is drawn, not always what is stored.
  The image layout is the picture alone: the text is optional and offscreen (the picture's
  description), the title is its alt, the footer is `position: absolute; visibility: hidden` —
  never `display: none`, which the footer's own `d-flex` beats with `!important` — and the
  header's close floats outside the corner. The same trap holds for every utility the template
  wears (`rounded` was dropped from it for this reason, `px-4 py-3 pb-4` remain): a plugin rule
  setting a property a utility owns is dead, and `motion_contract_test` refuses one: every class on
  an addressed element of `modal_notice.mustache` must appear in its `$owners` map with the
  properties it owns, so a utility added to the template without an entry fails there. The banner
  flattens its header with `display: contents`, never `display: none`, because the header holds the
  dialogue's name and the close button.

- **The queue reuses one dialogue, and core's `show()` returns early on a visible one.** So nothing
  core emits fires for the second notice onward: the entrance is `setAnimation()` after every
  `show()` (reflow trick, class dropped on `animationend`), `modal-lg` is toggled by `setTemplate()`
  because the template bakes it in and `configure({large: true})` is a no-op against it, and a
  notice of another shape is carried by that replayed entrance — `modal.hide()` stays in the one
  place `async_contract_test` pins, when the queue is empty. `ModalNotice.prototype.hide`
  stops media — core's only toggles classes — and `destroy` takes off the namespaced document
  keydown listener each dialogue registers. `setMedia()` fills the band through
  `Templates.replaceNodeContents()`, which already announces the new nodes to the filters; that
  announcement is what makes `media_videojs/loader` — on every page — initialise a player it did
  not render, and announcing twice initialises twice.

- **Slides are rows, read before `sanitise_data()` runs.** `helper::sanitise_data()` keeps only the
  notice's own columns, so the repeated `slide_*` arrays are lifted out first by `slide_rows()` and
  saved by `local\notice_save`, keyed by the hidden `slide_id`. A repeated file picker's draft id
  is read from `$data->slide_image[$i]`, never through `file_get_submitted_draft_itemid()`, which
  cannot address a repeated element and returns false with a developer warning. A slide's image is
  keyed by the **slide** id in filearea `slidemedia`; `lib.php` resolves the slide to its notice
  before the audience gate, and `slide::delete_for_notice()` takes the files while the rows still
  say which ids exist.

- **Every rule the layout imposes lives in `extra_validation()`.** `\core\form\persistent::validation()`
  is `final`; `hideIf` hides a field without stopping its value; a client rule never posts the form.
  `apply_layout_rules()` on the save path sets what a hidden field would have carried (centre for
  fullscreen, no link outside the video layout). `set_optional_section_state()` is default-aware:
  the appearance columns are never empty, so "holds a value" means "differs from the default", or
  the section opens on every edit.

- **Three services hand a notice to the dialogue, and one class builds all three.**
  `local\notice_payload::structure()` declares the shape for `get_notices`, `preview_notice` (the
  editor's) and `render_notice` (the manage list's); `build()` fills it for `get_notices` and
  `render_notice`, while `preview_notice` builds its own payload from the author's draft areas. A
  field added to `build()` without `structure()` is stripped by `clean_returnvalue()` in silence, and
  `tests/external/notice_external_test.php` pins the exact key set. `render_notice` builds a course
  notice with the body cleaned for a viewer holding either plugin capability at the system level
  (`helper::preview_needs_cleaning()`): the site list shows them every course's drafts, and a
  course author's `RISK_XSS` is granted for the course. The editor's preview asks the same question of
  its scope (`preview_in_needs_cleaning()`), because a site manager opens a course author's stored
  body there; a course author's own preview stays unclean. The video link is wrapped in a
  real anchor before `format_text()` — the multimedia filter embeds nothing from a bare URL — and the
  captions are `PARAM_RAW` on the way out, escaped once by the template's double stash.

- **Core puts a grouped radio INSIDE its label, and `.d-flex` is `!important`.**
  `element-radio-inline.mustache` (4.5 and 5.2 alike) renders `<label><input type="radio"> label</label>`,
  so a rule written `input:checked + label` matches nothing; the layout picker's states read
  `input:checked + .local-awareness-layout-option`, the sibling the radio actually has, and a position label is
  found with `label:has(input...)`, which core's own Boost stylesheet uses on both branches. The
  group wraps its children in a `fieldset` before the `.d-flex`, whose `display: flex !important` no
  plugin rule can beat: the position grid is flex geometry (fixed cells, a container three cells
  wide, margins on the centre cell, radios emitted in reading order by `notice_form::POSITION_GRID`),
  never `display: grid` on that element. `tests/form/picker_render_test.php` pins the markup;
  `motion_contract_test` pins the selectors and refuses `display` on any Bootstrap display utility.

- **Groups are a course rule, decided by core's own group rules, and reach is a gate of its own.**
  `local\group_scope` lifts `groups_get_activity_allowed_groups()` to the course (separate mode
  without `moodle/site:accessallgroups` → the author's own participation groups; anything else →
  every one of them). **The group MODE does not gate the picker** — it governs how activities
  separate participants, and a course can hold hundreds of groups at `NOGROUPS`, which is how core
  ships it; gating on it hid the field on every real course on the dev site. What gates the picker
  is having a group to offer. The scope table RESTRICTS `filter_groups` in a
  course and FORBIDS it at the site. Delivery is MEMBERSHIP, not visibility — `helper::user_group_ids()`
  reads `groups_get_user_groups(..., includehidden: true)`, because `groups_get_all_groups()` filters
  by what the CURRENT user may see and would drop a member of a hidden group. Reach is enforced in
  six places that must stay in step: `resolve_notice_as_author()` (pages), `require_group_reach()`
  (the five action methods), the pluginfile author branch, `all_notices::unreachable_notices_sql()`
  (the list), `render_notice` (the list's preview) and the `can_view()` of both system reports,
  which core's report web services build from client parameters and ask nothing else.
  `tests/group_audience_test.php` pins all six. The list finds its candidates with a LIKE on the
  JSON key, joined in the same query to courses in separate groups mode with their contexts
  preloaded; a viewer holding `moodle/site:accessallgroups` in the course is admitted without a
  `group_scope` being built, and only a confined viewer reaches `admits()`
  (`tests/table/all_notices_group_reach_test.php`). The exclusion applies with or without a
  filterset. `render_notice` answers every refusal, reach included, with the
  `notification:noticedoesnotexist` the pages give, and gates BEFORE `validate_context()`, whose
  login check on another course's context would otherwise refuse differently and say the id
  exists.
  The list's group line names a group of visibility other than "everyone" only to a viewer
  `groups_get_all_groups()` returns it to (`all_notices_test` pins it); the reports name no group.
  **Reading and writing are two gates.** `admits()` / `helper::may_reach_groups()` answer who may
  READ (the list, the preview, the reports, the file gate's author branch) and admit a notice for
  the whole course; `may_write()` / `helper::may_write_groups()` answer who may CHANGE it and refuse
  a confined author a notice naming no live group, because the whole course holds the groups they
  are kept from. The writes are `require_group_reach()` (the five action methods),
  `resolve_notice_as_author()` for the manage verb (the editor page) and the list's row actions; a
  save asks `author_scope::addresses_unreachable_groups()` beside `apply()` (both write paths and
  `notice_form::extra_validation()`, which renders the picker for every confined author so the
  refusal has a field), and so do the two estimate services, `estimate_audience` before it makes a
  job and `get_estimate` before it reads one: the whole course less the author's own group is a
  count of the others. Separation also cuts the PEOPLE: the three system reports add
  `group_scope::members_only_sql()` on the row's `userid`, so a confined reader sees only members
  of their groups, whatever notice the row is for. `separate_groups_confinement_test` pins all of it.
  `narrow()` and `admits()` answer DIFFERENT questions — what may be SAVED, and who may REACH what
  is saved — and only the second is about separation: a deleted group, a non-participation group, a
  deleted course and the site scope confine nobody, or deleting a group would hide the notices naming
  it from everyone including the administrator who has to fix them.

- **A course notice's page reach is the scope's, not the author's.** `pathmatch` is FORCED to
  `author_scope::COURSE_PATHMATCH` (`/course/view.php%` — the wildcard because the reader's page
  arrives as path plus query) in a course and LEAVE at the site, and the course form renders no
  display-restrictions section at all. Three consumers had to learn it: `apply_author_scope()` now
  writes `pathmatch` back onto the record beside `cohorts` and `reqcourse` (it never had to before,
  because no scope wrote it, and the first save stored null); `check_collision` and `editnotice.php`
  ask the scope for the reach they compare, or a course author compares the empty pattern, which
  overlaps everything; and `collision_warning.js` renders into `#fitem_id_scope_line` where the
  page-reach field is absent. The forced reach is not part of the audience question either:
  `external\estimate_audience` unsets `pathmatch` under a course scope, and
  `notice_audience::criteria_for()` leaves it out of a course notice's criteria, so the two hash
  alike and a save joins the editor's job in flight rather than queueing a second estimate
  (`audience_notice_audience_test` pins both scopes; the date-numbered upgrade step 2026092401,
  since removed, re-stamped the counts stored before). `get_estimate` returns the context rules in every scope; under a course scope
  they come out empty because neither criteria set carries `pathmatch` and the scope forbids
  `filter_theme`. The per-rule breakdown is what it withholds there. The successor once intended
  for the forced pattern is a page-type choice shaped like a block's ("any course page", "the
  course's main page") with `COURSE_PATHMATCH` as its first member; that decision belongs in
  `docs/SCOPE-VALIDATOR-FEASIBILITY.md`.

- **Notice events are logged in the notice's own context.** `helper::event_context()` gives the
  course context for a course notice, and the system context for a site notice or an orphan whose
  course row is gone; a deletion during course deletion still has its context, because the purge
  runs from `before_course_deleted`. The nine notice event classes add `?courseid=` to `get_url()`
  in a course context. `awareness_audience_estimated` stays in the system context: it describes a
  job shared across scopes by criteria hash, not a notice. Pinned by
  `events_test::test_a_course_notice_logs_every_event_in_its_course`.

- **A role held in a course counts only with an active enrolment in that course.**
  `local\role_scope::sql()` adds it for the course branch and for the course-level rows of the
  "any context" branch (`active_enrolment_sql()`, the test of core's `get_enrolled_join()` with
  `$onlyactive`, the front page exempt because nobody has an enrolment row there), so the display
  rule, the gate of the writes and files, and the estimate change together. A role given in a
  course to someone not enrolled in it does not count; roles at the system or in a category are
  unaffected, and so are assignments in an activity under role context "All".
  `role_filter_test` pins the suspended, ended, not started and disabled-method cases beside
  their controls, and `audience_estimator_test` that the count agrees. The upgrade step that
  came with the rule (2026100505 on `main`; its own number on each branch) clears `audiencehash`
  on notices with a role rule, so a count stored under the old rule reads as out of date.

- **Core's implicit roles count where core holds them.** The default user role counts for role
  context "All" (0) and System; the front page role for "All" only, because core holds it in the
  site course's context and a course-level rule never means the site course; the guest holds
  neither. `helper::user_matches_role_filter()` and `estimator::predicate()` must stay in step;
  `role_filter_test::test_front_page_role_follows_core` and
  `audience_estimator_test::test_the_front_page_role_counts_in_any_context_only` pin them. The Role
  context field's help (`filter_role_context_help`, en and pt_br) states the same rule for authors;
  change it with the code. `notice_form_test::test_every_field_with_a_help_string_has_its_help_button`
  reads both `notice:<field>_help` and `<field>_help` keys and asserts `filter_role_context` is among
  the fields it examined.

- **A cohort name has two spellings, and the helper hands out the raw one.**
  `helper::built_cohorts_options()` and `get_cohort_name()` return names as stored, for callers
  that format for their own sink; the manage list formats them unescaped in the system context,
  because its lines are double stashes and the option list carries no cohort context. The notice
  form takes `helper::cohort_menu_options()` through `author_scope::cohort_options()`: escaped, in
  each cohort's own context, because `element-autocomplete.mustache` prints options through a
  triple stash. Both lists come from one `listable_cohorts()`, so `allowed_cohorts()` validates
  exactly what the menu offers. In the manage list only the title's triple stash takes the escaped
  `format_string()`; the tooltip, the course chip, the group and cohort lines and the conflict
  explanation take `local\plaintext::format()`. `tests/table/all_notices_rendering_test.php` and
  `author_scope_test` pin both directions with a bare `&`. The same split holds for rivals in a
  collision warning: `collision::formatted_titles($clashes, $scope, $escape)` is the one place
  they are redacted and spelt, escaped for a notification message (`editnotice.php`), plain and
  stripped for `check_collision`'s PARAM_TEXT; `clash_titles_for()` and `visible_title()` stay raw.

- **The list's report links go straight to the report pages.** They are offered per row when the
  notice is Blocking or above and `helper::require_author(author_scope::of($notice), 'viewreports')`
  holds, whatever the viewer may do to the notice; the report pages gate on that verb themselves
  (`resolve_notice_as_author()` plus each report's `can_view()`). `editnotice.php` no longer has
  report actions: it demands the manage verb before its switch, which is what sent reports-only
  viewers to a permission error. The empty list offers "Create" only when the manage verb holds,
  as `manage_page` does for its own button.

- **An action code in a report column must decide what Sum and Average print.** `noticeview:action`
  is `TYPE_TEXT`, which keeps the two off it. `acknowledgement:action` stays `TYPE_INTEGER`, and its
  formatter `acknowledgement::format_action()` prints the number under Sum (the count of
  acknowledgements) and Average (the acknowledged share) and the action's name otherwise. The
  aggregation's name is the callback's fourth argument on both branches. The formatter reads the raw
  aggregate from `$row->action`, not `$value`, because 4.5's `column::format_value()` casts `$value`
  to the column type before the callbacks run, so an Average of 0.5 arrives as 0. Disabling the two
  aggregations would not have fixed saved reports: core's `datasource::get_active_columns()` applies
  a stored aggregation without consulting `get_disabled_aggregation()`, which only the editor's menu
  reads. `test_sum_and_average_of_the_action_are_numbers` in both `acknowledged_notices_test` and
  `dismissed_notices_test` pins it through real reports, and
  `acknowledged_notices_test::test_a_fractional_average_is_not_read_as_an_action` calls the
  formatter with the arguments 4.5 passes.

- **Notices of two courses never compete.** `collision::may_meet()` is the one pair rule behind
  `clashes_for()`, `clash_titles_for()` and `clashing_ids()`: every course notice carries the same
  forced reach and shows only in its own course, so the patterns alone paired them all and told
  each author how many repeating notices the other courses hold. The only rival outside a course
  scope is a site notice, described as one. `check_collision` passes the `noticeid` on only for a
  notice of the request's scope the caller may write (`edited_notice_id()`): the id takes a notice
  out of its own rivals, and for any other notice the missing line would confirm the id.

- **Competing notices are enabled repeaters that have not ended.** `collision::enabled_repeating_notices()`
  applies only the upper bound of the window (`window::open_prefilter_sql()`), so a notice scheduled
  for later still competes and an ended one does not. `clash_titles_for()` badges a listed notice
  only when it is itself in that set, the one `clashing_ids()` walks. The edited notice's own end
  counts too: `clashes_for()` takes it (`$timeend`, 0 for none) and returns nothing once
  `window::has_ended()` holds, the same half-open test the rivals get. The editor sends `perpetual`
  and the end date selector's parts as `timeend` {year, month, day, hour, minute}, not a timestamp,
  because only the server knows the author's timezone and calendar; `check_collision::selector_time()`
  converts them as `MoodleQuickForm_date_time_selector::exportValue()` does (calendar
  `convert_to_gregorian()`, then `make_timestamp(..., 99)`), and ignores them for a perpetual notice,
  as `editnotice.php` does. Both parameters are optional, so an older client gets the old answer.
  `collision_warning.js` re-checks on `change` of the perpetual select and of every end-date part.
  `editor_js_contract_test::test_the_collision_warning_sends_the_notice_window` pins the request keys
  against `execute_parameters()`, the field ids against the rendered site and course forms, and the
  build against the source; `collision_external_test::test_the_end_is_read_in_the_authors_timezone`
  pins the conversion. A disabled notice is still warned about, because it can be enabled from the
  list without passing through the editor. The warning after a save asks
  `collision::clashes_for_save()`, which takes the reach through the scope and the submitted end
  (already zeroed for a perpetual notice), so it agrees with the editor's;
  `collision_test::test_the_save_warning_judges_the_submitted_end_and_the_scope_reach` pins it.

- **`notice_audience::refresh()` has a fourth outcome, `STATE_ERROR`.**
  `task\estimate_audience::resolve()` swallows every failure into the job, so `resolve_inline()`
  reads the job's status to tell a stored count from nothing stored. `state_of()` never returns it.
  `editnotice.php` reports it as an error on recalculate and as a warning after a save. No real
  notice makes the estimate throw (a stored notice's criteria pass through `estimator::normalise()`),
  so `task\estimate_audience::resolve()` takes the estimator from core's container,
  `\core\di::get(estimator::class)`, and a test substitutes one that throws with
  `\core\di::set(estimator::class, $stub)`; core resets the container after every test on 4.5 and
  5.2. `resolve()` is the one body behind the adhoc task, `resolve_inline()` and the
  `estimate_audience` web service.
  `audience_notice_audience_test::test_refresh_reports_a_failed_inline_estimate_as_an_error` pins
  `STATE_ERROR` and `STATE_CURRENT` through `refresh()`, and
  `task\estimate_audience_test::test_a_failed_queued_estimate_is_recorded_and_not_announced` the
  queued path (job in error, no count stored, no message). The estimator must stay stateless, because
  the container hands out one shared instance.

- **The `audience_estimate_ready` message provider names no capability, on purpose.** A provider
  takes one capability, and `message_send()` refuses any recipient for whom
  `message_get_providers_for_user()` does not list the provider; with `local/awareness:manage`
  every course author's message was dropped. The side effect is that every user sees the provider
  in their notification preferences. The message links a course notice to its course's list.

- **The editor's buttons are added last.** `notice_form::define_buttons()` runs after
  `define_behaviour()` in both scopes: core wraps the sticky footer around the group where it is
  added, so the call order is the DOM and tab order. `closeHeaderBefore('buttonar')` keeps the
  footer out of the last section's collapsible container.
  `notice_form_test::test_the_buttons_come_after_every_field` pins it.

- **The reader's dialogue tracks `a[data-linkid]` only.** `local\notice_save` tags the
  anchors of the stored content at save time; anchors made at render time (a media fallback link,
  filter output) carry no id, and `local_awareness_tracklink` refuses a click without one, which
  showed the reader an error. Repeat clicks are not throttled: each click is one row of the link
  history report source, and every throttle considered merged genuine clicks.
  A link is recognised by `content_links::same_address()`, in PHP: the parser percent-encodes an address
  when it writes the text back (accents, spaces, `[ ] { } | $ \`), so the row holds the author's
  spelling and the text another one. Never look a link up by its address in SQL. `link_identity_test`.
  `modal_notice.js` routes the backdrop and Escape exits through `pressClose()`, which clicks only
  the first of the three `data-action="close"` buttons; a `trigger()` on the collection ran the
  close handler once per button.

- **The Moodle 4.5 compatibility code exists only on `MOODLE_405_STABLE`** (and, dead, on 501 and
  502): the Bootstrap 4 utility polyfill at the tail of `styles.css`, gated on
  `body.local-awareness-bs4`, with its row-menu `.no-overflow .dropdown` backport; `local\bootstrap`
  and its `mark_page()` call on the five plugin pages; and the `bootstrap_compat_test` arms that
  hold them. `main` keeps what a backport still needs: both `data-toggle` spellings, a text colour
  on every badge, no BS5-only utility in the dialogue. A change backported to 4.5 that adds a BS5
  utility to a plugin page needs a polyfill rule there.

- **`main` uses `#[\Override]` on every method whose parent class or interface declares it**
  (events, tasks, persistents, the form, renderables, report builder, the table and its filterset,
  the privacy provider, test `setUp()`/`tearDown()`), never on the `execute*` methods of
  `classes/external/`: `core_external\external_api` declares none, and the attribute would be fatal
  at class load. A wrong one fails only when the class loads, which no lint step sees; the PHPUnit
  run does. Per property, never `readonly class`: moodle-cs reads its docblock as an inline comment.

- **A dev site that upgraded mid-change never registers a web service added afterwards.**
  `external_functions` is refreshed only when `$plugin->version` rises; a stack already at the bumped
  version when `db/services.php` gained a function keeps its old list, and the AJAX call dies with
  `invalidrecord` from `external_function_info()`. Fix in place from a CLI script with
  `external_update_descriptions('local_awareness')`, or bump the version again.

## Testing notes

- **Test metadata is in attributes on `main` and in docblocks on the other
  branches.** `main` uses `#[CoversClass]`, `#[CoversMethod]`, `#[CoversFunction]`,
  `#[CoversNothing]` and `#[DataProvider]` (PHPUnit 11 has no method-level covers
  attribute, so a method's target goes on the class), and runs with no PHPUnit
  deprecations. moodle-cs on the 4.05 leg cannot see attributes and reports
  `moodle.PHPUnit.TestCaseCovers.Missing` for every method of a class carrying
  only `#[CoversClass]`, so `MOODLE_405_STABLE` keeps `@covers` and `@dataProvider`,
  and 501 and 502 keep them too; a test backported from `main` is converted back,
  and its `#[\Override]` lines dropped.
- **Every "it did not happen" assertion needs a control** that proves the force
  which would have caused it was switched on. This repo has shipped vacuous
  tests: one created a deleted user who could never join the cohort, so the
  assertion was satisfied by the membership clause and `u.deleted = 0` could be
  deleted with the suite green.
- **`core_competency\api::is_enabled()` reads `get_config('core_competency',
  'enabled')`**, not `$CFG->enablecompetencies`. Setting the `$CFG` flag in a
  test leaves it returning true and sends the test down the wrong branch.
- **The datasource tests extend `tests/reportbuilder/datasource/datasource_testcase.php`, not
  core's testcase directly.** Core memoises a report's active elements behind a `microtime(true)`
  comparison, and the aggregation stress helper asserts exactly one deprecation `debugging()` per
  fetch (this plugin has one deprecated column). A second reading not strictly later than the
  first — a backwards step, measured on the Docker Desktop VM: steps of up to 4.4 ms, seventeen in
  twenty-five minutes while CI legs ran — makes the memo miss on all four calls a fetch makes, and
  the helper sees four. The base class rebrackets each fetch so
  the memo is clock-independent and checks the fetch used the stored elements. Keep new datasource
  tests on it, and keep the deprecated column: the stress test's whole point is that it runs.
  Two things that would have saved an hour: a debugging-count failure already prints every message
  with its backtrace, and `mdl ci --matrix` keeps a failed leg's log under `$TMPDIR/mdlci-matrix-*`
  — read it before theorising. And never time a suite on the dev stack to judge a CI cost: m501
  runs it about 13 times slower than the runner (developer debug, Xdebug loaded).
- **Mutation-test every new test**, and revert the mutation from a *file copy* —
  `git checkout --` restores from HEAD and silently discards uncommitted work
  alongside the mutation.
- **File-serving tests never serve a file.** They ask `local_awareness_pluginfile()` for the
  area's `.` directory entry with `['dontdie' => true]` (`probe()` in `tests/lib_test.php` and
  `tests/slidemedia_pluginfile_test.php`): `send_stored_file()` returns silently for a directory
  under dontdie, identically on 4.5 and 5.2, so null means every check passed and the entry was
  found, and false means a refusal or a miss. Deleting the file and asserting false cannot tell a
  gate refusal from a missing file, and asserting a refusal with a real file in place makes a
  missing gate end the PHPUnit process instead of failing a test.
- **Competency proficiency is memoised in an ad hoc `MODE_REQUEST` cache**
  (`local_awareness`/`proficiency`), not a function static, so it is purged between tests. A test
  that changes proficiency and asks again within the same test must purge
  (`\cache_helper::purge_all()`). For the same reason, never memoise
  `helper::built_cohorts_options()` in a static: a test creating or deleting a cohort between two
  calls would read the old list.
- **`helper.php` requires `filelib.php` for the AJAX read path**, and only Behat guards it: the
  PHPUnit process has usually loaded filelib already, so a missing require shows only in an
  end-to-end request.
- **A page script can be tested in-process.** `tests/editnotice_orphan_test.php` and
  `tests/deleted_course_link_test.php` run a page through `tests/fixtures/<page>_request.php`,
  whose top-level code binds core's globals and requires the page in the calling method's scope (a
  `global` list inside the method reads as unused variables to phpmd, which does not analyse
  top-level code). Reset `$PAGE`, `$OUTPUT` and `$COURSE` (to `clone($SITE)`, or `get_course()`
  answers from the previous run) per run, set `$_SERVER['REQUEST_METHOD']` and `$_GET` or `$_POST`,
  and capture the output. The create page ends in `die`, so use an Edit link to reach the form.
  `redirect()` throws `redirecterrordetected` in a CLI process, so a redirect is that exception and
  a confirmation page is the captured output. The redirect's message and target are not observable
  that way: assert URLs through a rendered button, or through state.
- **The content editor's draft area is prepared in `notice_form::get_default_data()`**, where the
  notice id is known; preparing it in `editnotice.php` against item 0 hands the editor an empty
  area.
- **A slide's fields cannot be one moodleform group.** `hideIf` and `setType` do reach a group's
  children and the delete button's client hints can be restored by hand, but the group drops its
  children's labels; `tests/form/picker_render_test.php` pins the row shape that replaced it.
- **The source-scanning tests are strict on purpose.** `lang_usage_test` skips `tests/` and strips
  comments, so a key named only in a test or a comment is dead, and it exempts only `_help`,
  `cachedef_` and `messageprovider:` keys (every task fetches its `task_` string in `get_name()`).
  `bootstrap_compat_test::code_lines()` follows multi-line `{{! }}` and `/* */` comments, so
  template docblock prose is never scanned as markup. `stylesheet_contract_test` fails on a `local-awareness-*`
  class the stylesheet styles and no shipped code emits, on a property set
  twice in one media context, on a form id selector not scoped to `.local-awareness-editor`, and
  on a `.local-awareness-pagehead` heading level the shell does not render: removing markup that emits a class
  means deleting its rule in the same change.
- **Every class the stylesheet styles is `local-awareness-*`**, because
  `marketplace_readiness_test::test_styles_are_namespaced` wants the component in every selector
  (the plugins directory's CSS rule); the dialogue's root is `.local-awareness-notice`, its
  `#awareness-*` ids are styled inside it, and the `--la-*` custom properties keep their names.
- **The three system reports show the site's identity fields through core's user entity.** The
  `systemreports\identity_fields` trait adds a second `core_reportbuilder\local\entities\user`,
  named `identity` (columns `identity:email`, `identity:profilefield_<shortname>`, ...), joined on
  the row's `userid` with `deleted = 0`, and hands back its `get_identity_columns()` and
  `get_identity_filters()` for the notice's scope context (the course for a course notice), so
  `showuseridentity`, `viewuseridentity`, `hiddenuserfields` and `is_visible()` decide exactly as
  in core's reports. A custom field is decided twice by core: `get_identity_fields()` asks
  `is_visible()` in the notice's context, and `user_profile_fields` makes the column available only
  where `is_visible(system)` holds for another user (`SUPPORT_USER` is negative, so a teachers-only
  field asks `viewuseridentity` in `$COURSE`, the front page in a web service, and a private one
  `viewalldetails` at the site); the plugin does not override it. The `user` entity of the three system reports still names a deleted user; the `identity` join reads
  nothing of one, and neither do the five datasources, whose own `user` join carries `deleted = 0`
  (`datasource/deleted_user_test.php`), because `delete_user()` leaves the department and the old email (in the
  username) on the row. The snapshot `acknowledgement:username` and `:idnumber` are not offered
  there; the datasources keep them for report authors. `identity_fields_test` pins all three
  reports both ways; `course_notices_test::rows()` reads the title and action from the row's end,
  because the identity columns sit after the name.
- **Removed API, and what replaced it in tests.** `awareness::get_all_notices()`,
  `window::open_sql()` and `linkhistory::count_clicked_links()` are gone: tests read notices with
  `awareness::get_records()`, and that two clicks are two rows is pinned by
  `purge_link_history_test` counting `{local_awareness_hlinks_his}` rows.

## MDL Shield reviews

Pull request reviews by MDL Shield are **manual only**. Comment `!mdlshield review` (what is
new since the last review) or `!mdlshield review full` (the whole pull request) on a pull
request; the commands work for the repository owner and the `trusted_users` of
`.mdlshield/config.yml`, and a forced command ignores the filters and a draft's silence.
Nothing runs on its own because `include.branches` names a branch no pull request targets
(a non-empty include list is a requirement; an empty one was measured NOT to stop automatic
reviews).

- **A review is a counted resource, so ask for one on purpose.** The monthly quota is shared by every
  repository, and only a completed review uses one. The owner posts the command; a session never
  does without being told to for that pull request. Keep a pull request at or under **3,000 effective
  changed lines** (additions plus deletions after `exclude.paths`; the limit is MDL Shield's own
  and 12,000 is the hard one, forced reviews included): `mdl mdlshield size <repo-dir>` estimates it.
  One `review full` per pull request, after the local matrix is green. The rule and its reasons are
  in the fleet CLAUDE.md (section 4, "MDL Shield review budget").

- `.mdlshield/config.yml` and `.mdlshield/context.md` are read **from the default branch
  only** (`main`), so a pull request cannot change the rules that judge it, and the pull
  request that first adds them is judged by the website settings instead. Both are
  `export-ignore`d and never reach the release zip. The file overrides the website for each
  key it names; an invalid file stops reviews for the repository until it is fixed, and an
  unknown key only raises a warning on the summary comment.
- **One Moodle version per repository.** There is no per-branch mapping, so the file pins
  `moodle.versions: ["5.3"]`, the core of `main`. The other branches run on older cores, so read a
  finding about a core API with that in mind.
- `fail_on.severity` is `high`: the check fails on an open finding at or above it. Code
  quality findings never block, only security findings do.
- The context file is project knowledge that **influences** the reviewer and is not a
  filter. Keep it in step with the code it states: capabilities, the web service list and
  the facts it calls deliberate. The website's own review context is replaced entirely by
  this file, not merged.
- On the website the repository still needs *Enable pull request reviews* and a granted
  preview access; the file cannot do either.

## When in doubt

Follow the patterns in existing files. The codebase is internally consistent —
if a new file feels like it matches no existing shape, re-examine the approach.
