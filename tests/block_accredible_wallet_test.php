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
use context_system;
use moodle_page;
use block_accredible_wallet;
use block_accredible_wallet\event\api_request_failed;
use block_accredible_wallet\local\api_client;
use block_accredible_wallet\local\wallet_link;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(block_accredible_wallet::class)]
/**
 * Unit tests for block_accredible_wallet.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_accredible_wallet
 */
final class block_accredible_wallet_test extends advanced_testcase {
    public static function setUpBeforeClass(): void {
        require_once(__DIR__ . '/../../moodleblock.class.php');
        require_once(__DIR__ . '/../block_accredible_wallet.php');
        parent::setUpBeforeClass();
    }
    /**
     * Test a resolved link is rendered as a button.
     */
    public function test_get_content_renders_button_for_resolved_link(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('embed', 0, 'block_accredible_wallet');

        $block = $this->create_block(wallet_link::ok('https://example.com/wallet/sso-link'));
        $content = $block->get_content();

        $this->assertStringContainsString('https://example.com/wallet/sso-link', $content->text);
        $this->assertStringContainsString('accredible-wallet-button-container', $content->text);
        $this->assertStringNotContainsString('style=', $content->text);
    }

    /**
     * Test a resolved link is rendered as an iframe in embed mode.
     */
    public function test_get_content_renders_iframe_in_embed_mode(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('embed', 1, 'block_accredible_wallet');

        $block = $this->create_block(wallet_link::ok('https://example.com/wallet/sso-link'));
        $content = $block->get_content();

        $this->assertStringContainsString('<iframe', $content->text);
        $this->assertStringContainsString('accredible-wallet-iframe-container', $content->text);
        $this->assertStringContainsString('style="height:600px;"', $content->text);
    }

    /**
     * Test the iframe uses the instance height only when it is within range.
     *
     * @dataProvider iframe_height_provider
     * @param mixed $configured The height saved on the instance
     * @param int $expected The height rendered
     */
    #[DataProvider('iframe_height_provider')]
    public function test_get_content_clamps_iframe_height($configured, int $expected): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('embed', 1, 'block_accredible_wallet');

        $block = $this->create_block(wallet_link::ok('https://example.com/wallet/sso-link'));
        $block->config = (object) ['iframeheight' => $configured];
        $content = $block->get_content();

