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

namespace local_awareness\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Guards two asynchronous contracts in the plugin's JavaScript.
 *
 * PHPUnit never loads a JS file, and in Behat's real browser a response arriving out of order will
 * not reproduce on demand; the notice case cannot be provoked at all, because the failure it guards
 * is a web-service call that never answers. So the check is a source contract, like
 * criteria_contract_test and bootstrap_compat_test beside it.
 *
 * A source scan pins a shape rather than a behaviour, which is why each assertion below names the
 * defect it exists for. What it buys is that deleting either guard fails a test.
 *
 * The contracts are with the web services those modules call: the estimator's request and its
 * poll, the notice's two writes, the two previews, and the notice list core reads for its filters.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_awareness\external\estimate_audience::class)]
#[CoversClass(\local_awareness\external\get_estimate::class)]
#[CoversClass(\local_awareness\external\dismiss_notice::class)]
#[CoversClass(\local_awareness\external\acknowledge_notice::class)]
#[CoversClass(\local_awareness\external\preview_notice::class)]
#[CoversClass(\local_awareness\external\render_notice::class)]
#[CoversClass(\local_awareness\table\all_notices::class)]
final class async_contract_test extends \basic_testcase {
    /**
     * Absolute path to the plugin root.
     *
     * @return string Plugin directory without a trailing separator.
     */
    private function plugin_root(): string {
        return dirname(__DIR__, 2);
    }

    /**
     * Read one AMD source file.
     *
     * @param string $module Module file name, e.g. "notice.js".
     * @return string File contents.
     */
    private function amd_source(string $module): string {
        $path = $this->plugin_root() . '/amd/src/' . $module;
        $this->assertFileExists($path, "amd/src/{$module} has been renamed — this test is now blind, not passing.");

        return file_get_contents($path);
    }

    /**
     * Extract one function body from an AMD source file.
     *
     * The terminator is explicit because the two modules nest differently: audience_estimator.js
     * declares its functions at four spaces, notice.js at eight inside its define() wrapper. A
     * single hard-coded terminator over-reads in one of them: dismissNotice()'s body would include
     * acknowledgeNotice(), so a guard deleted from the first would still be found in the second.
     *
     * @param string $source The module source.
     * @param string $needle The line the function starts with.
     * @param string $terminator The line ending the body, at that module's indent.
     * @return string The body.
     */
    private function body_after(string $source, string $needle, string $terminator = "\n    }"): string {
        $start = strpos($source, $needle);
        $this->assertNotFalse($start, "'{$needle}' is gone from the module — the scan below would pass blind.");

        $rest = substr($source, $start + strlen($needle));
        $end = strpos($rest, $terminator);
        $this->assertNotFalse($end, "'{$needle}' has no '{$terminator}' after it — the scan would read past its body.");

        return substr($rest, 0, $end);
    }

    /**
     * The estimator discards an answer belonging to a superseded request.
     *
     * A poll answers for the job it was sent for. Start a new estimate while one is in flight —
     * which the debounce makes ordinary, since every pause in typing can start one — and the older
     * answer can land last and overwrite a fresher count. The author is shown a number for a
     * question they have already changed, with nothing on screen to say so.
     *
     * The guard is a monotonic counter captured at send time, with the same names
     * collision_warning.js uses for the same pattern.
     */
    public function test_the_estimator_guards_its_async_answers_with_a_sequence(): void {
        $source = $this->amd_source('audience_estimator.js');

        $this->assertStringContainsString(
            'sequence: 0',
            $source,
            'The estimator must carry a request counter in its state, as collision_warning.js does.'
        );

        /*
         * Two comparisons per function, counted rather than merely found. Both the success path
         * and the failure path have to be guarded: an answer that arrives late is just as stale
         * when it is an error.
         *
         * Counting the comparison is what makes this bite: a check that "state.sequence" merely
         * appears in the body would pass with the .then guard deleted, because the capture line
         * and the .catch guard still mention it.
         */
        foreach (['function pollOnce()', 'function trigger(force)'] as $needle) {
            $body = $this->body_after($source, $needle);
            $this->assertGreaterThanOrEqual(
                2,
                substr_count($body, 'mine !== state.sequence'),
                "{$needle} must discard a superseded answer on BOTH its success and failure paths."
            );
        }

        /*
         * The pending timer has to be cancelled as well as superseded: the counter discards an
         * answer already on the wire, and stopPolling() stops one that has not been sent yet.
         * Neither covers the other.
         */
        $this->assertStringContainsString(
            'stopPolling();',
            $this->body_after($source, 'function trigger(force)'),
            'trigger() must cancel the in-flight poll as well as supersede it.'
        );
    }

