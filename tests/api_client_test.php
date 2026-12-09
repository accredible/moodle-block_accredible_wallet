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
 * API client unit tests.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet;

use advanced_testcase;
use block_accredible_wallet\event\api_request_failed;
use block_accredible_wallet\local\api_client;
use block_accredible_wallet\local\wallet_link;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Unit tests for api_client.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_accredible_wallet\local\api_client
 */
#[CoversClass(api_client::class)]
final class api_client_test extends advanced_testcase {
    /**
     * Test constructor with block configuration.
     */
    public function test_constructor_with_block_config(): void {
        $this->resetAfterTest();

        // Set block configuration.
        set_config('apikey', 'test_api_key_123', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1', 'block_accredible_wallet');

        $client = new api_client();

        // Use reflection to verify private properties.
        $reflection = new \ReflectionClass($client);
        $apibaseproperty = $reflection->getProperty('apibase');
        $apibaseproperty->setAccessible(true);
        $apikeyproperty = $reflection->getProperty('apikey');
        $apikeyproperty->setAccessible(true);

        $this->assertEquals('https://api.accredible.com/v1', $apibaseproperty->getValue($client));
        $this->assertEquals('test_api_key_123', $apikeyproperty->getValue($client));
    }

    /**
     * Test constructor with endpoint that has trailing slash.
     */
    public function test_constructor_removes_trailing_slash(): void {
        $this->resetAfterTest();

        set_config('apikey', 'test_api_key_123', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1/', 'block_accredible_wallet');

        $client = new api_client();

        $reflection = new \ReflectionClass($client);
        $apibaseproperty = $reflection->getProperty('apibase');
        $apibaseproperty->setAccessible(true);

        $this->assertEquals('https://api.accredible.com/v1', $apibaseproperty->getValue($client));
    }

    /**
     * Test constructor with mod_accredible fallback (non-EU).
     */
    public function test_constructor_with_mod_accredible_fallback_non_eu(): void {
        global $CFG;
        $this->resetAfterTest();

        // Clear block config.
        set_config('apikey', '', 'block_accredible_wallet');
        set_config('endpoint', '', 'block_accredible_wallet');

        // Set mod_accredible config.
        $CFG->accredible_api_key = 'mod_api_key_456';
        $CFG->is_eu = false;

        $client = new api_client();

        $reflection = new \ReflectionClass($client);
        $apibaseproperty = $reflection->getProperty('apibase');
        $apibaseproperty->setAccessible(true);
        $apikeyproperty = $reflection->getProperty('apikey');
        $apikeyproperty->setAccessible(true);

        $this->assertEquals('https://api.accredible.com/v1', $apibaseproperty->getValue($client));
        $this->assertEquals('mod_api_key_456', $apikeyproperty->getValue($client));
    }

    /**
     * Test constructor with mod_accredible fallback (EU).
     */
    public function test_constructor_with_mod_accredible_fallback_eu(): void {
        global $CFG;
        $this->resetAfterTest();

        // Clear block config.
        set_config('apikey', '', 'block_accredible_wallet');
        set_config('endpoint', '', 'block_accredible_wallet');

        // Set mod_accredible config.
        $CFG->accredible_api_key = 'mod_api_key_789';
        $CFG->is_eu = true;

        $client = new api_client();

        $reflection = new \ReflectionClass($client);
        $apibaseproperty = $reflection->getProperty('apibase');
        $apibaseproperty->setAccessible(true);
        $apikeyproperty = $reflection->getProperty('apikey');
        $apikeyproperty->setAccessible(true);

        $this->assertEquals('https://eu.api.accredible.com/v1', $apibaseproperty->getValue($client));
        $this->assertEquals('mod_api_key_789', $apikeyproperty->getValue($client));
    }

    /**
     * Test constructor with partial mod_accredible fallback (only API key).
     */
    public function test_constructor_with_partial_mod_accredible_fallback(): void {
        global $CFG;
        $this->resetAfterTest();

        // Set block endpoint but not API key.
        set_config('apikey', '', 'block_accredible_wallet');
        set_config('endpoint', 'https://custom.endpoint.com/v1', 'block_accredible_wallet');

        // Set mod_accredible API key.
        $CFG->accredible_api_key = 'mod_api_key_partial';
        $CFG->is_eu = false;

        $client = new api_client();

        $reflection = new \ReflectionClass($client);
        $apibaseproperty = $reflection->getProperty('apibase');
        $apibaseproperty->setAccessible(true);
        $apikeyproperty = $reflection->getProperty('apikey');
        $apikeyproperty->setAccessible(true);

        // Should use block endpoint but mod API key.
        $this->assertEquals('https://custom.endpoint.com/v1', $apibaseproperty->getValue($client));
        $this->assertEquals('mod_api_key_partial', $apikeyproperty->getValue($client));
    }

    /**
     * Test the client reports itself unconfigured instead of throwing.
     */
    public function test_not_configured_when_config_missing(): void {
        $this->resetAfterTest();

        // Clear all config.
        set_config('apikey', '', 'block_accredible_wallet');
        set_config('endpoint', '', 'block_accredible_wallet');

        global $CFG;
        // Set to empty/null instead of unsetting to avoid undefined property errors.
        $CFG->accredible_api_key = null;
        $CFG->is_eu = null;

        $client = new api_client();

        $this->assertFalse($client->is_configured());
        $this->assertEquals(
            wallet_link::STATE_NOT_CONFIGURED,
            $client->get_wallet_url('test@example.com')->get_state()
        );
    }

    /**
     * Test a blank block key follows mod_accredible's key when it changes.
     *
     * The key is resolved on every request rather than copied, so rotating it in
     * mod_accredible reaches the block without touching the block's settings.
     */
    public function test_blank_key_follows_changed_mod_accredible_key(): void {
        global $CFG;
        $this->resetAfterTest();

        set_config('apikey', '', 'block_accredible_wallet');
        set_config('endpoint', '', 'block_accredible_wallet');

        $CFG->accredible_api_key = 'old_mod_key';
        $this->assertEquals('old_mod_key', $this->resolved_api_key(new api_client()));

        $CFG->accredible_api_key = 'rotated_mod_key';
        $this->assertEquals('rotated_mod_key', $this->resolved_api_key(new api_client()));
    }

    /**
     * Test the inherited key and endpoint follow mod_accredible, and default without it.
     */
    public function test_inherited_settings(): void {
        global $CFG;
        $this->resetAfterTest();

        unset($CFG->accredible_api_key, $CFG->is_eu);
        $this->assertEquals('', api_client::inherited_api_key());
        $this->assertEquals('https://api.accredible.com/v1', api_client::inherited_endpoint());

        $CFG->accredible_api_key = 'mod_api_key_456';
        $CFG->is_eu = true;
        $this->assertEquals('mod_api_key_456', api_client::inherited_api_key());
        $this->assertEquals('https://eu.api.accredible.com/v1', api_client::inherited_endpoint());
    }

    /**
     * Test the endpoint setting only accepts blank or an https URL.
     *
     * @dataProvider endpoint_setting_provider
     * @param string $value The value an admin enters
     * @param bool $accepted Whether the setting saves it
     */
    #[DataProvider('endpoint_setting_provider')]
    public function test_endpoint_setting_only_accepts_https(string $value, bool $accepted): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $setting = new \admin_setting_configtext('block_accredible_wallet/endpoint', '', '', '', api_client::ENDPOINT_PATTERN);

        $this->assertSame($accepted, $setting->validate($value) === true);
    }

    /**
     * Endpoint values and whether the setting accepts each.
     *
     * @return array
     */
    public static function endpoint_setting_provider(): array {
        return [
            'blank' => ['', true],
            'https' => ['https://api.accredible.com/v1', true],
            'uppercase scheme' => ['HTTPS://api.accredible.com/v1', true],
            'plain http' => ['http://api.accredible.com/v1', false],
            'no scheme' => ['api.accredible.com/v1', false],
            'scheme only' => ['https://', false],
            'contains a space' => ['https://api.accredible.com/v1 extra', false],
            'trailing newline' => ["https://api.accredible.com/v1\n", false],
            'leading space' => [' https://api.accredible.com/v1', false],
        ];
    }

    /**
     * Test get_wallet_url with successful response.
     */
    public function test_get_wallet_url_success(): void {
        $this->resetAfterTest();

        $client = $this->create_configured_client();

        // Use curl's mock_response mechanism for testing.
        \curl::mock_response(json_encode([
            'link' => 'https://example.com/wallet/sso-link',
        ]));

        $result = $client->get_wallet_url('test@example.com', true);

        $this->assertTrue($result->is_ok());
        $this->assertEquals(wallet_link::STATE_OK, $result->get_state());
        $this->assertEquals('https://example.com/wallet/sso-link', $result->get_link());
    }

    /**
     * Test a link that is not a well-formed https URL is never rendered, and is logged.
     *
     * @dataProvider unsafe_link_provider
     * @param mixed $link The link the API returned
     */
    #[DataProvider('unsafe_link_provider')]
    public function test_unsafe_link_is_unavailable_and_is_logged($link): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $result = $this->classify(200, json_encode(['link' => $link]));

        $this->assertEquals(wallet_link::STATE_UNAVAILABLE, $result->get_state());
        $this->assertEquals('', $result->get_link());
        $this->assertCount(1, $sink->get_events());
        $this->assertInstanceOf(api_request_failed::class, $sink->get_events()[0]);
    }

