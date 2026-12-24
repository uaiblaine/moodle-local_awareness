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
 * A piece of HTML as a document the plugin can edit, and back to the same piece.
 *
 * libxml holds one element at the top of a document. Given a piece with several, it puts the later
 * ones inside the first, and writes none of them back when the first is empty by nature (an image, a
 * rule). So the piece is parsed inside an element of the plugin's own, and only what that element
 * holds is given back.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class html_fragment {
    /**
     * @var string The element around the piece.
     *
     * No HTML element, so that an end tag the piece never opened cannot close it: "</div>" would close a division.
     */
    private const WRAPPER = 'local-awareness-fragment';

    /**
     * Parse a piece of HTML.
     *
     * @param string $html The piece, in UTF-8.
     * @return \DOMDocument For {@see self::html()}, once edited.
     */
    public static function parse(string $html): \DOMDocument {
        $document = new \DOMDocument();
        // As entities, because libxml reads a piece that names no encoding as ISO-8859-1.
        $encoded = mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, ~0], 'UTF-8');
        // Restored below rather than left on: this runs inside a page request, and switching
        // internal error handling on globally silences XML warnings for everything after it.
        $previous = libxml_use_internal_errors(true);
        // The flags keep libxml from adding <html> and <body> around the wrapper, which a stray
        // "</body>" in the piece would close, and the wrapper with it.
        $document->loadHTML(
            '<' . self::WRAPPER . '>' . $encoded . '</' . self::WRAPPER . '>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $document;
    }

    /**
     * The piece of HTML a document holds.
     *
     * The whole document is written and the wrapper cut off, because saveHTML() of one node at a
     * time spells the same characters another way: "é" where the document gives "&eacute;".
     *
     * @param \DOMDocument $document As {@see self::parse()} gave it.
     * @return string
     */
    public static function html(\DOMDocument $document): string {
        $html = $document->saveHTML();
        $open = '<' . self::WRAPPER . '>';
        $start = strpos($html, $open) + strlen($open);

        return substr($html, $start, strrpos($html, '</' . self::WRAPPER . '>') - $start);
    }
}
