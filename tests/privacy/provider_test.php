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

/**
 * Privacy provider unit tests.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet\privacy;

use context_system;
use context_user;
use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\types\external_location;
use core_privacy\local\request\userlist;
use core_privacy\tests\provider_testcase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(provider::class)]
/**
 * Unit tests for the privacy provider.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_accredible_wallet\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * The provider implements every interface core requires of it.
     *
     * Core's own compliance check across all providers does not run under moodle-plugin-ci.
     */
    public function test_component_is_compliant(): void {
        $manager = new \core_privacy\manager();

        $this->assertTrue($manager->component_is_compliant('block_accredible_wallet'));
    }

    /**
     * The metadata declares the email address sent to Accredible, and nothing else.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('block_accredible_wallet'));
        $items = $collection->get_collection();

        $this->assertCount(1, $items);

        $location = reset($items);
        $this->assertInstanceOf(external_location::class, $location);
        $this->assertEquals('accredible', $location->get_name());
        $this->assertEquals('privacy:metadata:accredible', $location->get_summary());
        $this->assertEquals(
            ['email' => 'privacy:metadata:accredible:email'],
            $location->get_privacy_fields()
        );
    }

    /**
     * No context ever holds data for a user, because the block stores none.
     */
    public function test_get_contexts_for_userid_is_empty(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $contextlist = provider::get_contexts_for_userid($user->id);

        $this->assertCount(0, $contextlist);
    }

    /**
     * No users are reported in any context, because the block stores no data.
     */
    public function test_get_users_in_context_is_empty(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        foreach ([context_system::instance(), context_user::instance($user->id)] as $context) {
            $userlist = new userlist($context, 'block_accredible_wallet');
            provider::get_users_in_context($userlist);
            $this->assertCount(0, $userlist);
        }
    }
}