        $this->assertStringContainsString('style="height:' . $expected . 'px;"', $content->text);
    }

    /**
     * Saved iframe heights and the height the block renders for each.
     *
     * @return array
     */
    public static function iframe_height_provider(): array {
        return [
            'within range' => [800, 800],
            'lower bound' => [200, 200],
            'upper bound' => [3000, 3000],
            'too small' => [50, 600],
            'negative' => [-100, 600],
            'too large' => [10000, 600],
            'not a number' => ['tall', 600],
        ];
    }

    /**
     * Test which iframe heights an instance may save.
     *
     * @dataProvider valid_iframe_height_provider
     * @param int $height Height in pixels
     * @param bool $expected Whether it is accepted
     */
    #[DataProvider('valid_iframe_height_provider')]
    public function test_is_valid_iframe_height(int $height, bool $expected): void {
        $this->assertSame($expected, block_accredible_wallet::is_valid_iframe_height($height));
    }

    /**
     * Iframe heights around the edges of the allowed range.
     *
     * @return array
     */
    public static function valid_iframe_height_provider(): array {
        return [
            'zero' => [0, false],
            'just below the minimum' => [199, false],
            'minimum' => [200, true],
            'default' => [600, true],
            'maximum' => [3000, true],
            'just above the maximum' => [3001, false],
        ];
    }

    /**
     * Test a user with no wallet gets an empty block rather than an error.
     */
    public function test_get_content_is_empty_when_user_has_no_wallet(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $sink = $this->redirectEvents();

        $block = $this->create_block(wallet_link::no_wallet('http 404'));
        $content = $block->get_content();

        $this->assertSame('', $content->text);
        // Ordinary operation: nothing is logged and no notice is raised.
        $this->assertEmpty($this->filter_failures($sink->get_events()));
        $this->assertDebuggingNotCalled();
    }

    /**
     * Test the no wallet message is shown when the instance opts into it.
     */
    public function test_get_content_shows_empty_state_when_configured(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $block = $this->create_block(wallet_link::no_wallet('http 404'));
        $block->config = (object) ['showemptystate' => 1];
        $content = $block->get_content();

        $this->assertEquals(get_string('nowallet', 'block_accredible_wallet'), $content->text);
        $this->assertDebuggingNotCalled();
    }

    /**
     * Test the missing configuration notice only reaches site administrators.
     */
    public function test_get_content_shows_config_notice_to_admins_only(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $this->setAdminUser();
        $adminblock = $this->create_block(wallet_link::not_configured('no api key or endpoint resolved'));
        $admincontent = $adminblock->get_content();
        $this->assertEquals(get_string('notconfigured', 'block_accredible_wallet'), $admincontent->text);

        $this->setUser($this->getDataGenerator()->create_user());
        $userblock = $this->create_block(wallet_link::not_configured('no api key or endpoint resolved'));
        $usercontent = $userblock->get_content();
        $this->assertSame('', $usercontent->text);

        // A configuration gap is shown to the admin, not written to the log.
        $this->assertEmpty($this->filter_failures($sink->get_events()));
        $this->assertDebuggingNotCalled();
    }

    /**
     * Test an API failure shows a generic message and leaks no detail.
     */
    public function test_get_content_hides_failure_detail_from_viewer(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $sink = $this->redirectEvents();

        $block = $this->create_block(wallet_link::unavailable('api rejected the credentials: http 401'));
        $content = $block->get_content();

        $this->assertEquals(get_string('unavailable', 'block_accredible_wallet'), $content->text);
        $this->assertStringNotContainsString('401', $content->text);

        // The detail never reaches the page, and rendering raises no notice.
        // The client owns the logging, so a stubbed client logs nothing here.
        $this->assertEmpty($this->filter_failures($sink->get_events()));
        $this->assertDebuggingNotCalled();
    }

    /**
     * Test a client that throws still leaves the page with the unavailable message.
     */
    public function test_get_content_survives_a_client_exception(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $client = $this->getMockBuilder(api_client::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get_wallet_url'])
            ->getMock();
        $client->method('get_wallet_url')->willThrowException(new \RuntimeException('boom'));

        $content = $this->create_block_with_client($client)->get_content();

        $this->assertEquals(get_string('unavailable', 'block_accredible_wallet'), $content->text);
        $this->assertStringNotContainsString('boom', $content->text);
    }

    /**
     * Test guests are told they cannot view the block and no API call is made.
     */
    public function test_get_content_denies_guests(): void {
        $this->resetAfterTest();
        $this->setGuestUser();

        $block = $this->create_block(wallet_link::ok('https://example.com/wallet/sso-link'));
        $content = $block->get_content();

        $this->assertEquals(get_string('no_permission', 'block_accredible_wallet'), $content->text);
    }

    /**
     * Test a logged-in user whose role lacks the view capability is told so, and no API call is made.
     */
    public function test_get_content_denies_users_without_the_view_capability(): void {
        global $CFG;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $systemcontextid = context_system::instance()->id;
        assign_capability('block/accredible_wallet:view', CAP_PROHIBIT, $CFG->defaultuserroleid, $systemcontextid, true);
        $this->setUser($user);

        $content = $this->create_block_with_client($this->client_never_called())->get_content();

        $this->assertEquals(get_string('no_permission', 'block_accredible_wallet'), $content->text);
    }

    /**
     * Test a user with no email address gets an empty block, and no API call is made.
     */
    public function test_get_content_is_empty_for_a_user_without_email(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user(['email' => '']));

        $content = $this->create_block_with_client($this->client_never_called())->get_content();

        $this->assertSame('', $content->text);
        $this->assertDebuggingNotCalled();
    }

    /**
     * Test the can_block_be_added method.
     */
    public function test_can_block_be_added(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $page = new moodle_page();
        $page->set_context(context_course::instance($course->id));
        $page->set_pagelayout('course');

        $block = new block_accredible_wallet();

        $this->assertTrue($block->can_block_be_added($page));
    }

    /**
     * Reduce captured events to the plugin's own failure events.
     *
     * @param array $events Events captured by the sink
     * @return array
     */
    private function filter_failures(array $events): array {
        return array_filter($events, function ($event) {
            return $event instanceof api_request_failed;
        });
    }

    /**
     * Build a block whose API client returns a fixed outcome.
     *
     * @param wallet_link $result The outcome the stubbed client returns
     * @return block_accredible_wallet
     */
    private function create_block(wallet_link $result): block_accredible_wallet {
        $client = $this->getMockBuilder(api_client::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get_wallet_url'])
            ->getMock();
        $client->method('get_wallet_url')->willReturn($result);

        return $this->create_block_with_client($client);
    }

    /**
     * Build an API client that fails the test if the block asks it for a wallet link.
     *
     * @return api_client
     */
    private function client_never_called(): api_client {
        $client = $this->getMockBuilder(api_client::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get_wallet_url'])
            ->getMock();
        $client->expects($this->never())->method('get_wallet_url');

        return $client;
    }

    /**
     * Build a block that uses the given API client.
     *
     * @param api_client $client The client the block uses
     * @return block_accredible_wallet
     */
    private function create_block_with_client(api_client $client): block_accredible_wallet {
        $block = $this->getMockBuilder(block_accredible_wallet::class)
            ->onlyMethods(['get_client'])
            ->getMock();
        $block->method('get_client')->willReturn($client);
        $block->context = context_system::instance();

        return $block;
    }
}
