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

/**
 * The links of a notice's text, read one way by the save that stores them and by the check before it.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class content_links {
    /**
     * The text as a document.
     *
     * @param string $content The notice's text; not empty, which the parser refuses.
     * @return \DOMDocument
     */
    public static function document(string $content): \DOMDocument {
        $dom = new \DOMDocument();
        $encoded = mb_encode_numericentity($content, [0x80, 0x10FFFF, 0, ~0], 'UTF-8');
        // Restored below rather than left on: this runs inside a page request, and switching
        // internal error handling on globally silences XML warnings for everything after it.
        $libxmlprevious = libxml_use_internal_errors(true);
        // NOIMPLIED + NODEFDTD keep this a fragment: without them saveHTML() returns a whole
        // document, and the notice body ends up nested inside another <html> when it renders.
        $dom->loadHTML($encoded, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($libxmlprevious);

        return $dom;
    }

    /**
     * What is stored of one link: its words and where it goes.
     *
     * @param \DOMElement $anchor An anchor of the document.
     * @return \stdClass The text and link columns of {@see \local_awareness\persistent\noticelink}.
     */
    public static function read(\DOMElement $anchor): \stdClass {
        return (object) [
            'text' => trim($anchor->nodeValue),
            'link' => trim($anchor->getAttribute('href')),
        ];
    }

    /**
     * Every link of a text, in order.
     *
     * @param string $content The notice's text.
     * @return \stdClass[] As {@see self::read()} gives them.
     */
    public static function all(string $content): array {
        if (trim($content) === '') {
            return [];
        }

        return array_map(self::read(...), iterator_to_array(self::document($content)->getElementsByTagName('a'), false));
    }
}