    /**
     * Links the block must refuse to render.
     *
     * @return array
     */
    public static function unsafe_link_provider(): array {
        return [
            'plain http' => ['http://example.com/wallet/sso-link'],
            'javascript scheme' => ['javascript:alert(1)'],
            'data scheme' => ['data:text/html;base64,PHNjcmlwdD4='],
            'relative path' => ['/wallet/sso-link'],
            'protocol relative' => ['//example.com/wallet/sso-link'],
            'not a string' => [['https://example.com']],
            'number' => [123],
            'numeric string' => ['123'],
            'no host' => ['https:///x'],
            'scheme only' => ['https://'],
            'credentials in the url' => ['https://user:pw@example.com/'],
            'ftp scheme' => ['ftp://example.com/'],
            'leading space' => [' https://example.com/wallet/sso-link'],
            'trailing newline' => ["https://example.com/wallet/sso-link\n"],
        ];
    }

    /**
     * Test is_safe_link accepts https URLs, including query strings.
     */
    public function test_is_safe_link_accepts_https(): void {
        $this->assertTrue(api_client::is_safe_link('https://example.com/wallet/sso-link'));
        $this->assertTrue(api_client::is_safe_link('https://wallet.accredible.com/sso?token=abc&embed=true'));
    }

    /**
     * Test a response without a link is reported as no wallet, not as an error.
     */
    public function test_get_wallet_url_reports_no_wallet_when_link_absent(): void {
        $this->resetAfterTest();

        $client = $this->create_configured_client();

        \curl::mock_response(json_encode(['errors' => ['recipient not found']]));

        $result = $client->get_wallet_url('nowallet@example.com');

        $this->assertEquals(wallet_link::STATE_NO_WALLET, $result->get_state());
        $this->assertFalse($result->is_ok());
        $this->assertStringContainsString('recipient not found', $result->get_detail());
    }

