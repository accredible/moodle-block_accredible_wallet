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

namespace block_accredible_wallet\event;

/**
 * The api_request_failed event class.
 *
 * Fired when the wallet SSO link request to Accredible fails: a transport error
 * (including a timeout), a non-2xx status other than 404, or a body that is not a
 * usable response.
 *
 * The "other" data carries the endpoint, the HTTP status (null when no response
 * arrived), the error detail and the request time in milliseconds. The Logs report
 * shows only the description, never "other", so each of these is written into it.
 *
 * A user who simply has no wallet is ordinary operation, not a failure, and does
 * not fire this event. Neither does missing configuration: that is reported to
 * site administrators in the block itself.
 *
 * This is also why the block never reports these states with debugging(): that
 * raises E_USER_NOTICE, which a site running developer debugging with debugdisplay
 * renders through Whoops as a full-page error.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_request_failed extends \core\event\base {
    /**
     * Init function to assign variables.
     */
    protected function init() {
        $this->data['crud'] = 'r'; // ... read.
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Get the event name.
     * @return string
     */
    public static function get_name() {
        return get_string('eventapirequestfailed', 'block_accredible_wallet');
    }

    /**
     * Get the event description.
     * @return string
     */
    public function get_description() {
        $endpoint = $this->other['endpoint'] ?? '';
        $status = $this->other['http_status'] ?? null;
        $latencyms = $this->other['latencyms'] ?? null;
        $error = $this->other['error'] ?? '';
        $statustext = $status ? "HTTP status: {$status}" : 'no HTTP response';
        // A transport error that took about REQUEST_TIMEOUT seconds was a timeout.
        $latencytext = $latencyms !== null ? ", after {$latencyms}ms" : '';
        return "An Accredible API request to '{$endpoint}' failed " .
            "({$statustext}{$latencytext}) for user with id '{$this->relateduserid}'. {$error}";
    }
}
