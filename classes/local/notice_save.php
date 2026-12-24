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

use local_awareness\helper;
use local_awareness\persistent\awareness;
use local_awareness\persistent\linkhistory;
use local_awareness\persistent\noticelink;
use local_awareness\persistent\slide;

/**
 * One save of a stored notice: its row, its links, its slides and its files.
 *
 * Readers go on being served the notice while it is saved, so it is whole at every moment, the old one
 * or the new one:
 *
 *  1. {@see self::write()} adds what the new notice needs, parked: files under paths its areas do not hold
 *     yet, with a sort order below zero, and slides under the negative of the notice's id. What is parked
 *     is stored and is not the notice's: no reader's query, no address and no editor gives it.
 *  2. Then the rows change together, in one transaction: links, slides, the notice, and which files are
 *     parked, the old notice's from now on. No file's content and no external call is inside it.
 *  3. {@see self::tidy()} removes what is parked.
 *
 * A save that ends before the second step leaves the old notice as it was, and one that ends after it
 * leaves the new one. What either leaves parked goes with the next save that ends, or with the notice.
 *
 * What cannot be both is a file whose path stays and whose content changes: a picture uploaded again
 * under the same name. It is replaced by tidy(), right after the rows and in its place, so for that
 * moment, or until the author uploads it again if the save ends there, the new text is shown with the old
 * picture and never with none.
 *
 * The caller holds the notice's lock from the read of the row to the end of tidy().
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notice_save {
    /** The options of an area that holds one picture. */
    private const ONE_IMAGE = ['maxfiles' => 1, 'accepted_types' => ['image']];

    /** The sort order of a stored file that is not the notice's: added by a save that has not got to it, or left by one. */
    private const PARKED = -1;

    /** @var int The notice's id. */
    private readonly int $noticeid;

    /** @var array File area => the draft area it is saved from, for the areas keyed by the notice. */
    private array $drafts = [];

    /** @var \stored_file[] The files step 1 added. */
    private array $added = [];

    /** @var array The slides to show, in order: each a slide with what the submission says of it. */
    private array $shown = [];

    /** @var int[] The links the old text had and the new one has not. */
    private array $unusedlinks = [];

    /**
     * Constructor.
     *
     * @param awareness $notice The stored notice, read under its lock.
     * @param \stdClass $data The notice's columns as submitted, the text as {@see self::stored_text()} gives it.
     * @param \stdClass|null $rows The slide rows, as helper::slide_rows() read them; null leaves the slides alone.
     * @param int[] $removed The slides to take out when there are no rows to tell it.
     */
    public function __construct(
        /** @var awareness The stored notice. */
        private readonly awareness $notice,
        /** @var \stdClass The notice's columns as submitted. */
        private readonly \stdClass $data,
        /** @var \stdClass|null The slide rows; null leaves the slides alone. */
        private readonly ?\stdClass $rows,
        /** @var int[] The slides to take out when there are no rows. */
        private readonly array $removed = [],
    ) {
        $this->noticeid = (int) $notice->get('id');
    }

    /**
     * A submitted text as it is stored: every file it shows named by its place in the notice.
     *
     * A picture pasted from another editor of the same author names that editor's draft area. It is copied
     * into this one first, as core does when it saves the area. The address of somebody else's draft file
     * stays as it was typed: core copies nothing from there, and nobody but its owner can open it.
     *
     * @param string $content The text the content editor posted.
     * @return string
     * @throws \file_exception When a pasted file cannot be copied: it is gone, or it was in a folder.
     */
    public static function stored_text(string $content): string {
        global $USER;

        $draftid = (int) file_get_submitted_draft_itemid('content');
        if ($draftid <= 0) {
            return $content;
        }
        $content = file_merge_draft_areas($draftid, \context_user::instance($USER->id)->id, $content);

        return file_rewrite_urls_to_pluginfile($content, $draftid);
    }

    /**
     * Whether a stored file is the notice's, and not one a save has parked.
     *
     * @param \stored_file $file A file of one of the notice's areas.
     * @return bool
     */
    public static function is_the_notices(\stored_file $file): bool {
        return (int) $file->get_sortorder() >= 0;
    }

    /**
     * Open one of the notice's areas for its editor, as file_prepare_draft_area() does, without what is parked.
     *
     * @param string $filearea The area, keyed by the notice.
     * @param int $draftid The draft area submitted, left as it is; 0 to open a new one.
     * @param int $noticeid The notice; 0 for a new one.
     * @param string|null $text The stored text, for its files' addresses.
     * @return array The draft area, and the text with the addresses it has there.
     */
    public static function open_area(string $filearea, int $draftid, int $noticeid, ?string $text = null): array {
        $opens = $draftid <= 0;
        $text = file_prepare_draft_area(
            $draftid,
            \context_system::instance()->id,
            'local_awareness',
            $filearea,
            $noticeid > 0 ? $noticeid : null,
            self::options($filearea),
            $text
        );
        if ($opens) {
            foreach (self::draft_files($draftid) as $file) {
                if (!self::is_the_notices($file)) {
                    $file->delete();
                }
            }
        }

        return [$draftid, $text];
    }

    /**
     * The files of a submitted draft area that the area it is saved to takes, by core's own rules.
     *
     * Asked before anything is stored: core leaves out what is over the limits when it saves the area,
     * and by then the notice would already count on it.
     *
     * @param string $filearea The area it is saved to.
     * @param int $draftid The draft area; 0 for none.
     * @return \stored_file[]
     */
    public static function accepted_files(string $filearea, int $draftid): array {
        if ($draftid <= 0) {
            return [];
        }
        $options = self::options($filearea);
        $context = \context_system::instance();
        $maxbytes = (int) ($options['maxbytes'] ?? 0);

        $accepted = [];
        foreach (self::draft_files($draftid) as $file) {
            if (empty($options['subdirs']) && $file->get_filepath() !== '/') {
                continue;
            }
            if ($maxbytes > 0 && $file->get_filesize() > $maxbytes) {
                // The uploader's own limit, as core asks it: some may go over any.
                $limit = get_user_max_upload_file_size($context, $maxbytes, 0, 0, $file->get_userid());
                if ($limit != USER_CAN_IGNORE_FILE_SIZE_LIMITS) {
                    continue;
                }
            }
            if ($options['maxfiles'] > 0 && count($accepted) >= $options['maxfiles']) {
                break;
            }
            $accepted[] = $file;
        }

        return $accepted;
    }

    /**
     * The files of a draft area of the current user, in the order core saves them.
     *
     * @param int $draftid The draft area.
     * @return \stored_file[]
     */
    private static function draft_files(int $draftid): array {
        global $USER;

        $contextid = \context_user::instance($USER->id)->id;

        return array_values(get_file_storage()->get_area_files($contextid, 'user', 'draft', $draftid, 'id', false));
    }

    /**
     * The options of one of the plugin's file areas.
     *
     * @param string $filearea The area.
     * @return array
     */
    private static function options(string $filearea): array {
        return $filearea === 'content' ? helper::get_file_editor_options() : self::ONE_IMAGE;
    }

    /**
     * Store the new notice, leaving in place what only the old one used.
     *
     * @return void
     * @throws \Throwable Whatever stopped it, with the old notice as it was.
     */
    public function write(): void {
        global $DB;

        try {
            $this->add_files('content');
            $this->add_files('bgimage');
            /*
             * Whether there is a background picture, never the draft area the form gives under that name. A
             * layout without one hides the field, the browser posts nothing, and the notice keeps what it has.
             */
            unset($this->data->bgimage);
            if (isset($this->drafts['bgimage'])) {
                $this->data->bgimage = self::accepted_files('bgimage', $this->drafts['bgimage']) === [] ? 0 : 1;
            }
            if ($this->rows !== null) {
                $this->prepare_slides();
            }

            $transaction = $DB->start_delegated_transaction();
            try {
                $this->write_rows();
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } catch (\Throwable $e) {
            $this->take_back();
            throw $e;
        }

        // Dropped inside the transaction too, when a reader could still put the old row back.
        awareness::purge_caches();
    }

    /**
     * Remove what only the old notice used, and replace the files whose path did not change.
     *
     * @return void
     */
    public function tidy(): void {
        foreach ($this->drafts as $filearea => $draftid) {
            $this->settle_files($filearea, $draftid);
        }
        /*
         * History first: every consumer inner-joins history to the links table, so orphaned history
         * rows would be invisible to every report and impossible to clear. A deletion does the same.
         */
        linkhistory::delete_link_history($this->unusedlinks);
        noticelink::delete_links($this->unusedlinks);
        // The slides the new notice has not, and any that a save which did not end left parked.
        slide::delete_for_notice(-$this->noticeid);
    }

    /**
     * Add, parked, the files of a submitted draft area whose path the notice does not have yet.
     *
     * A file that is only a reference to another is left to {@see self::settle_files()}.
     *
     * @param string $filearea The area, keyed by the notice; its name is the form element's too.
     * @return void
     */
    private function add_files(string $filearea): void {
        $draftid = (int) file_get_submitted_draft_itemid($filearea);
        if ($draftid <= 0) {
            return;
        }
        $this->drafts[$filearea] = $draftid;

        $fs = get_file_storage();
        foreach (self::accepted_files($filearea, $draftid) as $file) {
            $place = [
                'contextid' => \context_system::instance()->id,
                'component' => 'local_awareness',
                'filearea' => $filearea,
                'itemid' => $this->noticeid,
                'filepath' => $file->get_filepath(),
                'filename' => $file->get_filename(),
            ];
            $there = $fs->get_file(...array_values($place));
            if ($file->is_external_file() || ($there && self::is_the_notices($there))) {
                continue;
            }
            if ($there) {
                // Left there by a save that did not end, with the content it had then.
                $there->delete();
            }
            // A draft file keeps its source beside other things; the stored one keeps the source.
            $source = unserialize_object($file->get_source() ?? '');
            $this->added[] = $fs->create_file_from_storedfile(
                $place + ['timemodified' => time(), 'sortorder' => self::PARKED, 'source' => $source->source ?? null],
                $file
            );
        }
    }

    /**
     * Make the submitted files the notice's, and park the ones it had and has no more.
     *
     * @return void
     */
    private function switch_files(): void {
        foreach ($this->drafts as $filearea => $draftid) {
            $paths = [];
            foreach (self::accepted_files($filearea, $draftid) as $file) {
                $paths[$file->get_filepath() . $file->get_filename()] = true;
            }
            $contextid = \context_system::instance()->id;
            $files = get_file_storage()->get_area_files($contextid, 'local_awareness', $filearea, $this->noticeid, 'id', false);
            foreach ($files as $file) {
                $stays = isset($paths[$file->get_filepath() . $file->get_filename()]);
                if ($stays !== self::is_the_notices($file)) {
                    $file->set_sortorder($stays ? 0 : self::PARKED);
                }
            }
        }
    }

    /**
     * Leave an area with what core leaves in it, parked files gone, taking none away that the notice shows.
     *
     * Core's own save removes a file and adds it again when the draft one was uploaded rather than
     * opened from the area, which is every file {@see self::add_files()} added and every picture
     * uploaded again under its old name. A draft file that says it was opened from there is updated in
     * place instead, so each one is made to say so.
     *
     * @param string $filearea The area.
     * @param int $draftid The draft area it is saved from.
     * @return void
     */
    private function settle_files(string $filearea, int $draftid): void {
        $contextid = \context_system::instance()->id;
        foreach (self::draft_files($draftid) as $file) {
            $source = unserialize_object($file->get_source() ?? '');
            $source->source ??= '';
            $source->original = \file_storage::pack_reference([
                'contextid' => $contextid,
                'component' => 'local_awareness',
                'filearea' => $filearea,
                'itemid' => $this->noticeid,
                'filename' => $file->get_filename(),
                'filepath' => $file->get_filepath(),
            ]);
            $file->set_source(serialize($source));
        }
        $options = self::options($filearea);
        file_save_draft_area_files($draftid, $contextid, 'local_awareness', $filearea, $this->noticeid, $options);
    }

    /**
     * Decide which slides the notice will show, and park the ones it does not have yet.
     *
     * Rows are matched to existing slides by their hidden id; a row with an id the notice does not
     * own becomes a new slide rather than an edit of somebody else's. A row with no image, no link and
     * no caption is not a slide and is not saved; an existing slide whose row is gone goes with its
     * file. The draft ids are read from the submitted array: the core helper cannot address a repeated
     * file picker.
     *
     * A slide whose picture changes is a new slide: the picture is filed under the slide's id, and the
     * old one is shown until the rows change.
     *
     * @return void
     */
    private function prepare_slides(): void {
        $existing = [];
        foreach (slide::for_notice($this->noticeid) as $slide) {
            $existing[(int) $slide->get('id')] = $slide;
        }

        $captions = (array) ($this->rows->slide_caption ?? []);
        $links = (array) ($this->rows->slide_videourl ?? []);
        $drafts = (array) ($this->rows->slide_image ?? []);
        $ids = (array) ($this->rows->slide_id ?? []);
        $media = (array) ($this->rows->slide_media ?? []);

        $indexes = array_keys($captions + $links + $drafts);
        sort($indexes);
        foreach ($indexes as $i) {
            // The form refuses a caption this would change; a caller without one is given what core keeps.
            $caption = trim(clean_param((string) ($captions[$i] ?? ''), PARAM_TEXT));
            $link = trim((string) ($links[$i] ?? ''));
            $draftid = (int) ($drafts[$i] ?? 0);
            $hasimage = self::accepted_files(slide::FILEAREA, $draftid) !== [];
            if ($caption === '' && $link === '' && !$hasimage) {
                continue;
            }

            $values = ['videourl' => $link === '' ? null : $link, 'caption' => $caption === '' ? null : $caption];
            $slide = $existing[(int) ($ids[$i] ?? 0)] ?? null;
            // Rows that do not say what the slide shows are read as they always were: a link makes it a video.
            $isvideo = isset($media[$i]) ? $media[$i] === slide::MEDIA_VIDEO : $link !== '';
            if ($slide === null || self::picture_changes($slide, $draftid, $isvideo)) {
                $slide = new slide(0, (object) (['noticeid' => -$this->noticeid] + $values));
                $slide->create();
                if ($hasimage) {
                    file_save_draft_area_files(
                        $draftid,
                        \context_system::instance()->id,
                        'local_awareness',
                        slide::FILEAREA,
                        (int) $slide->get('id'),
                        self::ONE_IMAGE
                    );
                }
            }
            $this->shown[(int) $slide->get('id')] = ['slide' => $slide, 'values' => $values];
        }
    }

    /**
     * Whether a submitted row gives a stored slide another picture, or takes the one it has.
     *
     * @param slide $slide The slide.
     * @param int $draftid The row's draft area; 0 when the row carries no picture field.
     * @param bool $isvideo Whether the row shows a video, which leaves no place for a picture.
     * @return bool
     */
    private static function picture_changes(slide $slide, int $draftid, bool $isvideo): bool {
        $stored = $slide->get_image();
        if ($draftid <= 0) {
            return $stored !== null && $isvideo;
        }
        $describe = static fn(\stored_file $file): array => [
            $file->get_filepath(), $file->get_filename(), $file->get_contenthash(), $file->get_author(), $file->get_license(),
        ];
        $files = self::accepted_files(slide::FILEAREA, $draftid);

        return array_map($describe, $files) !== ($stored === null ? [] : [$describe($stored)]);
    }

    /**
     * Change the rows: the links of the text, the slides and their order, whose the files are, and the
     * notice with its text.
     *
     * @return void
     */
    private function write_rows(): void {
        if (isset($this->data->content)) {
            $this->data->content = $this->tag_links($this->data->content);
        }

        $this->switch_slides();
        $this->switch_files();
        awareness::update_notice_data($this->notice, $this->data);
    }

    /**
     * Make the slides to show the notice's, in their order, and park the ones it had and has no more.
     *
     * Without rows every slide stays but the ones named as removed. Either way what is parked is looked for
     * among the notice's own slides, never by an id from outside.
     *
     * @return void
     */
    private function switch_slides(): void {
        $order = 0;
        foreach ($this->shown as ['slide' => $slide, 'values' => $values]) {
            $slide->set_many($values + ['noticeid' => $this->noticeid, 'sortorder' => $order++]);
            $slide->update();
        }
        foreach (slide::for_notice($this->noticeid) as $slide) {
            $id = (int) $slide->get('id');
            $goes = $this->rows === null ? in_array($id, $this->removed, true) : !isset($this->shown[$id]);
            if ($goes) {
                $slide->set('noticeid', -$this->noticeid);
                $slide->update();
            }
        }
    }

    /**
     * Register the links in the text for click tracking.
     *
     * Every anchor gets data-linkid and target="_blank"; links the text no longer carries are left for
     * {@see self::tidy()}, which removes them with their history.
     *
     * @param string $content The text.
     * @return string The text with its anchors tagged.
     */
    private function tag_links(string $content): string {
        if (trim($content) === '') {
            return $content;
        }

        /*
         * The content is stored as authored; resolving file URLs and running the text filters
         * belong to render time (see helper::render_content()). Doing either here would bake in
         * absolute URLs that break when wwwroot changes and freeze a multilang notice into the
         * author's language for every reader.
         */
        $dom = html_fragment::parse($content);
        $unused = noticelink::get_notice_link_records($this->noticeid);

        foreach ($dom->getElementsByTagName('a') as $node) {
            $link = content_links::read($node);
            $link->noticeid = $this->noticeid;

            // Create new or reuse link.
            $linkid = (int) noticelink::create_new_link($link)->get('id');
            unset($unused[$linkid]);

            // ID to use for link tracking in javascript.
            $node->setAttribute('data-linkid', $linkid);
            $node->setAttribute('target', '_blank');
            if ($node->hasAttribute('href')) {
                // Without the white space around it, which the parser would encode as part of the address.
                $node->setAttribute('href', $link->link);
            }
            // The page opened gets no handle on this one and no referrer, whatever else the author set.
            $rel = preg_split('/\s+/', strtolower($node->getAttribute('rel')), -1, PREG_SPLIT_NO_EMPTY);
            $node->setAttribute('rel', implode(' ', array_unique(array_merge($rel, ['noopener', 'noreferrer']))));
        }
        $this->unusedlinks = array_keys($unused);

        return html_fragment::html($dom);
    }

    /**
     * Remove what this save added, because it did not get to the rows.
     *
     * Tidiness only: it is parked, so nobody is given any of it. What stopped the save is what the author has to be
     * told, so a failure here is not raised over it.
     *
     * @return void
     */
    private function take_back(): void {
        try {
            foreach ($this->added as $file) {
                $file->delete();
            }
            slide::delete_for_notice(-$this->noticeid);
        } catch (\Throwable $e) {
            debugging('local_awareness left unused files of notice ' . $this->noticeid . ': ' . $e->getMessage());
        }
    }
}