    /**
     * Test a user with no email address never reaches the API.
     */
    public function test_get_wallet_url_reports_no_wallet_without_email(): void {
        $this->resetAfterTest();

        $client = $this->create_configured_client();

        $result = $client->get_wallet_url('');

        $this->assertEquals(wallet_link::STATE_NO_WALLET, $result->get_state());
    }

    /**
     * Test get_wallet_url reports invalid JSON as unavailable.
     */
    public function test_get_wallet_url_reports_unavailable_on_invalid_json(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $client = $this->create_configured_client();

        // Mock an invalid JSON response.
        \curl::mock_response('This is not valid JSON{');

        $result = $client->get_wallet_url('test@example.com');

        $this->assertEquals(wallet_link::STATE_UNAVAILABLE, $result->get_state());
        $this->assertEquals('invalid json response', $result->get_detail());

        // The request time is recorded so a slow or timed-out call can be told apart.
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertIsInt($events[0]->other['latencyms']);
        $this->assertGreaterThanOrEqual(0, $events[0]->other['latencyms']);
    }

    /**
     * Test get_wallet_url reports an empty response as unavailable.
     */
    public function test_get_wallet_url_reports_unavailable_on_empty_response(): void {
        $this->resetAfterTest();

        $client = $this->create_configured_client();

        // Mock an empty response.
        \curl::mock_response('null');

        $result = $client->get_wallet_url('test@example.com');

        $this->assertEquals(wallet_link::STATE_UNAVAILABLE, $result->get_state());
        $this->assertEquals('unexpected response format', $result->get_detail());
    }

    /**
     * Test a 404 is treated as no wallet, with the message the API supplied.
     *
     * This is the state that used to surface as a configuration error; a user
     * with no wallet is ordinary operation, so nothing is logged.
     */
    public function test_404_is_no_wallet_and_is_not_logged(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $body = json_encode(['success' => false, 'data' => 'Recipient not found']);
        $result = $this->classify(404, $body);

        $this->assertEquals(wallet_link::STATE_NO_WALLET, $result->get_state());
        $this->assertEquals('Recipient not found', $result->get_detail());
        $this->assertEmpty($sink->get_events());
    }

