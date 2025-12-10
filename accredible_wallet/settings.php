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
 * Admin settings for the accredible_wallet block.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    global $CFG;
    
    // Get mod_accredible config to use as defaults if available.
    $modconfig = get_config('mod_accredible');

    if (!empty($modconfig)) {
        $modconfig->accredible_api_key = isset($CFG->accredible_api_key) ? $CFG->accredible_api_key : '';
        $modconfig->is_eu = isset($CFG->is_eu) ? $CFG->is_eu : false;
    }
    
    // Determine default API key from mod_accredible if available.
    $default_apikey = isset($CFG->accredible_api_key) ? $CFG->accredible_api_key : '';
    
    // Set default endpoint, use EU endpoint if mod_accredible is_eu is truthy.
    $default_endpoint = isset($CFG->is_eu) && $CFG->is_eu
        ? 'https://eu.api.accredible.com/v1'
        : 'https://api.accredible.com/v1';

    $settings->add(new admin_setting_configtext(
        'block_accredible_wallet/apikey',
        get_string('apikey', 'block_accredible_wallet'),
        get_string('apikey_desc', 'block_accredible_wallet'),
        $default_apikey,
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'block_accredible_wallet/endpoint',
        get_string('endpoint', 'block_accredible_wallet'),
        get_string('endpoint_desc', 'block_accredible_wallet'),
        $default_endpoint,
        PARAM_URL
    ));

    $settings->add(new admin_setting_configcheckbox(
        'block_accredible_wallet/embed',
        get_string('embed', 'block_accredible_wallet'),
        get_string('embed_desc', 'block_accredible_wallet'),
        1
    ));
}