    /**
     * The notice modal is hidden in exactly one place, and it is not the click handler.
     *
     * Hiding on click would close the modal before the server answered, so a dismissal or an
     * acknowledgement that failed (an expired session, a network drop, a 500) would look identical
     * to one that succeeded, and the acknowledgement report would silently lack the row.
     *
     * The hide happens only where the queue is empty, so a call that did not succeed leaves the
     * notice on screen.
     */
    public function test_the_notice_modal_is_hidden_only_when_the_queue_is_empty(): void {
        $source = $this->amd_source('notice.js');

        $this->assertSame(
            1,
            substr_count($source, 'modal.hide()'),
            'modal.hide() must appear exactly once — hiding on click closes the notice before the '
                . 'server has answered, so a failed dismissal is indistinguishable from a successful one.'
        );

        $this->assertStringContainsString(
            'modal.hide()',
            $this->body_after($source, 'var nextNotice = function()', "\n        };"),
            'The single hide belongs in nextNotice(), on the empty-queue branch.'
        );
    }

    /**
     * A second click cannot start a second write while the first is in flight.
     *
     * The modal stays up until the server answers (see the test above), so a second write can be
     * started while the first is in flight — and not only by a fast double-tap, because
     * modal_notice.js routes outside-click and escape into a synthetic close-button click.
     */
    public function test_the_notice_write_paths_are_guarded_against_re_entry(): void {
        $source = $this->amd_source('notice.js');

        foreach (['var dismissNotice = function()', 'var acknowledgeNotice = function()'] as $needle) {
            $body = $this->body_after($source, $needle, "\n        };");
            $this->assertStringContainsString(
                'if (inflight)',
                $body,
                "{$needle} must refuse to start while a write is already in flight."
            );
            $this->assertStringContainsString(
                'inflight = false;',
                $body,
                "{$needle} must release the guard, or one failure locks the notice for the rest of the page."
            );
        }
    }

    /**
     * The shipped bundles were rebuilt from the sources above.
     *
     * Moodle serves amd/build, not amd/src, so a source fix committed without its rebuilt bundle
     * changes nothing on any site.
     */
    public function test_the_built_bundles_carry_the_guards(): void {
        $root = $this->plugin_root();

        $estimator = file_get_contents($root . '/amd/build/audience_estimator.min.js');
        $this->assertNotEmpty($estimator, 'the estimator bundle is missing');
        $this->assertStringContainsString(
            'sequence',
            $estimator,
            'amd/build/audience_estimator.min.js predates the sequence guard: rebuild it with grunt amd and commit the bundle.'
        );

        $notice = file_get_contents($root . '/amd/build/notice.min.js');
        $this->assertNotEmpty($notice, 'the notice bundle is missing');
        $this->assertStringContainsString(
            'inflight',
            $notice,
            'amd/build/notice.min.js predates the in-flight guard: rebuild it with grunt amd and commit the bundle.'
        );
    }

    /**
     * An automatic estimate is skipped when the criteria have not changed, and a click never is.
     *
     * Auto mode fires on every change to the form, the title and the body included, so without the
     * comparison each pause in typing would blank the reach figure, queue an ad-hoc task and spend
     * a round trip restoring the number already on screen.
     *
     * The two halves are asserted together: comparing at the debounce instead of inside trigger()
     * would also stop the Calculate button working.
     */
    public function test_an_unchanged_estimate_is_not_re_queued_but_a_click_still_asks(): void {
        $source = $this->amd_source('audience_estimator.js');
        $body = $this->body_after($source, 'function trigger(force)');

        $this->assertStringContainsString(
            'json === state.lastCriteriaJson',
            $body,
            'trigger() must compare the criteria it just read against the previous ones.'
        );

        /*
         * The comparison has to come before the side effects: superseding the sequence or
         * cancelling the poll first would abandon an estimate the author is still waiting for.
         */
        $this->assertLessThan(
            strpos($body, 'stopPolling();'),
            strpos($body, 'json === state.lastCriteriaJson'),
            'the unchanged-criteria check must run before trigger() cancels anything.'
        );

        $this->assertSame(
            2,
            substr_count($source, 'trigger(true)'),
            'both the calculate and the retry button must force a recount; a click always asks.'
        );
    }

