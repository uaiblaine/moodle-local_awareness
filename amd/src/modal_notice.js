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
 * The notice dialogue itself, extending core/modal with the plugin's own controls.
 *
 * Carries the acknowledgement checkbox, the background image and the modal sizing, and routes an
 * outside click or the escape key into the close button so every exit path records the same way.
 *
 * @module     local_awareness/modal_notice
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/modal', 'core/key_codes', 'core/templates', 'core/str', 'local_awareness/carousel'],
    function($, Modal, KeyCodes, Templates, Str, Carousel) {

        var SELECTORS = {
            CLOSE_BUTTON: '[data-action="close"]',
            ACCEPT_BUTTON: '[data-action="accept"]',
            ACK_CHECKBOX: '#awareness-modal-ackcheckbox',
            ACK_CONTAINER: '#awareness-ack-container',
            HEADER_CLOSE: '#awareness-closebtn',
            FOOTER_CLOSE: '#awareness-closebtn-footer',
            NOT_NOW: '#awareness-notnowbtn',
            MEDIA: '[data-region="media"]',
            BAND: '[data-region="band"]',
            VIDEO: '[data-region="video"]',
            CAROUSEL: '[data-region="carousel"]',
            CAROUSEL_ROOT: '[data-region="carousel-root"]',
            PLAYER: '.video-js',
            PLAYING: 'video, audio',
            FRAME: 'iframe',
            BOUNDED: '.mediaplugin [style]'
        };

        var TEMPLATES = {
            VIDEO: 'local_awareness/notice/video',
            CAROUSEL: 'local_awareness/notice/carousel',
            IMAGE: 'local_awareness/notice/image'
        };

        /**
         * The class prefixes the stylesheet reads for the layout, the position and the entrance.
         *
         * The suffixes arrive from the server, already validated, and are written as handed. The
         * three layout lists are hand copies of the awareness persistent's vocabulary, pinned
         * against it by tests/local/motion_contract_test.php.
         */
        var APPEARANCE = {
            TEMPLATE: 'local-awareness-tpl-',
            POSITION: 'local-awareness-pos-',
            ANIMATION: 'local-awareness-anim-',
            FROM: 'local-awareness-from-',
            LARGE: 'modal-lg',
            NONE: 'none',
            // The layouts narrower than, or shaped unlike, core's large dialogue. Mirrors awareness::COMPACT.
            COMPACT: ['card', 'minimal', 'banner', 'image'],
            // The layouts whose author-set width and height apply: every layout neither compact nor fullscreen.
            SIZED: ['classic', 'hero', 'video', 'carousel', 'split'],
            // The layouts that paint the image in the band rather than as a cover. Mirrors awareness::BAND.
            BAND: ['hero', 'split', 'image'],
            // The layouts styles.css draws over their picture, header included: without it they come apart.
            PICTURED: ['hero', 'image'],
            // What those wear instead, as the editor's preview service answers for the image layout.
            PLAIN: 'classic'
        };

        /**
         * The text of a string that arrived as HTML.
         *
         * The title reaches the client already through format_string(), so its ampersands are
         * entities; an alt attribute wants the text, which the template then escapes once. Parsed
         * rather than unescaped by hand, and parsed into a document that runs nothing.
         *
         * @param {String} html The escaped string.
         * @returns {String} Its text.
         */
        var textOf = function(html) {
            var doc = new DOMParser().parseFromString(String(html || ''), 'text/html');
            return doc.body ? doc.body.textContent : '';
        };

        /**
         * Replace the class carrying a prefix with another value of it, or with nothing.
         *
         * @param {jQuery} node The element.
         * @param {String} prefix One of the APPEARANCE prefixes.
         * @param {String|null} value The new suffix, or null to carry none.
         */
        var swapClass = function(node, prefix, value) {
            var classes = (node.attr('class') || '').split(/\s+/).filter(function(name) {
                return name !== '' && name.indexOf(prefix) !== 0;
            });
            if (value) {
                classes.push(prefix + value);
            }
            node.attr('class', classes.join(' '));
        };

        /**
         * Stop whatever is playing inside an element.
         *
         * core/modal's hide() leaves the content alone, so media would keep playing, audibly, in a
         * dialogue no longer on screen. A video.js player is paused through its API when the loader
         * made one; a plain element directly; an iframe cannot be paused from outside, so its source
         * is written back, which reloads it stopped.
         *
         * @param {HTMLElement|undefined} container The element to silence.
         */
        var stopMedia = function(container) {
            if (!container) {
                return;
            }
            container.querySelectorAll(SELECTORS.PLAYER).forEach(function(element) {
                var player = window.videojs && window.videojs.getPlayer ? window.videojs.getPlayer(element) : null;
                if (player && !player.paused()) {
                    player.pause();
                }
            });
            container.querySelectorAll(SELECTORS.PLAYING).forEach(function(element) {
                if (!element.paused) {
                    element.pause();
                }
            });
            container.querySelectorAll(SELECTORS.FRAME).forEach(function(frame) {
                var source = frame.getAttribute('src');
                if (source) {
                    frame.setAttribute('src', source);
                }
            });
        };

        /**
         * Let a player fill the band.
         *
         * The multimedia filter wraps its player in an element carrying an inline max-width, the
         * site's default media width, which no stylesheet rule can outbid without !important.
         *
         * @param {HTMLElement} container The band.
         */
        var unboundMediaWidth = function(container) {
            container.querySelectorAll(SELECTORS.BOUNDED).forEach(function(element) {
                element.style.removeProperty('max-width');
            });
        };

        /**
         * How insistent a notice is. Mirrors the INSISTENCE_* constants on the awareness
         * persistent, which is where the levels are defined and where the mapping to storage
         * lives; the server sends the resolved level, so this file never sees the columns.
         */
        var INSISTENCE = {
            INFORMATIONAL: 0,
            BLOCKING: 1,
            ACKNOWLEDGE: 2
        };

        var ATTRIBUTE = {
            NOTICE_ID: 'data-noticeid',
            CROSS: 'data-cross'
        };

        /**
         * Press the dialogue's close button once, as the reader would.
         *
         * Three buttons match SELECTORS.CLOSE_BUTTON, and jQuery's trigger() clicks every element it
         * holds, so a backdrop click or Escape would otherwise run the close handler three times.
         * The first is enough: whichever path owns the dialogue binds its handler to the selector.
         *
         * @param {ModalNotice} modal The dialogue.
         */
        var pressClose = function(modal) {
            modal.getModal().find(SELECTORS.CLOSE_BUTTON).first().trigger('click');
        };

        var ModalNotice = function(root) {
            var self = Reflect.construct(Modal, [root], ModalNotice);
            self.insistence = INSISTENCE.INFORMATIONAL;
            return self;
        };

        Object.setPrototypeOf(ModalNotice, Modal);
        ModalNotice.prototype = Object.create(Modal.prototype);
        ModalNotice.prototype.constructor = ModalNotice;

        ModalNotice.TYPE = 'local_awareness';
        ModalNotice.TEMPLATE = 'local_awareness/modal_notice';
        ModalNotice.create = Modal.create;

        /**
         * Selector for the dialogue's exit buttons.
         *
         * Matches every data-action="close" button in templates/modal_notice.mustache: the header
         * cross, the footer Close and Not now. A handler bound to it answers any of them, which is
         * how the backdrop and Escape paths reach it through pressClose().
         *
         * @returns {String} A selector matching the modal's close buttons.
         */
        ModalNotice.prototype.getCloseButtonSelector = function() {
            return SELECTORS.CLOSE_BUTTON;
        };

        /**
         * Get the selector of the accept button, by its id.
         * @returns {string}
         */
        ModalNotice.prototype.getAcceptButtonID = function() {
            return '#' + this.getFooter().find(SELECTORS.ACCEPT_BUTTON).attr('id');
        };

        /**
         * Get the selector of the acknowledgement checkbox, by its id.
         * @returns {string}
         */
        ModalNotice.prototype.getAckCheckboxID = function() {
            return SELECTORS.ACK_CHECKBOX;
        };

        /**
         * Set Notice ID to the current modal.
         * @param {Integer} noticeid
         */
        ModalNotice.prototype.setNoticeId = function(noticeid) {
            this.getModal().attr(ATTRIBUTE.NOTICE_ID, noticeid);
        };

        /**
         * Get the current notice id.
         * @returns {*}
         */
        ModalNotice.prototype.getNoticeId = function() {
            return this.getModal().attr(ATTRIBUTE.NOTICE_ID);
        };

        /**
         * Dress the dialogue for how insistent this notice is.
         *
         * Everything it touches is already in the template, so nothing here fetches a string or
         * waits on a promise: the exit buttons for this level are shown and the others hidden.
         *
         *  - Informational  the header cross and a single Close; no Accept, so no acceptance can
         *                   be recorded for a notice that never asked for one.
         *  - Blocking       no cross, Not now beside Accept, and the backdrop refuses clicks.
         *  - Acknowledge    as Blocking, and Accept waits for the checkbox.
         *
         * @param {Number} insistence One of the INSISTENCE values.
         */
        ModalNotice.prototype.setInsistence = function(insistence) {
            var level = parseInt(insistence, 10);
            this.insistence = isNaN(level) ? INSISTENCE.INFORMATIONAL : level;

            var footer = this.getFooter();
            var ackContainer = footer.find(SELECTORS.ACK_CONTAINER);
            var acceptBtn = footer.find(SELECTORS.ACCEPT_BUTTON);
            var checkbox = footer.find(SELECTORS.ACK_CHECKBOX);
            var blocking = this.insistence >= INSISTENCE.BLOCKING;

            this.getModal().find(SELECTORS.HEADER_CLOSE).toggleClass('d-none', blocking);
            footer.find(SELECTORS.FOOTER_CLOSE).toggleClass('d-none', blocking);
            footer.find(SELECTORS.NOT_NOW).toggleClass('d-none', !blocking);
            acceptBtn.toggleClass('d-none', !blocking);

            if (this.insistence >= INSISTENCE.ACKNOWLEDGE) {
                ackContainer.removeClass('d-none');
                acceptBtn.attr('disabled', true);
                checkbox.prop('checked', false);
            } else {
                ackContainer.addClass('d-none');
                acceptBtn.removeAttr('disabled');
            }
        };

        /**
         * Set background image on the modal content area.
         * @param {string} url URL of the background image, or empty to clear.
         */
        ModalNotice.prototype.setBackgroundImage = function(url) {
            var modalContent = this.getModal().find('.modal-content');
            if (url) {
                modalContent.css({
                    'background-image': 'url(' + url + ')',
                    'background-size': 'cover',
                    'background-position': 'center center',
                    'background-repeat': 'no-repeat'
                });
                modalContent.addClass('has-bg-image');
            } else {
                modalContent.css('background-image', '');
                modalContent.removeClass('has-bg-image');
            }
        };

        /**
         * Set custom modal dimensions.
         *
         * The width is handed to the stylesheet, which applies it from Bootstrap's 576px up and never
         * beyond the screen. On a phone the dialogue keeps its own width: there a share of the window
         * is too narrow to read, and Bootstrap does not centre a dialogue narrower than the screen.
         *
         * @param {string} width Custom width (e.g. '600px', '80%', '50vw') or empty for default.
         * @param {string} height Custom height (e.g. '400px', '70%', '50vh') or empty for default.
         */
        ModalNotice.prototype.setModalSize = function(width, height) {
            // The .modal-dialog element itself, so a search for that class inside it finds nothing.
            var modalDialog = this.getModal();
            var modalContent = this.getModal().find('.modal-content');

            modalDialog.css('--local-awareness-width', width || '');
            modalDialog.toggleClass('local-awareness-sized', !!width);

            if (height) {
                modalContent.css('min-height', height);
            } else {
                modalContent.css('min-height', '');
            }
        };


        /**
         * Replace core's listeners with the plugin's own backdrop and Escape handling.
         *
         * A prototype method, not a class field, because the core/modal constructor calls
         * this.registerEventListeners() before a subclass's fields are initialised.
         *
         * None of core's listeners register, so what is missing here matters as much as what is
         * here. Dropped on purpose: core's Escape handler (it calls hide() with no server call, so
         * no dismissal would be recorded), its data-action="hide" handler (this template uses
         * data-action="close") and its focus return on hidden. Not reimplemented: the Tab trap,
         * which core/modal installs from attachToDOM() through FocusLock.trapFocus(), listening
         * for keydown in the capture phase ahead of any handler here.
         */
        ModalNotice.prototype.registerEventListeners = function() {
            var modal = this;

            this.getRoot().on('click', function(e) {
                if (!modal.isVisible()) {
                    return;
                }
                if ($(e.target).closest('[data-region="modal"]').length === 0) {
                    if (modal.insistence >= INSISTENCE.BLOCKING) {
                        // The shake goes on the dialogue, the element carrying `awareness` that styles.css
                        // animates, not on getRoot().
                        var dialog = modal.getModal();
                        dialog.removeClass('jelly-anim');
                        void dialog[0].offsetWidth;
                        dialog.addClass('jelly-anim');
                        return;
                    }
                    pressClose(modal);
                }
            });

            /*
             * Namespaced, so destroy() can take this one listener off again: the previews build a
             * fresh dialogue on every press, and each would otherwise leave a document listener behind.
             */
            this.keyns = 'keydown.local_awareness_' + Math.random().toString(36).slice(2);
            $(document).on(this.keyns, function(e) {
                if (!this.isVisible()) {
                    return;
                }

                if (e.keyCode == KeyCodes.escape) {
                    if (this.insistence >= INSISTENCE.BLOCKING) {
                        e.preventDefault();
                        return;
                    }
                    pressClose(this);
                }
            }.bind(this));
        };

        /**
         * Dress the dialogue as one of the layouts.
         *
         * Swaps the layout class on the dialog, which is .local-awareness-notice, and manages modal-lg itself:
         * the template bakes that class in, so configure({large: true}) is a no-op against it and
         * a compact layout has to take it off by hand, for every notice including the first.
         *
         * @param {String} template One of awareness::TEMPLATES.
         */
        ModalNotice.prototype.setTemplate = function(template) {
            var dialog = this.getModal();
            swapClass(dialog, APPEARANCE.TEMPLATE, template);
            dialog.toggleClass(APPEARANCE.LARGE, APPEARANCE.COMPACT.indexOf(template) === -1);
            /*
             * The image layout keeps its text offscreen as the picture's description, and the
             * dialogue has to say so or a screen reader hears the title twice and the text never.
             * Every other layout reads its body as content, which describedby would double.
             */
            var bodyid = this.getBody().attr('id');
            if (template === 'image' && bodyid) {
                this.getRoot().attr('aria-describedby', bodyid);
            } else {
                this.getRoot().removeAttr('aria-describedby');
            }
            this.template = template;
        };

        /**
         * The layout the dialogue currently wears, which is not the notice's when its picture is missing.
         *
         * @returns {String|undefined}
         */
        ModalNotice.prototype.getTemplate = function() {
            return this.template;
        };

        /**
         * Place the dialogue on the screen.
         *
         * The slide entrance takes its edge from here: a dialogue against the bottom slides up
         * from it, everything else slides down from the top.
         *
         * @param {String} position One of awareness::POSITIONS.
         */
        ModalNotice.prototype.setPosition = function(position) {
            var dialog = this.getModal();
            swapClass(dialog, APPEARANCE.POSITION, position);
            swapClass(dialog, APPEARANCE.FROM, position.indexOf('bottom') === 0 ? 'bottom' : 'top');
            this.position = position;
        };

        /**
         * The position the dialogue currently holds.
         *
         * @returns {String|undefined}
         */
        ModalNotice.prototype.getPosition = function() {
            return this.position;
        };

        /**
         * Play the entrance.
         *
         * Called after show(), not hung off it: core's show() returns early for a dialogue that is
         * already visible, which is every notice after the first, so nothing core emits would fire
         * again. The forced reflow is what lets the same class animate twice, the trick the
         * refused-click shake already relies on; the class is dropped when the entrance ends so
         * that shake can play on the same element later.
         *
         * @param {String} animation One of awareness::ANIMATIONS.
         */
        ModalNotice.prototype.setAnimation = function(animation) {
            var dialog = this.getModal();
            swapClass(dialog, APPEARANCE.ANIMATION, null);
            if (!animation || animation === APPEARANCE.NONE) {
                return;
            }
            void dialog[0].offsetWidth;
            dialog.addClass(APPEARANCE.ANIMATION + animation);
            dialog.one('animationend', function() {
                swapClass(dialog, APPEARANCE.ANIMATION, null);
            });
        };

        /**
         * Give up a layout drawn over its picture, because there is no picture.
         *
         * The dialogue wears the plain layout instead, so the title, the text and the buttons are all
         * in the flow and in sight. Decided by what is there to be drawn, never by the layout's name:
         * only the image layout is refused by the form without a picture, and a stored one can be gone.
         */
        ModalNotice.prototype.losePicture = function() {
            var media = this.getModal().find(SELECTORS.MEDIA);
            media.prop('hidden', true);
            media.find(SELECTORS.BAND).empty().css('background-image', '');
            this.setTemplate(APPEARANCE.PLAIN);
        };

        /**
         * Fill the media band with what the layout draws, or hide it.
         *
         * The hero's image is a band rather than a cover; the video and the slides arrive already
         * rendered by the server, where the multimedia filter runs, and are dropped in through
         * core/templates, whose replaceNodeContents() announces the new nodes to the filters -
         * that announcement is what makes the video.js loader, already on every page, initialise
         * a player it did not render. It is deliberately not announced a second time here.
         *
         * A layout of APPEARANCE.PICTURED is given up when its picture is missing or does not load. The
         * loading is not waited for: the band shows in the site's colour meanwhile, and the entrance
         * would otherwise play late over a dialogue already on screen.
         *
         * @param {Object} notice The payload of one notice, as get_notices returns it.
         * @returns {Promise} Resolved once the band is filled.
         */
        ModalNotice.prototype.setMedia = function(notice) {
            var media = this.getModal().find(SELECTORS.MEDIA);
            var band = media.find(SELECTORS.BAND);
            var video = media.find(SELECTORS.VIDEO);
            var carousel = media.find(SELECTORS.CAROUSEL);
            var pending = [];
            var shown = false;
            var modal = this;
            // The queue reuses the dialogue, so a picture that fails late may belong to an earlier notice.
            var turn = (this.mediaturn || 0) + 1;
            this.mediaturn = turn;
            var lost = function() {
                if (modal.mediaturn === turn) {
                    modal.losePicture();
                }
            };

            stopMedia(media[0]);
            video.empty();
            carousel.empty();
            band.empty();
            band.css('background-image', '');

            // The hero and the split paint the image behind the band; the split shows its panel
            // even without one, in the site's colour, because a panel that comes and goes with
            // the upload would move the text about.
            if ((notice.template === 'hero' || notice.template === 'split') && notice.bgimageurl) {
                band.css('background-image', 'url("' + notice.bgimageurl + '")');
                shown = true;
            }
            if (notice.template === 'split') {
                shown = true;
            }
            // A background that fails says nothing, so the hero's is loaded beside it to hear of it.
            if (notice.template === 'hero' && notice.bgimageurl) {
                var probe = new Image();
                probe.addEventListener('error', lost);
                probe.src = notice.bgimageurl;
            }

            if (notice.template === 'image' && notice.bgimageurl) {
                shown = true;
                pending.push(Templates.render(TEMPLATES.IMAGE, {
                    url: notice.bgimageurl,
                    alt: textOf(notice.title)
                }).then(function(html, js) {
                    Templates.replaceNodeContents(band, html, js);
                    band.find('img').on('error', lost);
                    return null;
                }));
            }

            if (notice.template === 'video' && notice.videohtml) {
                shown = true;
                pending.push(Templates.render(TEMPLATES.VIDEO, {videohtml: notice.videohtml}).then(function(html, js) {
                    Templates.replaceNodeContents(video, html, js);
                    unboundMediaWidth(video[0]);
                    return null;
                }));
            }

            if (notice.template === 'carousel' && notice.slides && notice.slides.length) {
                shown = true;
                var total = notice.slides.length;
                // The slide labels carry numbers, so they are built here from the plain values and
                // printed by the template with double stashes. carousel.js builds the status line
                // from the same key with the same two numbers when a slide changes.
                var requests = [{key: 'carousel:slideof', component: 'local_awareness', param: {index: 1, total: total}}];
                notice.slides.forEach(function(slide, index) {
                    requests.push({key: 'carousel:goto', component: 'local_awareness', param: index + 1});
                    requests.push({
                        key: 'carousel:slideof',
                        component: 'local_awareness',
                        param: {index: index + 1, total: total}
                    });
                });
                pending.push(Str.getStrings(requests).then(function(labels) {
                    return Templates.renderForPromise(TEMPLATES.CAROUSEL, {
                        total: total,
                        statuslabel: labels[0],
                        slides: notice.slides.map(function(slide, index) {
                            return {
                                type: slide.type,
                                html: slide.html,
                                caption: slide.caption,
                                index: index,
                                number: index + 1,
                                first: index === 0,
                                gotolabel: labels[1 + (index * 2)],
                                slideoflabel: labels[2 + (index * 2)]
                            };
                        })
                    });
                }).then(function(rendered) {
                    Templates.replaceNodeContents(carousel, rendered.html, rendered.js);
                    unboundMediaWidth(carousel[0]);
                    Carousel.mount(carousel[0].querySelector(SELECTORS.CAROUSEL_ROOT));
                    return null;
                }));
            }

            media.prop('hidden', !shown);
            if (APPEARANCE.PICTURED.indexOf(notice.template) !== -1 && !notice.bgimageurl) {
                lost();
            }

            return $.when.apply($, pending);
        };

        /**
         * Show the dialogue, recording once how the theme draws its close cross.
         *
         * The template carries a text glyph for a theme whose .btn-close paints no image; Boost's
         * Bootstrap 5 draws the cross as a background image instead. The dialogue appears under
         * whatever theme the page uses, so the computed style decides, and styles.css reads the
         * answer from data-cross: it hides the glyph under an image, and the image layout trades
         * the image for the glyph, which its hover can recolour.
         *
         * Read after core's show(), which attaches the root synchronously, and only on the first
         * call: the queue dresses a reused dialogue before showing it, and the image layout's own
         * rule would then read as Bootstrap 4.
         *
         * @returns {Promise} Core's show() promise.
         */
        ModalNotice.prototype.show = function() {
            var shown = Modal.prototype.show.call(this);
            var dialog = this.getModal();
            if (!dialog.attr(ATTRIBUTE.CROSS)) {
                var button = dialog.find(SELECTORS.HEADER_CLOSE)[0];
                var drawn = button && window.getComputedStyle(button).backgroundImage !== 'none';
                dialog.attr(ATTRIBUTE.CROSS, drawn ? 'image' : 'glyph');
            }
            return shown;
        };

        /**
         * Hide the dialogue, and stop whatever it was playing.
         *
         * A prototype method, so core's own calls to this.hide() (destroy() among them) reach it too.
         * The media is silenced first, while the elements are still there to be paused.
         */
        ModalNotice.prototype.hide = function() {
            stopMedia(this.getRoot()[0]);
            Modal.prototype.hide.call(this);
        };

        /**
         * Remove the dialogue, and the document listener it registered.
         */
        ModalNotice.prototype.destroy = function() {
            stopMedia(this.getRoot()[0]);
            if (this.keyns) {
                $(document).off(this.keyns);
            }
            Modal.prototype.destroy.call(this);
        };

        /**
         * Dress the dialogue for one notice: layout, position, image, size and media.
         *
         * One call for every path that shows a notice - the reader's queue, both previews - because
         * the reused instance needs each of these re-applied per notice; core keeps nothing per
         * show(). The entrance is not here: it plays after show(), from the caller.
         *
         * Call it once the dialogue is attached (after the first show()): the video.js loader looks
         * its player up by id in the document, so a band filled while detached gets no player.
         *
         * @param {Object} notice The payload of one notice, as the web services return it.
         * @returns {Promise} Resolved once the media band is filled.
         */
        ModalNotice.prototype.setAppearance = function(notice) {
            var template = notice.template || 'classic';
            var sized = APPEARANCE.SIZED.indexOf(template) !== -1;
            this.setTemplate(template);
            this.setPosition(notice.position || 'center');
            // The band layouts paint the image in the media region, not as a cover behind everything.
            this.setBackgroundImage(APPEARANCE.BAND.indexOf(template) !== -1 ? '' : (notice.bgimageurl || ''));
            this.setModalSize(sized ? (notice.modal_width || '') : '', sized ? (notice.modal_height || '') : '');

            return this.setMedia(notice);
        };

        return ModalNotice;
    }
);
