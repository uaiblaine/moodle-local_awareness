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
 * Audience estimator panel of the notice editor.
 *
 *  - Estimates automatically (debounced) on form changes while the site is
 *    under the size limit (data-auto) and the notice has at most `threshold`
 *    rules; otherwise waits for the Calculate button, which is always shown.
 *  - Each estimate asks the server for a job (queued as an ad-hoc task,
 *    reused, or resolved in the request) and polls every pollIntervalMs for
 *    the result, up to pollMax attempts.
 *
 * @module     local_awareness/audience_estimator
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([
    'core/ajax',
    'core/str',
    'local_awareness/audience_criteria',
    'local_awareness/editor_scope'
], function(Ajax, str, criteriaReader, EditorScope) {
    'use strict';

    // The criteria object keys mirror the moodleform/server field names
    // (filter_role, filter_category, …), which are snake_case by contract.
    /* eslint-disable camelcase */

    var DEBOUNCE_MS = 800;

    var state = {
        threshold: 3,
        pollIntervalMs: 10000,
        pollMax: 30,
        currentJobId: null,
        pollTimer: null,
        pollAttempts: 0,
        debounceTimer: null,
        // Null until the first look at the form decides it.
        autoMode: null,
        // The criteria the latest estimate was asked about.
        lastCriteriaJson: '',
        // The criteria the number on screen belongs to, null while there is no number, and what was
        // said of it then.
        answeredJson: null,
        answeredText: '',
        // The status line as it stands without a wait for the author to stop typing.
        statusText: '',
        // Monotonic request counter: an answer sent under an older value is discarded. Spelled as
        // in collision_warning.js, which uses the same guard.
        sequence: 0,
        strings: null,
        root: null,
        slots: {}
    };

    /**
     * Scoped querySelector helper.
     *
     * @param {Element} root Root element to search within.
     * @param {string} sel CSS selector to match.
     * @returns {Element|null} The first matching element, or null.
     */
    function $(root, sel) {
        return root.querySelector(sel);
    }

    /**
     * Resolve the panel slot elements once per init.
     *
     * @param {Element} root The audience panel root element.
     * @returns {object} Map of slot name to element (or null when absent).
     */
    function captureSlots(root) {
        return {
            summary:    $(root, '[data-slot="summary"]'),
            reach:      $(root, '[data-slot="reach"]'),
            value:      $(root, '[data-slot="value"]'),
            stateLine:  $(root, '[data-slot="state"]'),
            actions:    $(root, '[data-slot="actions"]'),
            calcBtn:    $(root, '[data-action="calculate"]'),
            retryBtn:   $(root, '[data-action="retry"]'),
            breakdown:  $(root, '[data-slot="breakdown"]'),
            context:    $(root, '[data-slot="context"]'),
            contextChips: $(root, '[data-slot="contextchips"]')
        };
    }

    /**
     * Load and map the audience-estimator language strings into state.
     *
     * @returns {Promise<object>} Promise resolving to the strings map.
     */
    function loadStrings() {
        /*
         * No `param` on the templated strings: with one, get_string() substitutes {$a} on the
         * server, and the replace() calls in this module find nothing left to fill.
         *
         * Mapped by key, never by position, so removing an entry cannot re-label the ones after it.
         * The idle state and the two button labels are rendered by
         * templates/editor/audience_panel.mustache and are not fetched here.
         */
        var keys = [
            'audience:state:auto_pending',
            'audience:state:manual_ready',
            'audience:state:queued',
            'audience:state:cached',
            'audience:state:timeout',
            'audience:state:error',
            'audience:state:error_noanswer',
            'audience:reach:value',
            'audience:rules_too_many',
            'audience:state:changed',
            'audience:rule:cohorts',
            'audience:rule:filter_role',
            'audience:rule:reqcourse',
            'audience:rule:pathmatch',
            'audience:rule:filter_category',
            'audience:rule:filter_course',
            'audience:rule:filter_format',
            'audience:rule:filter_groups',
            'audience:rule:filter_theme',
            'audience:rule:filter_competency_rules',
            'audience:state:wholesite'
        ];

        return str.get_strings(keys.map(function(key) {
            return {key: key, component: 'local_awareness'};
        })).then(function(s) {
            var byKey = {};
            keys.forEach(function(key, index) {
                byKey[key] = s[index];
            });

            state.strings = {
                autoPending: byKey['audience:state:auto_pending'],
                manualReady: byKey['audience:state:manual_ready'],
                queued: byKey['audience:state:queued'],
                cachedTpl: byKey['audience:state:cached'],
                timeout: byKey['audience:state:timeout'],
                errorTpl: byKey['audience:state:error'],
                noAnswer: byKey['audience:state:error_noanswer'],
                reachValueTpl: byKey['audience:reach:value'],
                rulesTooMany: byKey['audience:rules_too_many'],
                rulesChanged: byKey['audience:state:changed'],
                ruleLabels: {
                    cohorts: byKey['audience:rule:cohorts'],
                    filter_role: byKey['audience:rule:filter_role'],
                    reqcourse: byKey['audience:rule:reqcourse'],
                    pathmatch: byKey['audience:rule:pathmatch'],
                    filter_category: byKey['audience:rule:filter_category'],
                    filter_course: byKey['audience:rule:filter_course'],
                    filter_format: byKey['audience:rule:filter_format'],
                    filter_groups: byKey['audience:rule:filter_groups'],
                    filter_theme: byKey['audience:rule:filter_theme'],
                    filter_competency_rules: byKey['audience:rule:filter_competency_rules']
                },
                wholeSiteTpl: byKey['audience:state:wholesite']
            };
            return state.strings;
        });
    }

    /**
     * Format an integer with locale thousands separators.
     *
     * @param {number} n The number to format.
     * @returns {string} The formatted number string.
     */
    function formatCount(n) {
        try {
            return new Intl.NumberFormat().format(n);
        } catch (e) {
            return String(n);
        }
    }

    /**
     * Paint the status line.
     *
     * @param {string} text The status message to display.
     */
    function paintState(text) {
        if (state.slots.stateLine) {
            state.slots.stateLine.textContent = text || '';
        }
    }

    /**
     * Set the status line text.
     *
     * While an estimate waits for the author to stop typing the line says so, and what is set here
     * is kept for the end of the wait: it comes back if nothing has to be asked after all.
     *
     * @param {string} text The status message.
     */
    function setState(text) {
        state.statusText = text || '';
        if (!state.debounceTimer) {
            paintState(state.statusText);
        }
    }

    /** End the wait for the author to stop typing, and say again what stood before it. */
    function endWait() {
        if (state.debounceTimer) {
            clearTimeout(state.debounceTimer);
            state.debounceTimer = null;
        }
        paintState(state.statusText);
    }

    /**
     * The rules the form holds now, spelled so that two readings can be compared.
     *
     * @returns {string}
     */
    function currentRules() {
        return criteriaReader.fingerprint(criteriaReader.read());
    }

    /**
     * Say whether the number on screen still answers for the form.
     *
     * For the manual mode, where no estimate follows a change by itself: without it the number
     * found for the previous rules keeps its "computed at" line. Changing the rules back is
     * noticed as well. Silent while there is no number.
     *
     * @param {string} json The rules the form holds now, as currentRules() spells them.
     */
    function refreshStatus(json) {
        if (state.answeredJson !== null) {
            setState(json === state.answeredJson ? state.answeredText : state.strings.rulesChanged);
        }
    }

    /** Take the number off the screen, with its breakdown: it answers for nothing any more. */
    function dropAnswer() {
        state.answeredJson = null;
        setValue('—');
        if (state.slots.breakdown) {
            state.slots.breakdown.hidden = true;
        }
    }

    /**
     * Write the reach value text.
     *
     * @param {string} text The value to display.
     */
    function setValue(text) {
        if (state.slots.value) {
            state.slots.value.textContent = text;
        }
    }

    /**
     * Update the small per-rule summary at the top of the panel.
     *
     * @param {object} criteria The current audience criteria object.
     */
    function updateSummary(criteria) {
        if (!state.slots.summary) {
            return;
        }
        var counts = {
            cohorts: criteria.cohorts ? criteria.cohorts.length : 0,
            role: criteria.filter_role ? criteria.filter_role.length : 0,
            reqcourse: criteria.reqcourse ? 1 : 0,
            categories: criteria.filter_category ? criteria.filter_category.length : 0,
            courses: criteria.filter_course ? criteria.filter_course.length : 0,
            groups: criteria.filter_groups ? criteria.filter_groups.length : 0,
            formats: criteria.filter_format ? criteria.filter_format.length : 0,
            competencies: criteria.filter_competency_rules ? criteria.filter_competency_rules.length : 0
        };
        Object.keys(counts).forEach(function(key) {
            var dd = state.slots.summary.querySelector('[data-summary-key="' + key + '"]');
            if (dd) {
                dd.textContent = String(counts[key]);
            }
        });
    }

    /**
     * Update the context-restrictions chips list.
     *
     * @param {Array} contextRules List of context rule descriptors to render.
     */
    function updateContextChips(contextRules) {
        if (!state.slots.context || !state.slots.contextChips) {
            return;
        }
        if (!contextRules.length) {
            state.slots.context.hidden = true;
            return;
        }
        state.slots.context.hidden = false;

        var html = '';
        contextRules.forEach(function(rule) {
            html += '<li class="local-awareness-rulechip" data-key="' + rule.key + '">'
                + escapeHtml(ruleLabel(rule.key, rule.display)) + '</li>';
        });
        state.slots.contextChips.innerHTML = html;
    }

    /**
     * Resolve a rule's display label, filling its {$a} placeholder when it has one.
     *
     * Shared by the context chips and the breakdown chips, so both fill the placeholder the same way.
     *
     * The substituted text comes from the server, which turns ids into names (rule_describer) on
     * every get_estimate call, so they arrive in the reader's language rather than in the language
     * of whoever first computed the job.
     *
     * @param {string} key The criteria key the rule was read from.
     * @param {string} display Server-resolved names for the rule's values; may be empty.
     * @returns {string} The label, ready to escape and insert.
     */
    function ruleLabel(key, display) {
        var label = state.strings.ruleLabels[key] || key;
        if (label.indexOf('{$a}') === -1) {
            return label;
        }
        return label.replace('{$a}', display || '');
    }

    /**
     * Escape a string for safe insertion into HTML.
     *
     * @param {string} s The raw string.
     * @returns {string} The HTML-escaped string.
     */
    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function(c) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[c];
        });
    }

    /** Cancel any pending poll. */
    function stopPolling() {
        if (state.pollTimer) {
            clearTimeout(state.pollTimer);
            state.pollTimer = null;
        }
        state.pollAttempts = 0;
        state.currentJobId = null;
    }

    /**
     * Begin polling for a queued job.
     *
     * @param {String} jobid The queued job's RFC-4122 token, not a database id.
     */
    function startPolling(jobid) {
        state.currentJobId = jobid;
        state.pollAttempts = 0;
        scheduleNextPoll();
    }

    /**
     * Schedule the next poll attempt after the configured interval.
     */
    function scheduleNextPoll() {
        if (state.pollTimer) {
            clearTimeout(state.pollTimer);
        }
        state.pollTimer = setTimeout(pollOnce, state.pollIntervalMs);
    }

    /**
     * Perform a single poll for the current job's result.
     */
    function pollOnce() {
        if (!state.currentJobId) {
            return;
        }
        state.pollAttempts += 1;

        /*
         * The job id is captured at send time and the answer is only applied if this request is
         * still the current one. Without it, a poll for a superseded job can land after a newer
         * estimate has started and overwrite a fresher count with a stale one — and the author is
         * given no sign that the number on screen answers a question they have already changed.
         */
        var mine = state.sequence;
        var jobid = state.currentJobId;

        Ajax.call([{
            methodname: 'local_awareness_get_estimate',
            args: {jobid: jobid, courseid: EditorScope.courseId()}
        }])[0].then(function(response) {
            if (mine !== state.sequence) {
                return null;
            }
            if (!response) {
                return null;
            }
            if (response.status === 'ready') {
                handleReady(response);
            } else if (response.status === 'error') {
                // A job can fail with an exception that carries no message.
                handleError(response.errormsg || state.strings.noAnswer);
            } else {
                if (state.pollAttempts >= state.pollMax) {
                    handleTimeout();
                } else {
                    scheduleNextPoll();
                }
            }
            return null;
        }).catch(function(err) {
            if (mine !== state.sequence) {
                return;
            }
            handleError(failureText(err));
        });
    }

    /**
     * Render a completed estimate result.
     *
     * @param {object} response The web service response payload.
     */
    function handleReady(response) {
        stopPolling();
        var count = (response.count === null || response.count === undefined) ? 0 : parseInt(response.count, 10);
        setValue(state.strings.reachValueTpl.replace('{$a}', formatCount(count)));
        var when = response.timecompleted
            ? new Date(response.timecompleted * 1000).toLocaleTimeString()
            : '';
        // No audience rule means nothing has been narrowed and the count is the whole site — a
        // fact about the notice worth stating, not the same message as a filtered result.
        var template = response.has_audience_rules ? state.strings.cachedTpl : state.strings.wholeSiteTpl;
        state.answeredJson = state.lastCriteriaJson;
        state.answeredText = template.replace('{$a}', when);
        setState(state.answeredText);
        if (!state.autoMode) {
            // The rules may have changed while a calculation asked for by hand was running.
            refreshStatus(currentRules());
        }
        showAction('calculate', !!state.slots.calcBtn && !state.autoMode);
        showAction('retry', false);
        // Render breakdown chips.
        if (state.slots.breakdown && response.breakdown) {
            try {
                var arr = JSON.parse(response.breakdown);
                if (Array.isArray(arr) && arr.length) {
                    var html = '';
                    arr.forEach(function(it) {
                        var label = ruleLabel(it.key, it.display);
                        html += '<span class="local-awareness-rulechip local-awareness-rulechip--brand">'
                            + escapeHtml(label) + ' · ' + formatCount(parseInt(it.count, 10) || 0)
                            + '</span>';
                    });
                    state.slots.breakdown.innerHTML = html;
                    state.slots.breakdown.hidden = false;
                } else {
                    state.slots.breakdown.hidden = true;
                }
            } catch (e) {
                state.slots.breakdown.hidden = true;
            }
        }
        if (response.context_only_filters) {
            try {
                var ctx = JSON.parse(response.context_only_filters);
                if (Array.isArray(ctx)) {
                    updateContextChips(ctx);
                }
            } catch (e) { /* No-op. */ }
        }
    }

    /**
     * The text to put in the error state for a failed call.
     *
     * core/ajax rejects with the server's exception, whose message is already in the author's
     * language; anything else gets the pack's own sentence rather than an English literal.
     *
     * @param {Object} err What the call rejected with.
     * @returns {string} The message to substitute into the error state.
     */
    function failureText(err) {
        return (err && err.message) ? err.message : state.strings.noAnswer;
    }

    /**
     * Render an error state.
     *
     * @param {string} msg The error message to surface.
     */
    function handleError(msg) {
        stopPolling();
        setValue('—');
        setState(state.strings.errorTpl.replace('{$a}', msg || ''));
        showAction('calculate', !state.autoMode);
        showAction('retry', true);
    }

    /**
     * Render a timeout state after exhausting poll attempts.
     */
    function handleTimeout() {
        stopPolling();
        setValue('—');
        setState(state.strings.timeout);
        showAction('calculate', !state.autoMode);
        showAction('retry', true);
    }

    /**
     * Toggle visibility of an action button.
     *
     * The calculate button always stays on screen: it is the author's manual recalculate control,
     * and hiding it while an estimate is queued would take away the one thing they can do about a
     * slow or failed count. Only the retry button follows the requested state.
     *
     * @param {string} name Either "calculate" or "retry".
     * @param {boolean} visible Whether the button should be shown. Ignored for "calculate".
     */
    function showAction(name, visible) {
        var el = (name === 'calculate') ? state.slots.calcBtn : state.slots.retryBtn;
        if (!el) {
            return;
        }
        el.hidden = (name === 'calculate') ? false : !visible;
    }

    /**
     * Trigger a fresh estimate based on the current criteria.
     *
     * @param {boolean} [force] Ask again even when the criteria are unchanged. True for a button
     *     press, which is the author explicitly requesting a recount; false or omitted for the
     *     automatic path, where unchanged criteria can only produce the number already on screen.
     */
    function trigger(force) {
        var criteria = criteriaReader.read();
        var json = criteriaReader.fingerprint(criteria);
        updateSummary(criteria);

        /*
         * The estimate answers a question about the criteria, so re-asking with the same ones can
         * only repaint the same number. Auto mode fires on every change to the form, including the
         * title and the body, and would otherwise blank the reach figure and ask the server again
         * after every pause in typing.
         *
         * A click always asks (force): Calculate and Retry are the author's request for a recount,
         * which is why the comparison is made here and not at the debounce.
         *
         * The comparison comes before any side effect: bumping the sequence or calling
         * stopPolling() first would cancel an in-flight estimate the author is still waiting for.
         */
        endWait();
        if (!force && json === state.lastCriteriaJson) {
            return;
        }
        state.lastCriteriaJson = json;

        /*
         * A new estimate supersedes whatever was in flight. stopPolling() cancels the pending
         * timer; bumping the sequence is what discards an answer already on the wire, which the
         * timer cannot reach.
         */
        stopPolling();
        var mine = ++state.sequence;

        // No early return on an empty criteria set: it is a valid question, answered with everyone on the site.
        dropAnswer();
        setState(state.strings.queued);
        showAction('calculate', false);
        showAction('retry', false);

        Ajax.call([{
            methodname: 'local_awareness_estimate_audience',
            args: {criteria: JSON.stringify(criteria), courseid: EditorScope.courseId()}
        }])[0].then(function(response) {
            if (mine !== state.sequence) {
                return null;
            }
            if (!response || !response.jobid) {
                handleError(state.strings.noAnswer);
                return null;
            }
            if (response.status === 'pending') {
                startPolling(response.jobid);
            } else {
                /*
                 * Already settled — a cached result, or one the server computed during this very
                 * request. Read it now instead of sitting through a poll interval first; testing
                 * for "pending" rather than for "ready" means an error comes back just as fast.
                 */
                state.currentJobId = response.jobid;
                pollOnce();
            }
            return null;
        }).catch(function(err) {
            if (mine !== state.sequence) {
                return;
            }
            handleError(failureText(err));
        });
    }

    /** Recompute mode (auto vs manual) based on site size and current rule counts. */
    function recomputeMode() {
        var criteria = criteriaReader.read();
        updateSummary(criteria);
        var totalRules = criteriaReader.countAudienceRules(criteria) + criteriaReader.countContextRules(criteria);
        /*
         * Site size first, and it is not overridable by the rule count: on a large site every
         * estimate scans every user row, so the editor must never start one on its own — the
         * author would trigger a full scan by typing a title.
         */
        var newAutoMode = state.autoEnabled && totalRules <= state.threshold;

        // Keep the manual calculate button available regardless of mode.
        if (state.slots.calcBtn) {
            state.slots.calcBtn.hidden = false;
        }

        if (newAutoMode !== state.autoMode) {
            var opening = state.autoMode === null;
            state.autoMode = newAutoMode;
            if (!newAutoMode && !(opening && state.answeredJson !== null)) {
                /*
                 * An estimate on its way is given up, so nothing was asked: the same rules, back in
                 * automatic mode, are asked about again. The number of an earlier one goes with it.
                 * The one the server rendered as the editor opens stays, with its date.
                 */
                endWait();
                state.sequence++;
                state.lastCriteriaJson = '';
                dropAnswer();
                // Two reasons to be manual, and they need different sentences: a large site is a
                // standing fact the author cannot change from this form, too many rules is not.
                setState(state.autoEnabled ? state.strings.rulesTooMany : state.strings.manualReady);
                stopPolling();
            }
        }
        return newAutoMode;
    }

    /**
     * Follow a change to the form: estimate again shortly in automatic mode, or say the number is old.
     *
     * Every field of the form lands here, the title and the text included, so the rules are read
     * first. Unchanged ones have nothing to compute: announcing it would leave "Computing" on
     * screen for good, because trigger() then rightly asks nothing.
     */
    function debouncedTrigger() {
        var json = currentRules();
        if (!state.autoMode) {
            refreshStatus(json);
            return;
        }
        if (json === state.lastCriteriaJson) {
            endWait();
            return;
        }
        if (state.debounceTimer) {
            clearTimeout(state.debounceTimer);
        }
        paintState(state.strings.autoPending);
        state.debounceTimer = setTimeout(function() {
            state.debounceTimer = null;
            trigger();
        }, DEBOUNCE_MS);
    }

    /**
     * Take note of the number the server rendered, computed for the notice as it was stored.
     *
     * The form as it opens holds those same rules, so a later change to them is told apart from it.
     */
    function recordServerAnswer() {
        if (state.slots.value && state.slots.value.textContent.trim() !== '—') {
            state.answeredJson = currentRules();
            state.answeredText = state.statusText;
        }
    }

    /** Re-evaluate the mode and schedule an estimate on every change or input in the editor's form. */
    function bindFormChanges() {
        /*
         * The moodleform, by its own class, looked for inside the editor region first so it cannot
         * latch onto another form on the page. This returns early when it finds nothing, so a
         * selector that stops matching silently turns the automatic estimate off.
         */
        var form = document.querySelector('.local-awareness-editor form.mform')
            || document.querySelector('form.mform');
        if (!form) {
            return;
        }
        form.addEventListener('change', function() {
            recomputeMode();
            debouncedTrigger();
        });
        form.addEventListener('input', function() {
            recomputeMode();
            debouncedTrigger();
        });
    }

    return {
        init: function(config) {
            config = config || {};
            var root = document.querySelector('[data-region="local-awareness-audience"]');
            if (!root) {
                return;
            }
            state.root = root;
            state.slots = captureSlots(root);
            state.threshold = config.threshold || parseInt(root.getAttribute('data-threshold'), 10) || 3;
            state.pollIntervalMs = config.pollIntervalMs
                || parseInt(root.getAttribute('data-poll-interval-ms'), 10) || 10000;
            state.pollMax = config.pollMax
                || parseInt(root.getAttribute('data-poll-max'), 10) || 30;
            /*
             * Defaults to on when the attribute is absent, so a stale cached template degrades to
             * the old behaviour rather than to a panel that silently never estimates. Only an
             * explicit "0" — which the server writes whenever the site is over the limit — turns
             * the automatic path off.
             */
            state.autoEnabled = root.getAttribute('data-auto') !== '0';

            state.statusText = state.slots.stateLine ? state.slots.stateLine.textContent.trim() : '';

            loadStrings().then(function() {
                recordServerAnswer();
                recomputeMode();
                if (state.slots.calcBtn) {
                    state.slots.calcBtn.addEventListener('click', function() {
                        trigger(true);
                    });
                }
                if (state.slots.retryBtn) {
                    state.slots.retryBtn.addEventListener('click', function() {
                        trigger(true);
                    });
                }
                bindFormChanges();
                if (state.autoEnabled) {
                    // Initial sync of context chips & summary.
                    debouncedTrigger();
                }
                return null;
            }).catch(function() { /* String loading failed — panel stays idle. */ });

            window.addEventListener('beforeunload', stopPolling);
        }
    };
});
