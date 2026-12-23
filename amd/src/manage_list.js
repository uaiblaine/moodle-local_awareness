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
 * Filter bar for the notice list.
 *
 * The list itself is a core dynamic table: this module only translates the controls into a
 * filterset and hands it over, and core fetches and swaps the table's markup. Nothing here knows
 * how a page of notices is loaded. What is decided here is which answer may reach the page, since
 * a reader can choose again before the first one arrives.
 *
 * @module     local_awareness/manage_list
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Events, refreshTableContent, setFilters} from 'core_table/dynamic';
import Pending from 'core/pending';

const SELECTORS = {
    root: '[data-region="local-awareness-manage"]',
    table: '[data-region="core_table/dynamic"]',
    filter: '[data-filter]',
    clear: '[data-action="clear-filters"]',
    barClear: '.local-awareness-filter-clear',
    failure: '[data-region="local-awareness-loaderror"]',
    retry: '[data-action="retry-filters"]',
    overlay: '.loading-icon.overlay',
    pageBar: 'ul.pagination',
    pageLink: '[data-page-number]',
    currentPage: '[aria-current="page"]',
};

/** Combine the filters rather than letting any one of them match on its own. */
const JOINTYPE_ALL = 2;

/** A single filter matches any of its values; each of ours carries exactly one. */
const JOINTYPE_ANY = 1;

/** Keystrokes settle before a request goes out. */
const DEBOUNCE_MS = 250;

/**
 * Read every filter control into a plain name => value map.
 *
 * @param {HTMLElement} root
 * @returns {Object}
 */
const readValues = root => {
    const values = {};

    root.querySelectorAll(SELECTORS.filter).forEach(control => {
        const value = control.value.trim();
        if (value !== '') {
            values[control.dataset.filter] = value;
        }
    });

    return values;
};

/**
 * Shape the values the way core's filterset serialises itself.
 *
 * @param {Object} values
 * @returns {Object}
 */
const buildFilterset = values => {
    const filters = {};

    Object.entries(values).forEach(([name, value]) => {
        filters[name] = {
            name,
            jointype: JOINTYPE_ANY,
            values: [value],
        };
    });

    return {
        jointype: JOINTYPE_ALL,
        filters,
    };
};

/**
 * Show the "clear filters" button only when there is something to clear.
 *
 * @param {HTMLElement} root
 * @param {Object} values
 */
const updateClearButton = (root, values) => {
    const button = root.querySelector(SELECTORS.barClear);

    if (button) {
        button.hidden = Object.keys(values).length === 0;
    }
};

/**
 * Show or hide the message of a list that could not be read.
 *
 * @param {HTMLElement} root
 * @param {Boolean} failed
 */
const showFailure = (root, failed) => {
    const message = root.querySelector(SELECTORS.failure);

    if (!message || message.hidden === !failed) {
        return;
    }

    // Hiding the button that has the focus would send it to the top of the page.
    if (!failed && message.contains(document.activeElement)) {
        root.querySelector(SELECTORS.filter).focus();
    }
    message.hidden = !failed;
};

/**
 * Take the loading overlay off a table. Core removes it only by replacing the whole table.
 *
 * @param {HTMLElement} table
 */
const clearOverlay = table => {
    table.querySelectorAll(SELECTORS.overlay).forEach(overlay => overlay.remove());
};

/**
 * Put a copy of the table in its place, so an answer still on its way has nowhere to go.
 *
 * Core gives a request the table element it was sent for and replaces that element with the answer,
 * whatever the page has asked since. Two filters chosen quickly were two requests for one element:
 * the first answer replaced it and the second, the one the reader wanted, was thrown away.
 * Everything on the table is bound by delegation, so the copy works as the original does.
 *
 * @param {HTMLElement} table
 * @returns {HTMLElement} The copy, now on the page.
 */
const supersede = table => {
    const copy = table.cloneNode(true);
    clearOverlay(copy);
    table.replaceWith(copy);

    return copy;
};

/**
 * Build the function that brings the table in line with the filter controls.
 *
 * The controls stay usable throughout, and the newest choice wins: every new one supersedes the
 * request before it. A choice already on its way, or already drawn, asks nothing again. After a
 * failure the next call always asks, because core has recorded the filters on the table and would
 * find nothing changed.
 *
 * @param {HTMLElement} root
 * @returns {Function} Returns a promise that never rejects, resolved when the choice is settled.
 */