    /**
     * Test a server error is reported as unavailable and logged.
     */
    public function test_server_error_is_unavailable_and_is_logged(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $result = $this->classify(500, json_encode(['message' => 'Internal server error']));

        $this->assertEquals(wallet_link::STATE_UNAVAILABLE, $result->get_state());
        $this->assertEquals('Internal server error', $result->get_detail());

        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(api_request_failed::class, $events[0]);
        $this->assertStringContainsString('Internal server error', $events[0]->get_description());
        $this->assertStringContainsString('500', $events[0]->get_description());
    }

    /**
     * Test rejected credentials are reported as unavailable, not as a missing wallet.
     */
    public function test_rejected_credentials_are_unavailable(): void {
        $this->resetAfterTest();
        $this->redirectEvents();

        $result = $this->classify(401, json_encode(['success' => false, 'data' => 'Invalid token']));

        $this->assertEquals(wallet_link::STATE_UNAVAILABLE, $result->get_state());
        $this->assertEquals('Invalid token', $result->get_detail());
    }

    /**
     * Test a host blocked by curl security is logged as no HTTP response, not as bad JSON.
     *
     * Core's curl sets no errno for a blocked host: it returns "The URL is blocked."
     * as the body and leaves the status at 0.
     */
    public function test_blocked_host_is_unavailable_and_is_logged(): void {
        global $CFG;
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $CFG->curlsecurityblockedhosts = 'api.accredible.com';
        $result = $this->create_configured_client()->get_wallet_url('test@example.com');
        // Core's url_blocked event reports the block through debugging().
        $this->assertDebuggingCalled();

        $this->assertEquals(wallet_link::STATE_UNAVAILABLE, $result->get_state());
        $this->assertEquals('no HTTP response: The URL is blocked.', $result->get_detail());

        $failures = array_values(array_filter($sink->get_events(), function ($event) {
            return $event instanceof api_request_failed;
        }));
        $this->assertCount(1, $failures);
        $this->assertNull($failures[0]->other['http_status']);
    }

    /**
     * Test what get_wallet_url makes of each response curl can hand back.
     *
     * @dataProvider curl_outcome_provider
     * @param array $info What curl's get_info() returns
     * @param int $errno What curl's get_errno() returns
     * @param string $error curl's error text
     * @param string $body The response body
     * @param string $state Expected wallet_link state
     * @param string $detail Expected detail
     * @param bool $logged Whether a failure event is expected
     */
    #[DataProvider('curl_outcome_provider')]
    public function test_get_wallet_url_classifies_curl_outcomes(
        array $info,
        int $errno,
        string $error,
        string $body,
        string $state,
        string $detail,
        bool $logged
    ): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $result = $this->create_client_with_curl($info, $errno, $error, $body)->get_wallet_url('test@example.com');

