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
 * Outcome of a wallet link resolution.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet\local;

/**
 * Immutable result of asking the API for a user's wallet link.
 *
 * The four states are deliberately distinct: "this user has no wallet" is a normal
 * outcome and must not be reported to the viewer as a broken configuration.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wallet_link {
    /** @var string A link was returned for this user. */
    const STATE_OK = 'ok';

    /** @var string The API has no wallet for this user. Not an error. */
    const STATE_NO_WALLET = 'nowallet';

    /** @var string The API could not be reached or rejected the request. Operator problem. */
    const STATE_UNAVAILABLE = 'unavailable';

    /** @var string No API key or endpoint is available. Operator problem. */
    const STATE_NOT_CONFIGURED = 'notconfigured';

    /** @var string One of the STATE_* constants. */
    protected $state;

    /** @var string The wallet link, only meaningful when the state is STATE_OK. */
    protected $link;

    /** @var string Diagnostic detail for the log. Never shown to the viewer. */
    protected $detail;

    /**
     * Constructor.
     *
     * @param string $state One of the STATE_* constants
     * @param string $link The wallet link
     * @param string $detail Diagnostic detail for the log
     */
    protected function __construct($state, $link = '', $detail = '') {
        $this->state = $state;
        $this->link = $link;
        $this->detail = $detail;
    }

    /**
     * A link was resolved for this user.
     *
     * @param string $link The wallet link
     * @return wallet_link
     */
    public static function ok($link) {
        return new self(self::STATE_OK, $link);
    }

    /**
     * The user has no wallet.
     *
     * @param string $detail Diagnostic detail for the log
     * @return wallet_link
     */
    public static function no_wallet($detail = '') {
        return new self(self::STATE_NO_WALLET, '', $detail);
    }

    /**
     * The API could not be reached or rejected the request.
     *
     * @param string $detail Diagnostic detail for the log
     * @return wallet_link
     */
    public static function unavailable($detail = '') {
        return new self(self::STATE_UNAVAILABLE, '', $detail);
    }

    /**
     * The plugin has no usable API credentials.
     *
     * @param string $detail Diagnostic detail for the log
     * @return wallet_link
     */
    public static function not_configured($detail = '') {
        return new self(self::STATE_NOT_CONFIGURED, '', $detail);
    }

    /**
     * Get the state.
     *
     * @return string One of the STATE_* constants
     */
    public function get_state() {
        return $this->state;
    }

    /**
     * Get the resolved wallet link.
     *
     * @return string Empty unless the state is STATE_OK
     */
    public function get_link() {
        return $this->link;
    }

    /**
     * Get the diagnostic detail.
     *
     * @return string
     */
    public function get_detail() {
        return $this->detail;
    }

    /**
     * Whether a link was resolved.
     *
     * @return bool
     */
    public function is_ok() {
        return $this->state === self::STATE_OK && !empty($this->link);
    }
}
