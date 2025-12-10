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
 * API client for wallet SSO links.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet\local;

/**
 * API client class for wallet SSO.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_client {

    /** @var string API base URL */
    private $apibase;

    /** @var string API key */
    private $apikey;

    /**
     * Constructor.
     * Reads API configuration from Moodle config.
     */
    public function __construct() {
        global $CFG;

        // Get API configuration from block settings.
        $apikey = get_config('block_accredible_wallet', 'apikey');
        $apibase = get_config('block_accredible_wallet', 'endpoint');

        // Fallback to mod_accredible settings if block settings are empty.
        if (empty($apikey) || empty($apibase)) {
            $modconfig = get_config('mod_accredible');

            if (!empty($modconfig)) {
                $modconfig->accredibleapikey = isset($CFG->accredible_api_key) ? $CFG->accredible_api_key : '';
                $modconfig->iseu = isset($CFG->is_eu) ? $CFG->is_eu : false;
            }

            if (empty($apikey) && !empty($modconfig->accredibleapikey)) {
                $apikey = $modconfig->accredibleapikey;
            }
            if (empty($apibase)) {
                $apibase = isset($modconfig->iseu) && $modconfig->iseu
                    ? 'https://eu.api.accredible.com/v1'
                    : 'https://api.accredible.com/v1';
            }
        }

        // Validate that we have required configuration.
        if (empty($apikey) || empty($apibase)) {
            throw new \moodle_exception('missingconfig', 'block_accredible_wallet');
        }

        $this->apibase = rtrim($apibase, '/');
        $this->apikey = $apikey;
    }

    /**
     * Get wallet SSO URL for a user.
     *
     * @param string $email User email address
     * @param bool $embed Whether to embed the wallet
     * @return stdClass Response object with 'url' property
     * @throws moodle_exception
     */
    public function get_wallet_url($email, $embed = true) {
        $url = "{$this->apibase}/sso/generate_link";

        $payload = json_encode([
            'recipient_email' => $email,
            'wallet_view' => true,
            'embed' => $embed,
        ]);

        $curl = new \curl();
        $curl->setHeader([
            "Authorization: Token {$this->apikey}",
            "Content-Type: application/json",
            "Accredible-Integration: Moodle",
        ]);

        $response = $curl->post($url, $payload);

        if ($curl->get_errno() !== 0) {
            throw new \moodle_exception('error', 'block_accredible_wallet', '', $curl->error);
        }

        $decoded = json_decode($response);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \moodle_exception('error', 'block_accredible_wallet', '', 'Invalid JSON response');
        }

        if (empty($decoded) || !is_object($decoded)) {
            throw new \moodle_exception('error', 'block_accredible_wallet', '', 'Invalid response format');
        }

        return $decoded;
    }
}

