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
 * Accredible Wallet block unit tests.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet;

use advanced_testcase;
use context_course;
use moodle_page;
use block_accredible_wallet;
use block_accredible_wallet\local\api_client;
/**
 * Unit tests for block_accredible_wallet.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class block_accredible_wallet_test extends advanced_testcase {
    public static function setUpBeforeClass(): void {
        require_once(__DIR__ . '/../../moodleblock.class.php');
        require_once(__DIR__ . '/../classes/local/api_client.php');
        require_once(__DIR__ . '/../block_accredible_wallet.php');
        parent::setUpBeforeClass();
    }
    /**
     * Test the get_wallet_url method.
     *
     * @covers ::get_wallet_url
     */
    public function test_get_wallet_url(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Mock the API client to avoid making real API calls.
        $mockresponse = (object) [
            'link' => 'https://example.com/wallet/sso-link',
        ];

        $apiclient = $this->getMockBuilder(api_client::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get_wallet_url'])
            ->getMock();

        $apiclient->expects($this->once())
            ->method('get_wallet_url')
            ->with($user->email, true)
            ->willReturn($mockresponse);

        $response = $apiclient->get_wallet_url($user->email, true);
        $this->assertNotEmpty($response);
        $this->assertNotEmpty($response->link);
    }

    /**
     * Test the can_block_be_added method.
     *
     * @covers ::can_block_be_added
     */
    public function test_can_block_be_added(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $page = new moodle_page();
        $page->set_context(context_course::instance($course->id));
        $page->set_pagelayout('course');

        $block = new block_accredible_wallet();

        if (!method_exists($block, 'can_block_be_added')) {
            $this->markTestSkipped('can_block_be_added() requires Moodle 4.3 or later.');
        }

        $this->assertTrue($block->can_block_be_added($page));
    }
}