const createApply = root => {
    let wanted = JSON.stringify(readValues(root));
    let failed = null;
    let settled = Promise.resolve();

    /*
     * Core recorded the choice on the table before the request failed, so the next page or column the
     * reader asks for draws the rows of that choice, and the message would then be wrong. A control
     * changed since has an answer of its own on the way, which decides.
     */
    const forgetFailure = () => {
        if (failed !== null && failed === JSON.stringify(readValues(root))) {
            wanted = failed;
            failed = null;
            showFailure(root, false);
        }
    };
    root.addEventListener(Events.tableContentRefreshed, forgetFailure);

    return () => {
        const values = readValues(root);
        const choice = JSON.stringify(values);
        const current = root.querySelector(SELECTORS.table);
        updateClearButton(root, values);

        if (!current || choice === wanted) {
            return settled;
        }

        wanted = choice;
        const table = supersede(current);

        settled = setFilters(table, buildFilterset(values), false)
            .then(() => refreshTableContent(table))
            .then(() => {
                if (choice === wanted) {
                    failed = null;
                    showFailure(root, false);
                }
                return null;
            })
            .catch(() => {
                // A table no longer on the page was superseded, and its failure is nobody's.
                if (table.isConnected) {
                    wanted = null;
                    failed = choice;
                    clearOverlay(table);
                    showFailure(root, true);
                }
                return null;
            });

        return settled;
    };
};

/**
 * Keep the keyboard where the reader was after they turn the page of the list.
 *
 * Core replaces the whole table with the answer, the page link just pressed included, and the focus
 * falls to the top of the document. It goes to the link of the page now shown, in the same bar.
 *
 * @param {HTMLElement} root
 */
const keepPageFocus = root => {
    const barsOf = container => Array.from(container.querySelectorAll(SELECTORS.pageBar));
    let pressed = -1;

    root.addEventListener('click', event => {
        const link = event.target.closest(SELECTORS.pageLink);
        pressed = link ? barsOf(root).indexOf(link.closest(SELECTORS.pageBar)) : -1;
    });

    const restorePageFocus = event => {
        const bar = barsOf(event.target)[pressed];
        pressed = -1;
        // Not a page turn, or the reader has gone on to another control meanwhile.
        if (!bar || document.activeElement !== document.body) {
            return;
        }
        bar.querySelector(SELECTORS.currentPage).focus({preventScroll: true});
    };
    root.addEventListener(Events.tableContentRefreshed, restorePageFocus);
};

export const init = () => {
    const root = document.querySelector(SELECTORS.root);

    if (!root) {
        return;
    }

    /*
     * A page can arrive already filtered: managenotice.php accepts the filter values as URL
     * parameters. The controls render that state server side, but the clear button is hidden in the
     * template, so its visibility is decided here.
     *
     * Not an applied filter: the filterset built here need not list its keys in PHP's order, so core's
     * string comparison could see a change and fire a needless request on every page load.
     */
    updateClearButton(root, readValues(root));

    const applyFilters = createApply(root);
    keepPageFocus(root);
    let debounce = null;
    let debouncePending = null;

    root.addEventListener('input', event => {
        const control = event.target.closest(SELECTORS.filter);
        if (!control || control.tagName !== 'INPUT') {
            return;
        }

        window.clearTimeout(debounce);

        /*
         * The wait itself is registered as pending work, not just the request that follows it.
         * setFilters() registers its own, but the debounce window is a gap where nothing is in
         * flight and the page looks idle — long enough for anything watching for quiescence to
         * conclude the list had already settled and read the previous rows.
         */
        if (!debouncePending) {
            debouncePending = new Pending('local_awareness/manage_list:filter');
        }

        debounce = window.setTimeout(() => {
            const pending = debouncePending;
            debouncePending = null;

            applyFilters()
                .then(() => pending.resolve())
                .catch(() => null);
        }, DEBOUNCE_MS);
    });

    root.addEventListener('change', event => {
        if (event.target.closest(SELECTORS.filter)) {
            applyFilters();
        }
    });

    /*
     * Delegated, because one of these buttons lives inside the table's own empty state and is
     * replaced wholesale every time the table refreshes.
     */
    root.addEventListener('click', event => {
        if (event.target.closest(SELECTORS.retry)) {
            applyFilters();
            return;
        }
        if (!event.target.closest(SELECTORS.clear)) {
            return;
        }

        event.preventDefault();
        // The button pressed is about to go, from the bar or with the empty list, and the focus with it.
        root.querySelector(SELECTORS.filter).focus();
        root.querySelectorAll(SELECTORS.filter).forEach(control => {
            control.value = '';
        });
        applyFilters();
    });
};
