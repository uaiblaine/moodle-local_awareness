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

/**
 * A link keeps its identity, and the clicks recorded on it, when its notice is saved again.
 *
 * The parser percent-encodes an address when it writes the text back, so from the second save on the
 * address read from the text is not spelled as the one typed.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_awareness\local\content_links
 * @covers     \local_awareness\helper
 * @covers     \local_awareness\persistent\noticelink
 */
final class link_identity_test extends \advanced_testcase {
    /**
     * An administrator, on a site where a notice can be edited.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('allow_update', 1, 'local_awareness');
    }

    /**
     * Create a notice, and return it as stored.
     *
     * @param string $body The body, as the form sends it.
     * @return awareness
     */
    private function create(string $body): awareness {
        helper::create_new_notice((object) ['title' => 'Notice', 'content' => $body]);
        $notices = awareness::get_records();
        $this->assertCount(1, $notices);

        return reset($notices);
    }

    /**
     * Save a notice with a body, and return it as stored.
     *
     * @param awareness $notice The notice.
     * @param string $body The body, as the form sends it.
     * @return awareness
     */
    private function save(awareness $notice, string $body): awareness {
        helper::update_notice($notice, (object) ['title' => 'Notice', 'content' => $body]);

        return new awareness($notice->get('id'));
    }

    /**
     * The address of each link of a notice, keyed by its id.
     *
     * @param awareness $notice The notice.
     * @return string[]
     */
    private function links(awareness $notice): array {
        return array_column(noticelink::get_notice_link_records($notice->get('id')), 'link', 'id');
    }

    /**
     * Record a click on every link of a notice.
     *
     * @param awareness $notice The notice.
     * @return void
     */
    private function click_every_link(awareness $notice): void {
        global $DB, $USER;

        foreach (array_keys($this->links($notice)) as $id) {
            $DB->insert_record('local_awareness_hlinks_his', ['hlinkid' => $id, 'userid' => $USER->id, 'timecreated' => time()]);
        }
    }

    /**
     * Addresses an author can type.
     *
     * @return array
     */
    public static function addresses_provider(): array {
        return [
            'plain' => ['https://a.example/policy?a=1&b=2#c'],
            'accent' => ['https://a.example/política'],
            'accent in the host' => ['https://política.example/'],
            'space' => ['https://a.example/annual report.pdf'],
            'brackets, as a report filter has' => ['https://a.example/?ids[]=1&f={x}|$y'],
            'backslash and caret' => ['https://a.example/a\b^c'],
            'encoded by the author' => ['https://a.example/pol%C3%ADtica'],
            'encoded in lower case' => ['https://a.example/pol%c3%adtica'],
            'marks no parser touches' => ["https://a.example/it's(1)*!~,;+@"],
            'a file of the notice' => ['@@PLUGINFILE@@/relatório final.pdf'],
        ];
    }

    /**
     * Saving the text the editor was given keeps the link's id and its clicks, save after save.
     *
     * The second link is the control: it is taken out of the text, and goes with its click.
     *
     * @dataProvider addresses_provider
     * @param string $address The address typed.
     * @return void
     */
    public function test_a_link_keeps_its_clicks_when_the_notice_is_saved_again(string $address): void {
        global $DB;

        $control = '<p><a href="https://b.example/gone">gone</a></p>';
        $notice = $this->create('<p><a href="' . s($address) . '">stays</a></p>' . $control);
        $links = $this->links($notice);
        $this->assertSame([$address, 'https://b.example/gone'], array_values($links));
        [$stays, $goes] = array_keys($links);
        $this->click_every_link($notice);

        $body = preg_replace('~<p><a [^>]*>gone</a></p>~', '', $notice->get('content'), -1, $removed);
        $this->assertSame(1, $removed);
        $notice = $this->save($notice, $body);
        $this->assertSame([$stays => $address], $this->links($notice), 'the link was taken for another one');
        $this->assertSame(1, $DB->count_records('local_awareness_hlinks_his', ['hlinkid' => $stays]));
        $this->assertSame(0, $DB->count_records('local_awareness_hlinks_his', ['hlinkid' => $goes]));

        $again = $this->save($notice, $notice->get('content'));
        $this->assertSame([$stays => $address], $this->links($again));
        $this->assertSame($notice->get('content'), $again->get('content'));
        $this->assertSame(1, $DB->count_records('local_awareness_hlinks_his', ['hlinkid' => $stays]));
    }

    /**
     * Addresses that go to different places are different links, on every database.
     *
     * MariaDB's comparison takes "/Policy" for "/policy" and "/é" for "/e".
     *
     * @return void
     */
    public function test_addresses_that_differ_in_case_or_accent_are_different_links(): void {
        $addresses = [
            'https://a.example/policy',
            'https://a.example/Policy',
            'https://a.example/polícy',
            'https://a.example/a/b',
            'https://a.example/a%2Fb',
        ];
        $body = implode('', array_map(static fn(string $address): string => '<p><a href="' . $address . '">x</a></p>', $addresses));

        $notice = $this->create($body);
        $links = $this->links($notice);
        $this->assertSame($addresses, array_values($links));

        $this->assertSame($links, $this->links($this->save($notice, $notice->get('content'))));
    }

    /**
     * White space around an address is no part of it, in the text as in the link.
     *
     * Left in the text it would be encoded, and the reader sent to an address that ends in "%20".
     *
     * @return void
     */
    public function test_white_space_around_an_address_is_not_stored(): void {
        $notice = $this->create('<p><a href=" https://a.example/end ">x</a> <a name="top">y</a></p>');
        $links = $this->links($notice);
        $this->assertContains('https://a.example/end', $links);
        $this->assertStringContainsString('href="https://a.example/end"', $notice->get('content'));
        $this->assertSame(1, substr_count($notice->get('content'), 'href='), 'an anchor without an address was given one');

        $this->assertSame($links, $this->links($this->save($notice, $notice->get('content'))));
    }
}
