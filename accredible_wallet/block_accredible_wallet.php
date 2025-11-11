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
 * Accredible Wallet block.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/blocks/accredible_wallet/classes/local/api_client.php');

/**
 * Accredible Wallet block class.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_accredible_wallet extends block_base {

    /**
     * Initialize the block.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_accredible_wallet');
    }

    /**
     * Specialization method called after the instance is loaded.
     * This is where we can set instance-specific properties like custom title.
     */
    public function specialization() {
        // Load instance config if it exists.
        if (isset($this->config) && is_object($this->config)) {
            // Use custom title if set, otherwise keep default.
            if (!empty($this->config->title)) {
                $this->title = format_string($this->config->title);
            }
        }
    }

    /**
     * Get the block content.
     *
     * @return stdClass
     */
    public function get_content() {
        global $USER;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        // Check capability.
        if (!has_capability('block/accredible_wallet:view', $this->context)) {
            $this->content->text = get_string('no_permission', 'block_accredible_wallet');
            debugging('Accredible Wallet: No permission to view block', DEBUG_NORMAL);
            return $this->content;
        }

        // Check if user is logged in and has an email.
        if (!isloggedin() || isguestuser() || empty($USER->email)) {
            $this->content->text = get_string('no_permission', 'block_accredible_wallet');
            debugging('Accredible Wallet: User not logged in or has no email', DEBUG_NORMAL);
            return $this->content;
        }

        // Get API configuration.
        $api_key = get_config('block_accredible_wallet', 'apikey');
        $api_base = get_config('block_accredible_wallet', 'endpoint');
        $embed = get_config('block_accredible_wallet', 'embed');

        // Fallback to mod_accredible settings if block settings are empty.
        if (empty($api_key) || empty($api_base)) {
            $modconfig = get_config('mod_accredible');
            if (empty($api_key) && !empty($modconfig->apikey)) {
                $api_key = $modconfig->apikey;
            }
            if (empty($api_base) && !empty($modconfig->endpoint)) {
                $api_base = $modconfig->endpoint;
            }
        }

        // Check if we have required configuration.
        if (empty($api_key) || empty($api_base)) {
            $this->content->text = get_string('missingconfig', 'block_accredible_wallet');
            debugging('Accredible Wallet: Missing configuration', DEBUG_NORMAL);
            return $this->content;
        }

        // Get wallet URL from API.
        try {
            $client = new \block_accredible_wallet\local\api_client($api_base, $api_key);
            $response = $client->get_wallet_url($USER->email, $embed);

            if (empty($response) || empty($response->link)) {
                $this->content->text = get_string('missingconfig', 'block_accredible_wallet');
                debugging('Accredible Wallet: Missing response: ' . json_encode($response), DEBUG_NORMAL);
                return $this->content;
            }

            // Get instance-specific settings.
            $iframeheight = 600; // Default height.
            if (!empty($this->config->iframeheight) && is_numeric($this->config->iframeheight)) {
                $iframeheight = (int)$this->config->iframeheight;
            }

            $buttontext = get_string('view_accredible_wallet', 'block_accredible_wallet');
            if (!empty($this->config->buttontext)) {
                $buttontext = $this->config->buttontext;
            }

            // Display content based on embed mode.
            if ($embed) {
                // Display as embedded iframe.
                $iframe = html_writer::tag('iframe', '', [
                    'src' => $response->link,
                    'style' => 'width:100%;height:' . $iframeheight . 'px;border:none;border-radius:8px;',
                    'title' => get_string('pluginname', 'block_accredible_wallet'),
                ]);
                $this->content->text = html_writer::div($iframe, 'accredible-wallet-iframe-container');
            } else {
                // Display as button.
                $button = html_writer::link(
                    $response->link,
                    $buttontext,
                    [
                        'class' => 'btn btn-primary',
                        'target' => '_blank',
                        'rel' => 'noopener noreferrer',
                    ]
                );
                $this->content->text = html_writer::div($button, 'accredible-wallet-button-container', ['style' => 'text-align:center;']);
            }
        } catch (Exception $e) {
            $this->content->text = get_string('missingconfig', 'block_accredible_wallet');
            debugging('Accredible Wallet: API error' . $e->getMessage(), DEBUG_NORMAL);
        }

        return $this->content;
    }

    /**
     * Allow multiple instances.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * Allow configuration.
     *
     * @return bool
     */
    public function has_config() {
        return true;
    }
}

