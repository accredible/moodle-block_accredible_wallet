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

use block_accredible_wallet\local\api_client;
use block_accredible_wallet\local\wallet_link;

/**
 * Accredible Wallet block class.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_accredible_wallet extends block_base {
    /** @var int Iframe height in pixels when the instance does not set one. */
    const IFRAME_HEIGHT_DEFAULT = 600;

    /** @var int Smallest iframe height in pixels an instance may set. */
    const IFRAME_HEIGHT_MIN = 200;

    /** @var int Largest iframe height in pixels an instance may set. */
    const IFRAME_HEIGHT_MAX = 3000;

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
            return $this->content;
        }

        // Guests normally stop at the capability check above, because the guest role
        // has the view capability prevented. These checks are a safety net for sites
        // that grant it anyway, and for accounts we cannot identify to the API: the
        // block shows nothing for them, since that is not an error state.
        if (!isloggedin() || isguestuser() || empty($USER->email)) {
            return $this->content;
        }

        // Get embed setting.
        $embed = (bool)get_config('block_accredible_wallet', 'embed');

        $result = $this->resolve_wallet_link($USER->email, $embed);
        $this->content->text = $this->render_result($result, $embed);

        return $this->content;
    }

    /**
     * Render the block text for the outcome of a wallet link request.
     *
     * @param wallet_link $result The outcome
     * @param bool $embed Whether the wallet is rendered embedded
     * @return string HTML, or an empty string when the block shows nothing
     */
    protected function render_result(wallet_link $result, $embed) {
        switch ($result->get_state()) {
            case wallet_link::STATE_OK:
                return $embed
                    ? $this->render_iframe($result->get_link())
                    : $this->render_button($result->get_link());

            case wallet_link::STATE_NOT_CONFIGURED:
                // Only the people who can fix it need to see this, and they see it
                // in the block itself, so nothing is logged.
                if (has_capability('moodle/site:config', context_system::instance())) {
                    return get_string('notconfigured', 'block_accredible_wallet');
                }
                return '';

            case wallet_link::STATE_NO_WALLET:
                // Expected for anyone without credentials - admins and teachers included.
                // Render nothing unless the instance opted into an empty state message,
                // and do not log: this is ordinary operation, not a fault.
                if (!empty($this->config->showemptystate)) {
                    return get_string('nowallet', 'block_accredible_wallet');
                }
                return '';

            case wallet_link::STATE_UNAVAILABLE:
            default:
                // The client has already logged the detail via api_request_failed.
                return get_string('unavailable', 'block_accredible_wallet');
        }
    }

    /**
     * Ask the API for this user's wallet link.
     *
     * @param string $email User email address
     * @param bool $embed Whether the wallet is rendered embedded
     * @return wallet_link
     */
    protected function resolve_wallet_link($email, $embed) {
        try {
            $client = $this->get_client();
            return $client->get_wallet_url($email, $embed);
        } catch (Throwable $e) {
            // Nothing in the client is expected to throw, but a block must never
            // take the page down with it.
            return wallet_link::unavailable('unexpected exception: ' . $e->getMessage());
        }
    }

    /**
     * Build the API client.
     *
     * Overridable so tests can substitute a stub.
     *
     * @return api_client
     */
    protected function get_client() {
        return new api_client();
    }

    /**
     * Render the wallet as an embedded iframe.
     *
     * @param string $link The wallet link
     * @return string HTML
     */
    protected function render_iframe($link) {
        // The edit form enforces the range, but instances saved before it did may hold
        // any value, so anything outside it falls back to the default.
        $iframeheight = self::IFRAME_HEIGHT_DEFAULT;
        if (!empty($this->config->iframeheight) && is_numeric($this->config->iframeheight)) {
            $configured = (int)$this->config->iframeheight;
            if (self::is_valid_iframe_height($configured)) {
                $iframeheight = $configured;
            }
        }

        // Only the height varies per instance; the rest of the styling is in styles.css.
        $iframe = html_writer::tag('iframe', '', [
            'src' => $link,
            'style' => 'height:' . $iframeheight . 'px;',
            'title' => get_string('pluginname', 'block_accredible_wallet'),
        ]);

        return html_writer::div($iframe, 'accredible-wallet-iframe-container');
    }

    /**
     * Whether an iframe height is within the range an instance may set.
     *
     * @param int $height Height in pixels
     * @return bool
     */
    public static function is_valid_iframe_height(int $height): bool {
        return $height >= self::IFRAME_HEIGHT_MIN && $height <= self::IFRAME_HEIGHT_MAX;
    }

    /**
     * Render the wallet as a button.
     *
     * @param string $link The wallet link
     * @return string HTML
     */
    protected function render_button($link) {
        $buttontext = get_string('view_accredible_wallet', 'block_accredible_wallet');
        if (!empty($this->config->buttontext)) {
            $buttontext = format_string($this->config->buttontext);
        }

        $button = html_writer::link(
            $link,
            $buttontext,
            [
                'class' => 'btn btn-primary',
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
            ]
        );

        return html_writer::div($button, 'accredible-wallet-button-container');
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