        $this->assertEquals($state, $result->get_state());
        $this->assertEquals($detail, $result->get_detail());
        $this->assertCount($logged ? 1 : 0, $sink->get_events());
    }

    /**
     * Responses curl can hand back, and the outcome each one produces.
     *
     * @return array
     */
    public static function curl_outcome_provider(): array {
        $unavailable = wallet_link::STATE_UNAVAILABLE;
        $nowallet = wallet_link::STATE_NO_WALLET;

        return [
            'transport error' => [
                [], 28, 'Operation timed out', '', $unavailable, 'no HTTP response: Operation timed out', true,
            ],
            'zero status without errno' => [
                [], 0, '', 'The URL is blocked.', $unavailable, 'no HTTP response: blocked by curl security', true,
            ],
            'server error' => [
                ['http_code' => 503], 0, '', '{"message":"Service unavailable"}', $unavailable, 'Service unavailable', true,
            ],
            '404 with an api error body' => [
                ['http_code' => 404], 0, '', '{"success":false,"data":"Recipient not found"}', $nowallet,
                'Recipient not found', false,
            ],
            '404 page that is not json' => [
                ['http_code' => 404], 0, '', '<html>Not Found</html>', $unavailable, 'HTTP 404', true,
            ],
            '404 with json in no known error shape' => [
                ['http_code' => 404], 0, '', '{"path":"/sso/generate_link"}', $unavailable, 'HTTP 404', true,
            ],
            'json list instead of an object' => [
                ['http_code' => 200], 0, '', '["https://example.com/wallet"]', $unavailable,
                'unexpected response format', true,
            ],
            'json string instead of an object' => [
                ['http_code' => 200], 0, '', '"https://example.com/wallet"', $unavailable,
                'unexpected response format', true,
            ],
        ];
    }

    /**
     * Test a long error message is capped before it is logged.
     */
    public function test_failure_detail_is_capped(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        $result = $this->classify(500, json_encode(['message' => str_repeat('x', 1000)]));

        $this->assertEquals(api_client::DETAIL_MAX_LENGTH, \core_text::strlen($result->get_detail()));
        $this->assertEquals(api_client::DETAIL_MAX_LENGTH, \core_text::strlen($sink->get_events()[0]->other['error']));
    }

    /**
     * Test the error shapes the API is known to return.
     *
     * @dataProvider error_shape_provider
     * @param string $body Raw response body
     * @param string $expected Expected message
     */
    #[DataProvider('error_shape_provider')]
    public function test_normalize_error_shapes(string $body, string $expected): void {
        $this->assertEquals($expected, api_client::normalize_error(json_decode($body), 400));
    }

    /**
     * Response bodies the Accredible API is known to return, and their messages.
     *
     * @return array
     */
    public static function error_shape_provider(): array {
        return [
            'success flag with data' => ['{"success":false,"data":"Recipient not found"}', 'Recipient not found'],
            'single error string' => ['{"error":"invalid recipient"}', 'invalid recipient'],
            'errors as string' => ['{"errors":"forbidden"}', 'forbidden'],
            'errors keyed by field' => ['{"errors":{"email":["is invalid","is required"]}}', 'email: is invalid, is required'],
            'errors as list' => ['{"errors":["recipient not found"]}', 'recipient not found'],
            'message field' => ['{"message":"bad request"}', 'bad request'],
            'message as object' => ['{"message":{"code":1}}', '{"code":1}'],
            'data as list' => ['{"success":false,"data":["a","b"]}', '["a","b"]'],
            'errors list with object' => ['{"errors":[{"code":1}]}', '{"code":1}'],
            'errors keyed by field with object' => ['{"errors":{"email":{"code":1}}}', 'email: {"code":1}'],
            'errors keyed by field with nested list' => ['{"errors":{"email":[["a"]]}}', 'email: ["a"]'],
        ];
    }

    /**
     * Classify a response without going through curl.
     *
     * @param int $httpcode HTTP status code
     * @param string $body Raw response body
     * @return wallet_link
     */
    private function classify(int $httpcode, string $body): wallet_link {
        $method = new \ReflectionMethod(api_client::class, 'classify_response');
        $method->setAccessible(true);

        $url = 'https://api.accredible.com/v1/sso/generate_link';

        return $method->invoke($this->create_configured_client(), $httpcode, $body, $url);
    }

    /**
     * Read the API key a client resolved.
     *
     * @param api_client $client The client
     * @return string
     */
    private function resolved_api_key(api_client $client): string {
        $property = new \ReflectionProperty(api_client::class, 'apikey');
        $property->setAccessible(true);

        return $property->getValue($client);
    }

    /**
     * Build a configured client whose curl returns a fixed outcome.
     *
     * @param array $info What curl's get_info() returns
     * @param int $errno What curl's get_errno() returns
     * @param string $error curl's error text
     * @param string $body The response body
     * @return api_client
     */
    private function create_client_with_curl(array $info, int $errno, string $error, string $body): api_client {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $curl = $this->getMockBuilder(\curl::class)
            ->onlyMethods(['post', 'get_info', 'get_errno'])
            ->getMock();
        $curl->method('post')->willReturn($body);
        $curl->method('get_info')->willReturn($info);
        $curl->method('get_errno')->willReturn($errno);
        $curl->error = $error;

        set_config('apikey', 'test_api_key', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1', 'block_accredible_wallet');

        $client = $this->getMockBuilder(api_client::class)
            ->onlyMethods(['create_curl'])
            ->getMock();
        $client->method('create_curl')->willReturn($curl);

        return $client;
    }

    /**
     * Build a client with usable credentials.
     *
     * @return api_client
     */
    private function create_configured_client(): api_client {
        set_config('apikey', 'test_api_key', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1', 'block_accredible_wallet');

        return new api_client();
    }
}
