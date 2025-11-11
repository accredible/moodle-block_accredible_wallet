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
    $settings->add(new admin_setting_configtext(
        'block_accredible_wallet/apikey',
        get_string('apikey', 'block_accredible_wallet'),
        get_string('apikey_desc', 'block_accredible_wallet'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'block_accredible_wallet/endpoint',
        get_string('endpoint', 'block_accredible_wallet'),
        get_string('endpoint_desc', 'block_accredible_wallet'),
        'https://api.example.com',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configcheckbox(
        'block_accredible_wallet/embed',
        get_string('embed', 'block_accredible_wallet'),
        get_string('embed_desc', 'block_accredible_wallet'),
        1
    ));
}

