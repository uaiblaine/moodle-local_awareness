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
     * Whether two addresses are the same one, each spelled its own way.
     *
     * The parser percent-encodes an address when it writes the text back, so the one an author typed
     * comes back in another spelling. What is encoded already is left as it is: "%2F" is not "/".
     *
     * @param string $one An address.
     * @param string $other Another.
     * @return bool
     */
    public static function same_address(string $one, string $other): bool {
        return self::encoded($one) === self::encoded($other);
    }

    /**
     * An address with every byte encoded but the ones no parser encodes.
     *
     * @param string $address The address.
     * @return string
     */
    private static function encoded(string $address): string {
        return preg_replace_callback(
            '~[^A-Za-z0-9\-_.!\~*\'()@/:=?;#%&,+]~',
            static fn(array $byte): string => rawurlencode($byte[0]),
            $address
        );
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

        return array_map(self::read(...), iterator_to_array(html_fragment::parse($content)->getElementsByTagName('a'), false));
    }
}
