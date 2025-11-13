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

defined('MOODLE_INTERNAL') || die();

/**
 * API client class for wallet SSO.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_client {

    /** @var string API base URL */
    private $api_base;

    /** @var string API key */
    private $api_key;

    /**
     * Constructor.
     * Reads API configuration from Moodle config.
     */
    public function __construct() {
        global $CFG;

        // Get API configuration from block settings.
        $api_key = get_config('block_accredible_wallet', 'apikey');
        $api_base = get_config('block_accredible_wallet', 'endpoint');
        
        // Fallback to mod_accredible settings if block settings are empty.
        if (empty($api_key) || empty($api_base)) {
            $modconfig = get_config('mod_accredible');

            if (!empty($modconfig)) {
                $modconfig->accredible_api_key = $CFG->accredible_api_key;
                $modconfig->is_eu = $CFG->is_eu;
            }

            if (empty($api_key) && !empty($modconfig->accredible_api_key)) {
                $api_key = $modconfig->accredible_api_key;
            }
            if (empty($api_base)) {
                // Determine endpoint based on is_eu setting from mod_accredible.
                if (!empty($modconfig->is_eu)) {
                    $api_base = 'https://eu.api.accredible.com/v1';
                } else {
                    $api_base = 'https://api.accredible.com/v1';
                }
            }
        }
        
        // Validate that we have required configuration.
        if (empty($api_key) || empty($api_base)) {
            throw new \moodle_exception('missingconfig', 'block_accredible_wallet');
        }
        
        $this->api_base = rtrim($api_base, '/');
        $this->api_key = $api_key;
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
        $url = "{$this->api_base}/sso/generate_link";

        $payload = json_encode([
            'recipient_email' => $email,
            'wallet_view' => true,
            'embed' => $embed
        ]);

        $curl = new \curl();
        $curl->setHeader([
            "Authorization: Token {$this->api_key}",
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

