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
 *  1. {@see self::write()} adds what the new notice needs and the old one does not show: files under
 *     paths its areas do not hold yet, and slides parked under the negative of the notice's id, which
 *     no reader's query matches.
 *  2. Then the rows change together, in one transaction: links, slides and the notice. No file and no
 *     external call is inside it.
 *  3. {@see self::tidy()} removes what only the old notice used.
 *
 * A save that ends before the second step leaves the old notice as it was; one that ends after it leaves
 * the new one, and at most something unused, which the next save or a deletion removes.
 *
 * What cannot be both is a file whose path stays and whose content changes: a picture uploaded again
 * under the same name, or the background image, of which a notice has one. Those are replaced by
 * tidy(), right after the rows and in one statement, so for that moment the new text is shown with the
 * old picture and never with none.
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
     * @param \stdClass $rows The slide rows, as helper::slide_rows() read them.
     */
    public function __construct(
        /** @var awareness The stored notice. */
        private readonly awareness $notice,
        /** @var \stdClass The notice's columns as submitted. */
        private readonly \stdClass $data,
        /** @var \stdClass The slide rows. */
        private readonly \stdClass $rows,
    ) {
        $this->noticeid = (int) $notice->get('id');
    }

    /**
     * A submitted text as it is stored: every file it shows named by its place in the notice.
     *
     * A picture pasted from another editor names that editor's draft area. It is copied into this one
     * first, as core does when it saves the area, so that no draft address is left in the text.
     *
     * @param string $content The text the content editor posted.
     * @return string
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
     * Store the new notice, leaving in place what only the old one used.
     *
     * @return void
     * @throws \Throwable Whatever stopped it, with the old notice as it was.
     */
    public function write(): void {
        global $DB;

        try {
            $this->add_files('content', \local_awareness\helper::get_file_editor_options());
            $this->add_files('bgimage', self::ONE_IMAGE);
            if (isset($this->drafts['bgimage'])) {
                $this->data->bgimage = (int) file_get_draft_area_info($this->drafts['bgimage'])['filecount'] > 0 ? 1 : 0;
            }
            $this->prepare_slides();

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
     * Add the files of a submitted draft area whose path the notice's area does not hold yet.
     *
     * The limits of the area are applied by {@see self::settle_files()}, which leaves in it what core
     * would. A file that is only a reference to another is left to it as well.
     *
     * @param string $filearea The area, keyed by the notice; its name is the form element's too.
     * @param array $options The area's options.
     * @return void
     */
    private function add_files(string $filearea, array $options): void {
        global $USER;

        $draftid = (int) file_get_submitted_draft_itemid($filearea);
        if ($draftid <= 0) {
            return;
        }
        $this->drafts[$filearea] = $draftid;

        $fs = get_file_storage();
        $usercontext = \context_user::instance($USER->id);
        $files = array_values($fs->get_area_files($usercontext->id, 'user', 'draft', $draftid, 'id', false));
        if ($options['maxfiles'] > 0) {
            $files = array_slice($files, 0, $options['maxfiles']);
        }
        foreach ($files as $file) {
            $place = [
                'contextid' => \context_system::instance()->id,
                'component' => 'local_awareness',
                'filearea' => $filearea,
                'itemid' => $this->noticeid,
                'filepath' => $file->get_filepath(),
                'filename' => $file->get_filename(),
            ];
            if ($file->is_external_file() || $fs->file_exists(...array_values($place))) {
                continue;
            }
            // A draft file keeps its source beside other things; the stored one keeps the source.
            $source = unserialize_object($file->get_source() ?? '');
            $this->added[] = $fs->create_file_from_storedfile(
                $place + ['timemodified' => time()] + (isset($source->source) ? ['source' => $source->source] : []),
                $file
            );
        }
    }

    /**
     * Leave an area with what core leaves in it, taking no file away that the new notice shows.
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
        global $USER;

        $contextid = \context_system::instance()->id;
        $usercontext = \context_user::instance($USER->id);
        foreach (get_file_storage()->get_area_files($usercontext->id, 'user', 'draft', $draftid, 'id', false) as $file) {
            $source = unserialize_object($file->get_source() ?? '');
            if (!is_object($source) || !isset($source->source)) {
                $source = (object) ['source' => is_object($source) ? '' : (string) $file->get_source()];
            }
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
        file_save_draft_area_files(
            $draftid,
            $contextid,
            'local_awareness',
            $filearea,
            $this->noticeid,
            $filearea === 'content' ? \local_awareness\helper::get_file_editor_options() : self::ONE_IMAGE
        );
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

        $indexes = array_keys($captions + $links + $drafts);
        sort($indexes);
        foreach ($indexes as $i) {
            // The form refuses a caption this would change, but not on the rows a layout other than the carousel hides.
            $caption = trim(clean_param((string) ($captions[$i] ?? ''), PARAM_TEXT));
            $link = trim((string) ($links[$i] ?? ''));
            $draftid = (int) ($drafts[$i] ?? 0);
            $hasimage = $draftid > 0 && (int) file_get_draft_area_info($draftid)['filecount'] > 0;
            if ($caption === '' && $link === '' && !$hasimage) {
                continue;
            }

            $values = ['videourl' => $link === '' ? null : $link, 'caption' => $caption === '' ? null : $caption];
            $slide = $existing[(int) ($ids[$i] ?? 0)] ?? null;
            if ($slide === null || self::picture_changes($slide, $draftid, $link !== '')) {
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
     * @param bool $haslink Whether the row shows a video, which leaves no place for a picture.
     * @return bool
     */
    private static function picture_changes(slide $slide, int $draftid, bool $haslink): bool {
        global $USER;

        $stored = $slide->get_image();
        if ($draftid <= 0) {
            return $stored !== null && $haslink;
        }
        $describe = static fn(\stored_file $file): array => [
            $file->get_filepath(), $file->get_filename(), $file->get_contenthash(), $file->get_author(), $file->get_license(),
        ];
        $usercontext = \context_user::instance($USER->id);
        $files = get_file_storage()->get_area_files($usercontext->id, 'user', 'draft', $draftid, 'id', false);

        return array_map($describe, array_values($files)) !== ($stored === null ? [] : [$describe($stored)]);
    }

    /**
     * Change the rows: the links of the text, the slides and their order, and the notice with its text.
     *
     * @return void
     */
    private function write_rows(): void {
        if (isset($this->data->content)) {
            $this->data->content = $this->tag_links($this->data->content);
        }

        $order = 0;
        foreach ($this->shown as ['slide' => $slide, 'values' => $values]) {
            $slide->set_many($values + ['noticeid' => $this->noticeid, 'sortorder' => $order++]);
            $slide->update();
        }
        foreach (slide::for_notice($this->noticeid) as $slide) {
            if (!isset($this->shown[(int) $slide->get('id')])) {
                $slide->set('noticeid', -$this->noticeid);
                $slide->update();
            }
        }

        awareness::update_notice_data($this->notice, $this->data);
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
        $dom = content_links::document($content);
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
            // The page opened gets no handle on this one and no referrer, whatever else the author set.
            $rel = preg_split('/\s+/', strtolower($node->getAttribute('rel')), -1, PREG_SPLIT_NO_EMPTY);
            $node->setAttribute('rel', implode(' ', array_unique(array_merge($rel, ['noopener', 'noreferrer']))));
        }
        $this->unusedlinks = array_keys($unused);

        return $dom->saveHTML();
    }

    /**
     * Remove what this save added, because it did not get to the rows.
     *
     * Tidiness only: none of it is shown to anybody. What stopped the save is what the author has to be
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
