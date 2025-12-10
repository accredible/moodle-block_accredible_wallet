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

namespace block_accredible_wallet\local;

defined('MOODLE_INTERNAL') || die();

use advanced_testcase;
use block_accredible_wallet\local\api_client;

/**
 * Unit tests for api_client.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_client_test extends advanced_testcase {

    /**
     * Set up before class.
     */
    public static function setUpBeforeClass(): void {
        require_once(__DIR__ . '/../classes/local/api_client.php');
        parent::setUpBeforeClass();
    }

    /**
     * Test constructor with block configuration.
     *
     * @covers ::__construct
     */
    public function test_constructor_with_block_config() {
        $this->resetAfterTest();

        // Set block configuration.
        set_config('apikey', 'test_api_key_123', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1', 'block_accredible_wallet');

        $client = new api_client();
        
        // Use reflection to verify private properties.
        $reflection = new \ReflectionClass($client);
        $api_base_property = $reflection->getProperty('api_base');
        $api_base_property->setAccessible(true);
        $api_key_property = $reflection->getProperty('api_key');
        $api_key_property->setAccessible(true);

        $this->assertEquals('https://api.accredible.com/v1', $api_base_property->getValue($client));
        $this->assertEquals('test_api_key_123', $api_key_property->getValue($client));
    }

    /**
     * Test constructor with endpoint that has trailing slash.
     *
     * @covers ::__construct
     */
    public function test_constructor_removes_trailing_slash() {
        $this->resetAfterTest();

        set_config('apikey', 'test_api_key_123', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1/', 'block_accredible_wallet');

        $client = new api_client();
        
        $reflection = new \ReflectionClass($client);
        $api_base_property = $reflection->getProperty('api_base');
        $api_base_property->setAccessible(true);

        $this->assertEquals('https://api.accredible.com/v1', $api_base_property->getValue($client));
    }

    /**
     * Test constructor with mod_accredible fallback (non-EU).
     *
     * @covers ::__construct
     */
    public function test_constructor_with_mod_accredible_fallback_non_eu() {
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
        $api_base_property = $reflection->getProperty('api_base');
        $api_base_property->setAccessible(true);
        $api_key_property = $reflection->getProperty('api_key');
        $api_key_property->setAccessible(true);

        $this->assertEquals('https://api.accredible.com/v1', $api_base_property->getValue($client));
        $this->assertEquals('mod_api_key_456', $api_key_property->getValue($client));
    }

    /**
     * Test constructor with mod_accredible fallback (EU).
     *
     * @covers ::__construct
     */
    public function test_constructor_with_mod_accredible_fallback_eu() {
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
        $api_base_property = $reflection->getProperty('api_base');
        $api_base_property->setAccessible(true);
        $api_key_property = $reflection->getProperty('api_key');
        $api_key_property->setAccessible(true);

        $this->assertEquals('https://eu.api.accredible.com/v1', $api_base_property->getValue($client));
        $this->assertEquals('mod_api_key_789', $api_key_property->getValue($client));
    }

    /**
     * Test constructor with partial mod_accredible fallback (only API key).
     *
     * @covers ::__construct
     */
    public function test_constructor_with_partial_mod_accredible_fallback() {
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
        $api_base_property = $reflection->getProperty('api_base');
        $api_base_property->setAccessible(true);
        $api_key_property = $reflection->getProperty('api_key');
        $api_key_property->setAccessible(true);

        // Should use block endpoint but mod API key.
        $this->assertEquals('https://custom.endpoint.com/v1', $api_base_property->getValue($client));
        $this->assertEquals('mod_api_key_partial', $api_key_property->getValue($client));
    }

    /**
     * Test constructor throws exception when config is missing.
     *
     * @covers ::__construct
     */
    public function test_constructor_throws_exception_when_config_missing() {
        $this->resetAfterTest();

        // Clear all config.
        set_config('apikey', '', 'block_accredible_wallet');
        set_config('endpoint', '', 'block_accredible_wallet');

        global $CFG;
        // Set to empty/null instead of unsetting to avoid undefined property errors.
        $CFG->accredible_api_key = null;
        $CFG->is_eu = null;

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('Accredible Wallet API key or endpoint missing');
        
        new api_client();
    }

    /**
     * Test get_wallet_url with successful response.
     *
     * @covers ::get_wallet_url
     */
    public function test_get_wallet_url_success() {
        $this->resetAfterTest();

        set_config('apikey', 'test_api_key', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1', 'block_accredible_wallet');

        $client = new api_client();

        // Use curl's mock_response mechanism for testing.
        $expected_response = json_encode([
            'link' => 'https://example.com/wallet/sso-link'
        ]);

        \curl::mock_response($expected_response);

        $result = $client->get_wallet_url('test@example.com', true);

        $this->assertIsObject($result);
        $this->assertObjectHasProperty('link', $result);
        $this->assertEquals('https://example.com/wallet/sso-link', $result->link);
    }

    /**
     * Test get_wallet_url throws exception on invalid JSON.
     *
     * @covers ::get_wallet_url
     */
    public function test_get_wallet_url_throws_exception_on_invalid_json() {
        $this->resetAfterTest();

        set_config('apikey', 'test_api_key', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1', 'block_accredible_wallet');

        $client = new api_client();

        // Mock an invalid JSON response.
        \curl::mock_response('This is not valid JSON{');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('Invalid JSON response');
        
        $client->get_wallet_url('test@example.com');
    }

    /**
     * Test get_wallet_url with empty response.
     *
     * @covers ::get_wallet_url
     */
    public function test_get_wallet_url_throws_exception_on_empty_response() {
        $this->resetAfterTest();

        set_config('apikey', 'test_api_key', 'block_accredible_wallet');
        set_config('endpoint', 'https://api.accredible.com/v1', 'block_accredible_wallet');

        $client = new api_client();

        // Mock an empty response.
        \curl::mock_response('null');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('Invalid response format');
        
        $client->get_wallet_url('test@example.com');
    }
}