    /**
     * A change that leaves the rules alone never announces a computation, and one that changes them is never hidden.
     *
     * Announced before the rules were compared, "Computing" stayed on screen for good after a word
     * typed in the title. In manual mode the opposite held: the number of the previous rules kept its
     * "computed at" line. Both halves are read in the function every change goes through.
     */
    public function test_the_estimate_says_whether_its_number_still_answers_for_the_form(): void {
        $source = $this->amd_source('audience_estimator.js');
        $body = $this->body_after($source, 'function debouncedTrigger()');

        $compared = strpos($body, 'json === state.lastCriteriaJson');
        $announced = strpos($body, 'state.strings.autoPending');
        $this->assertNotFalse($compared, 'unchanged rules are not told apart before the wait is announced');
        $this->assertNotFalse($announced, 'the wait is no longer announced here, so the order below proves nothing');
        $this->assertLessThan($announced, $compared, 'the wait is announced before the rules are compared');

        $this->assertStringContainsString('refreshStatus(json);', $body, 'a change in manual mode says nothing');
        $this->assertStringContainsString('state.strings.rulesChanged', $this->body_after($source, 'function refreshStatus(json)'));
        $this->assertStringContainsString("rulesChanged: byKey['audience:state:changed']", $source);
        $this->assertStringContainsString('state.answeredJson = state.lastCriteriaJson;', $this->body_after(
            $source,
            'function handleReady(response)'
        ), 'the answer no longer records the rules it was given for');

        // Compared by what they ask, never by how the form happens to spell them.
        $this->assertSame(
            0,
            preg_match_all('/JSON\.stringify\(criteriaReader\.read\(\)\)/', $source),
            'the rules are compared as written, so the same rule in another order reads as a change'
        );
        $this->assertStringContainsString('var json = criteriaReader.fingerprint(criteria);', $this->body_after(
            $source,
            'function trigger(force)'
        ));
        $this->assertStringContainsString('criteria: JSON.stringify(criteria)', $source, 'the server is sent the rules themselves');
    }

    /**
     * The list's filters: the newest choice wins, and a list that could not be read says so.
     *
     * Core replaces the element a request was sent for, so two requests for one element drew the
     * first answer and lost the second. Each request gets an element of its own, put in place of the
     * one an older request would fill. The message stands outside the table, with its own button, and
     * the choice is forgotten on failure, or trying again would find nothing changed.
     */
    public function test_the_list_filters_draw_the_newest_choice_or_say_why_not(): void {
        $source = $this->amd_source('manage_list.js');
        $apply = $this->body_after($source, 'const createApply = root =>', "\n};");

        $superseded = strpos($apply, 'const table = supersede(current);');
        $this->assertNotFalse($superseded, 'the request before this one can still draw its answer');
        $this->assertLessThan(strpos($apply, 'refreshTableContent(table)'), $superseded);
        $supersede = $this->body_after($source, 'const supersede = table =>', "\n};");
        $this->assertStringContainsString('table.replaceWith(copy);', $supersede);

        $failure = substr($apply, (int) strpos($apply, '.catch('));
        $this->assertStringContainsString('wanted = null;', $failure, 'trying again would find nothing changed');
        $this->assertStringContainsString('showFailure(root, true);', $failure, 'a failed read says nothing');
        // The rows may also be drawn by core, for another page or order: the message goes with them.
        $this->assertStringContainsString('addEventListener(Events.tableContentRefreshed, forgetFailure)', $source);
        $this->assertStringContainsString('failed === JSON.stringify(readValues(root))', $this->body_after(
            $source,
            'const forgetFailure = () =>',
            "\n    };"
        ));
        $this->assertSame(
            1,
            preg_match_all('/setFilters\(\w/', $source),
            'a second caller of setFilters() reaches the table past the rules above'
        );

        $page = file_get_contents($this->plugin_root() . '/templates/manage/page.mustache');
        $this->assertMatchesRegularExpression(
            '~<div[^>]*data-region="local-awareness-loaderror"[^>]*role="alert"[^>]*hidden>'
                . '.*?data-action="retry-filters".*?</div>~s',
            $page,
            'the page carries no message with a way to try again'
        );
        $this->assertLessThan(strpos($page, '{{{tablehtml}}}'), strpos($page, 'local-awareness-loaderror'));
    }

