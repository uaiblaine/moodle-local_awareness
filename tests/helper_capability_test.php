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

namespace local_awareness;

use local_awareness\external\check_collision;
use local_awareness\external\estimate_audience;
use local_awareness\external\get_estimate;
use local_awareness\external\preview_notice;
use local_awareness\external\search_courses;
use local_awareness\external\search_roles;
use local_awareness\persistent\awareness;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests that every author entry point refuses a user without local/awareness:manage.
 *
 * helper::require_author() is the plugin's only capability gate. The helper's notice writes are
 * called directly by editnotice.php and managenotice.php, so they are pinned here beside the
 * author-side web services rather than only through the external layer.
 *
 * Each case runs the same call twice: once as a plain user expecting the exception, once as a
 * capability holder expecting it to succeed. Without the positive half a test passes when the
 * call fails for any reason at all — a bad argument, a missing config — and would keep passing
 * after the capability check it was written for is deleted.
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversMethod(\local_awareness\helper::class, 'require_author')]
final class helper_capability_test extends \advanced_testcase {
    /**
     * Seed one notice, as admin, outside the code path under test.
     *
     * @return awareness
     */
    private function seed_notice(): awareness {
        $this->setAdminUser();
        helper::create_new_notice((object) [
            'title' => 'Policy update',
            'content' => '<p>Read the policy.</p>',
            'perpetual' => 1,
        ]);

        $notices = array_values(awareness::get_enabled_notices());
        return reset($notices);
    }

    /**
     * The notice writes and the editor's web services, each as a callable taking the seeded notice.
     *
     * @return array
     */
    public static function write_entry_point_provider(): array {
        $formdata = (object) [
            'title' => 'Policy update',
            'content' => '<p>Read the policy.</p>',
            'perpetual' => 1,
        ];

        return [
            'create_new_notice' => [
                static function (awareness $notice) use ($formdata): void {
                    helper::create_new_notice($formdata);
                },
            ],
            'update_notice' => [
                static function (awareness $notice) use ($formdata): void {
                    $data = clone $formdata;
                    $data->id = $notice->get('id');
                    helper::update_notice($notice, $data);
                },
            ],
            'reset_notice' => [
                static function (awareness $notice): void {
                    helper::reset_notice($notice);
                },
            ],
            'enable_notice' => [
                static function (awareness $notice): void {
                    helper::enable_notice($notice);
                },
            ],
            'disable_notice' => [
                static function (awareness $notice): void {
                    helper::disable_notice($notice);
                },
            ],
            'delete_notice' => [
                static function (awareness $notice): void {
                    helper::delete_notice($notice);
                },
            ],
            // The author-side web services, gated by the same helper::require_author().
            'estimate_audience' => [
                static function (awareness $notice): void {
                    estimate_audience::execute(json_encode(['pathmatch' => '/my/']));
                },
            ],
            'get_estimate' => [
                static function (awareness $notice): void {
                    get_estimate::execute('nosuchjob');
                },
            ],
            'check_collision' => [
                static function (awareness $notice): void {
                    check_collision::execute(0, '/my/%', true);
                },
            ],
            'search_courses' => [
                static function (awareness $notice): void {
                    search_courses::execute('Policy');
                },
            ],
            'search_roles' => [
                static function (awareness $notice): void {
                    search_roles::execute('', 0);
                },
            ],
            'preview_notice' => [
                static function (awareness $notice): void {
                    preview_notice::execute(0, 'Policy update', '<p>Read the policy.</p>');
                },
            ],
        ];
    }

    /**
     * The provider holds every notice write of the helper and every service of the editor.
     *
     * Read from the class and from db/services.php, so one added later fails here until it has its case.
     */
    public function test_the_provider_holds_every_author_entry_point(): void {
        $functions = [];
        require(dirname(__DIR__) . '/db/services.php');
        $expected = [];
        foreach ($functions as $definition) {
            // The list's preview accepts the reports verb too, and answers a refusal its own way: preview_external_test.
            if (isset($definition['capabilities']) && !str_contains($definition['capabilities'], ':viewreports')) {
                $expected[] = substr($definition['classname'], (int) strrpos($definition['classname'], '\\') + 1);
            }
        }
        foreach ((new \ReflectionClass(helper::class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if (preg_match('/^(create_new|update|reset|enable|disable|delete)_notice$/', $method->getName())) {
                $expected[] = $method->getName();
            }
        }
        $this->assertGreaterThan(10, count($expected), 'implausibly few entry points found');
        $this->assertEqualsCanonicalizing($expected, array_keys(self::write_entry_point_provider()));
    }

    /**
     * A user without the capability is refused by every write entry point.
     *
     * @param callable $write The write to attempt.
     */
    #[DataProvider('write_entry_point_provider')]
    public function test_write_entry_points_reject_a_user_without_the_capability(callable $write): void {
        $this->resetAfterTest();

        $notice = $this->seed_notice();

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $this->expectException(\required_capability_exception::class);
        $write($notice);
    }

    /**
     * The same calls succeed once the capability is granted.
     *
     * The control for the test above. It grants local/awareness:manage to an ordinary user with
     * assign_capability() rather than using setAdminUser(), so what is being proved is that this
     * capability is what the gate reads — a site admin passes every has_capability() check there
     * is and would prove nothing about which one is enforced.
     *
     * @param callable $write The write to attempt.
     */
    #[DataProvider('write_entry_point_provider')]
    public function test_write_entry_points_accept_a_capability_holder(callable $write): void {
        $this->resetAfterTest();

        $notice = $this->seed_notice();
        set_config('allow_update', 1, 'local_awareness');
        set_config('allow_delete', 1, 'local_awareness');

        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability(
            'local/awareness:manage',
            CAP_ALLOW,
            $roleid,
            \context_system::instance()->id,
            true
        );
        role_assign($roleid, $user->id, \context_system::instance()->id);
        $this->setUser($user);

        $write($notice);

        // Reaching here without required_capability_exception is the assertion; state it so the
        // case is not reported as risky and so the intent is explicit to a reader.
        $this->assertTrue(has_capability('local/awareness:manage', \context_system::instance()));
    }
}
