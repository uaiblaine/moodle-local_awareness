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
use local_awareness\persistent\noticelink;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A notice's body is stored with the structure its author gave it.
 *
 * Every save parses the body to register its links and stores what the parser writes back. The tests
 * go through the two saves an author has, create and update.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(html_fragment::class)]
#[CoversClass(content_links::class)]
#[CoversClass(notice_save::class)]
final class html_fragment_test extends \advanced_testcase {
    /**
     * Create a notice with a body, and return it as stored.
     *
     * @param string $body The body, as the form sends it.
     * @return awareness
     */
    private function create(string $body): awareness {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('allow_update', 1, 'local_awareness');

        helper::create_new_notice((object) ['title' => 'Notice', 'content' => $body]);
        $notices = awareness::get_records();
        $this->assertCount(1, $notices);

        return reset($notices);
    }

    /**
     * Save a notice again with the body it has, as opening the editor and pressing save does.
     *
     * @param awareness $notice The notice.
     * @return awareness The notice, as stored after the save.
     */
    private function save_again(awareness $notice): awareness {
        helper::update_notice($notice, (object) ['title' => 'Notice', 'content' => $notice->get('content')]);

        return new awareness($notice->get('id'));
    }

    /**
     * Bodies, and how each is stored.
     *
     * Only the spelling may differ: a character outside ASCII and a bare ampersand become entities,
     * and a tag left open is closed where HTML closes it.
     *
     * @return array
     */
    public static function bodies_provider(): array {
        $same = [
            'one element' => '<p>one</p>',
            'several elements' => '<p>one</p><p>two</p><ul><li>three</li></ul><p>four</p>',
            'a heading first' => "<h3>Title</h3>\n<p>body</p>",
            'a division first' => '<div>one</div><p>two</p>',
            'a list first' => '<ul><li>one</li></ul><p>two</p>',
            'a table first' => '<table><tbody><tr><td>one</td></tr></tbody></table><p>two</p>',
            'an image first' => '<img src="@@PLUGINFILE@@/a.png" alt="A"><p>two</p>',
            'a rule first' => '<hr><h3>Title</h3><p>body</p>',
            'a comment first' => '<!-- note --><p>one</p><p>two</p>',
            'plain text' => 'Only words, no element',
            'text before the first element' => 'Before <b>bold</b> after<p>one</p>',
            'text between and after elements' => '<p>one</p>between<p>two</p>after',
            'white space around elements' => "\n<p>one</p>\n\n<p>two</p>\n",
            'white space alone' => " \n",
            'nothing' => '',
        ];

        return array_map(static fn(string $body): array => [$body, $body], $same) + [
            'accents and an emoji' => [
                '<h3>Atenção</h3><p>Héllo 😃 café</p>às 10h',
                '<h3>Aten&ccedil;&atilde;o</h3><p>H&eacute;llo &#128515; caf&eacute;</p>&agrave;s 10h',
            ],
            'an ampersand in plain text' => ['R&D', 'R&amp;D'],
            'paragraphs left open' => ['<p>one<p>two', '<p>one</p><p>two</p>'],
            'an end tag that closes nothing' => ['<h3>one</h3></div><p>two</p>three', '<h3>one</h3><p>two</p>three'],
            'an end tag of the page' => ['<h3>one</h3></body><p>two</p>three', '<h3>one</h3><p>two</p>three'],
        ];
    }

    /**
     * What the author typed is what is stored, at the first save and at the ones after it.
     *
     * @param string $body The body typed.
     * @param string $expected The body stored.
     * @return void
     */
    #[DataProvider('bodies_provider')]
    public function test_a_body_keeps_its_structure(string $body, string $expected): void {
        $notice = $this->create($body);
        $this->assertSame($expected, $notice->get('content'), 'the body was rewritten when the notice was created');

        $notice = $this->save_again($notice);
        $this->assertSame($expected, $notice->get('content'), 'the body was rewritten by a second save');

        $notice = $this->save_again($notice);
        $this->assertSame($expected, $notice->get('content'), 'the body was rewritten by a third save');
    }

    /**
     * The links of every element are registered and tagged, and saving again keeps their identity.
     *
     * The second element is what the rest used to be lost after: a link there was neither stored nor tracked.
     *
     * @return void
     */
    public function test_a_link_in_each_element_is_tagged_in_its_place(): void {
        $notice = $this->create(
            '<h3><a href="https://a.example">one</a></h3>' .
            '<hr>' .
            '<p>See <a href="https://b.example">two</a>.</p>' .
            '<a href="https://c.example">three</a>'
        );

        $ids = [];
        foreach (noticelink::get_notice_link_records($notice->get('id')) as $link) {
            $ids[$link->link] = $link->id;
        }
        $this->assertCount(3, $ids);

        $tag = static fn(string $url): string => '<a href="' . $url . '" data-linkid="' . $ids[$url] .
            '" target="_blank" rel="noopener noreferrer">';
        $expected = '<h3>' . $tag('https://a.example') . 'one</a></h3>' .
            '<hr>' .
            '<p>See ' . $tag('https://b.example') . 'two</a>.</p>' .
            $tag('https://c.example') . 'three</a>';
        $this->assertSame($expected, $notice->get('content'));

        $notice = $this->save_again($notice);
        $this->assertSame($expected, $notice->get('content'), 'a second save changed the text or gave a link another id');
    }

    /**
     * The form measures the links the save will store, those after an image or a rule included.
     *
     * @return void
     */
    public function test_the_form_reads_the_links_of_every_element(): void {
        $links = content_links::all('<hr><p><a href="https://a.example">one</a></p><p><a href="https://b.example">two</a></p>');

        $this->assertSame(['https://a.example', 'https://b.example'], array_column($links, 'link'));
    }
}