    /**
     * The list's own actions leave the focus on a named control, never on a button they removed.
     *
     * "Clear filters" hides itself in the bar and is replaced in the empty list, and a page link is
     * replaced with the table: the focus went to the top of the page.
     */
    public function test_the_list_actions_keep_the_focus(): void {
        $source = $this->amd_source('manage_list.js');

        $clear = substr($source, (int) strpos($source, 'closest(SELECTORS.clear)'));
        $focus = strpos($clear, 'root.querySelector(SELECTORS.filter).focus();');
        $this->assertNotFalse($focus, 'clearing the filters drops the focus');
        // Before the button is hidden, so the focus is never on a control that has gone.
        $this->assertLessThan(strpos($clear, 'applyFilters();'), $focus);

        // The first filter is a named one.
        $page = file_get_contents($this->plugin_root() . '/templates/manage/page.mustache');
        $this->assertSame(1, preg_match('/<(?:input|select)[^>]*\bid="([^"]+)"[^>]*data-filter="/', $page, $first));
        $this->assertStringContainsString('<label for="' . $first[1] . '">', $page);

        $this->assertStringContainsString('addEventListener(Events.tableContentRefreshed, restorePageFocus)', $source);
        $restore = $this->body_after($source, 'const restorePageFocus = event =>', "\n    };");
        $this->assertStringContainsString('SELECTORS.currentPage', $restore);
        $this->assertStringContainsString('document.activeElement !== document.body', $restore, 'a page answer steals the focus');
    }

    /**
     * A second click on a preview while the first one loads opens nothing.
     *
     * Both dialogues are built after a request, so a double click built two, one over the other.
     */
    public function test_a_preview_on_its_way_is_not_opened_twice(): void {
        $modules = [
            'preview.js' => 'const openPreview = async(link) =>',
            'editor_preview.js' => 'const openPreview = async(trigger) =>',
        ];
        foreach ($modules as $module => $needle) {
            $body = $this->body_after($this->amd_source($module), $needle, "\n};");
            $this->assertMatchesRegularExpression(
                '/^\s*\{\s*if \(opening\) \{\s*return;/',
                $body,
                "{$module} starts a second dialogue"
            );
            $final = substr($body, (int) strpos($body, '} finally {'));
            $this->assertStringContainsString('opening = false;', $final, "{$module} never opens a preview again after a failure");
        }
    }

    /**
     * The competency picker keeps what was ticked across searches, and draws only the latest one.
     *
     * The list holds one framework or one search at a time. Ticks read from it dropped those of the
     * search before, and a rule lost that way reaches more people than the author meant.
     */
    public function test_the_competency_picker_keeps_its_ticks_and_draws_the_latest_list(): void {
        $source = $this->amd_source('notice_form.js');
        $picker = substr($source, (int) strpos($source, 'var chosen = {};'));
        $this->assertStringStartsWith('var chosen', $picker, 'the picker has no memory of its own');

        $save = $this->body_after($picker, 'ModalEvents.save, function(evt)', "\n                        });");
        $this->assertStringContainsString('Object.keys(chosen)', $save, 'the save does not read the memory');
        $this->assertStringNotContainsString(':checked', $save, 'the save reads the list on screen');
        $this->assertStringContainsString('flattenTree(tree, existingIds, chosen)', $picker, 'a redrawn list forgets the ticks');

        $load = $this->body_after($picker, 'var loadCompetencies = function(', "\n                        };");
        $this->assertStringContainsString('var mine = ++sequence;', $load);
        $this->assertSame(2, substr_count($load, 'if (mine !== sequence)'), 'an old answer or an old failure is drawn');
        $this->assertStringContainsString('result && mine === sequence', $load, 'a list rendered late is drawn');

        // Adding and removing a rule both tell the form, or the estimate keeps the number of the rules before.
        $this->assertSame(2, substr_count($source, 'announceRules();'), 'a change of the rules raises no event');
        $this->assertStringContainsString("dispatchEvent(new Event('change', {bubbles: true}))", $source);

        $items = file_get_contents($this->plugin_root() . '/templates/competency_picker_items.mustache');
        $this->assertStringContainsString('{{#existing}}disabled{{/existing}} {{#checked}}checked{{/checked}}', $items);
    }

    /**
     * The bundles of the modules above were rebuilt with them.
     */
    public function test_the_built_lists_and_previews_carry_their_guards(): void {
        $built = [
            'audience_estimator' => 'audience:state:changed',
            'manage_list' => 'aria-current',
            'preview' => 'aria-busy',
            'editor_preview' => 'aria-busy',
            'notice_form' => 'Object.keys(chosen)',
        ];
        foreach ($built as $module => $trace) {
            $bundle = (string) file_get_contents($this->plugin_root() . "/amd/build/{$module}.min.js");
            $this->assertStringContainsString($trace, $bundle, "amd/build/{$module}.min.js predates its source: rebuild it");
        }
    }
}
