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
 * api_request_failed event unit tests.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet\event;

use advanced_testcase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Unit tests for the api_request_failed event.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_accredible_wallet\event\api_request_failed
 */
#[CoversClass(api_request_failed::class)]
final class api_request_failed_test extends advanced_testcase {
    /**
     * Test the event is a read at the "other" level with no object table.
     */
    public function test_event_data(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $this->create_event(500, 812, 'Internal server error')->trigger();

        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(api_request_failed::class, $events[0]);
        $data = $events[0]->get_data();
        $this->assertEquals('r', $data['crud']);
        $this->assertEquals(\core\event\base::LEVEL_OTHER, $data['edulevel']);
        $this->assertNull($data['objecttable']);
        $this->assertEquals(
            get_string('eventapirequestfailed', 'block_accredible_wallet'),
            api_request_failed::get_name()
        );
    }

    /**
     * Test the description spells out the endpoint, status, timing and error.
     */
    public function test_description_with_status_and_latency(): void {
        $this->resetAfterTest();

        $description = $this->create_event(500, 812, 'Internal server error')->get_description();

        $this->assertStringContainsString("'https://api.accredible.com/v1/sso/generate_link'", $description);
        $this->assertStringContainsString('HTTP status: 500', $description);
        $this->assertStringContainsString('after 812ms', $description);
        $this->assertStringContainsString('Internal server error', $description);
    }

    /**
     * Test a request that got no response says so instead of printing an empty status.
     */
    public function test_description_without_status(): void {
        $this->resetAfterTest();

        $description = $this->create_event(null, 10003, 'transport error: Operation timed out')
            ->get_description();

        $this->assertStringContainsString('no HTTP response', $description);
        $this->assertStringNotContainsString('HTTP status', $description);
        $this->assertStringContainsString('after 10003ms', $description);
    }

    /**
     * Test the timing clause is left out when no timing was recorded.
     */
    public function test_description_without_latency(): void {
        $this->resetAfterTest();

        $description = $this->create_event(502, null, 'HTTP 502')->get_description();

        $this->assertStringContainsString('HTTP status: 502', $description);
        $this->assertStringNotContainsString('ms)', $description);
    }

    /**
     * Build an event for the wallet SSO endpoint.
     *
     * @param int|null $status HTTP status, null when no response arrived
     * @param int|null $latencyms Request time in milliseconds
     * @param string $error What went wrong
     * @return api_request_failed
     */
    private function create_event(?int $status, ?int $latencyms, string $error): api_request_failed {
        return api_request_failed::create([
            'context' => \context_system::instance(),
            'relateduserid' => 2,
            'other' => [
                'endpoint' => 'https://api.accredible.com/v1/sso/generate_link',
                'http_status' => $status,
                'error' => $error,
                'latencyms' => $latencyms,
            ],
        ]);
    }
}
