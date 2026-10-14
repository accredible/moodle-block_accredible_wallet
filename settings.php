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

use block_accredible_wallet\local\api_client;

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // Both defaults are blank on purpose. A blank setting is resolved from mod_accredible on
    // every request, so changing its key or region also changes what the block uses. A default
    // copied from it would be saved at install and then silently go stale.

    // Each description is one short sentence. Secondary detail, such as what a blank
    // setting currently resolves to, goes on a smaller muted line below it. Both are
    // paragraphs, so the pair keeps the same bottom margin as a plain description.
    $describe = function (string $text, string $hint = ''): string {
        if ($hint === '') {
            return $text;
        }
        return html_writer::tag('p', $text, ['class' => 'mb-1']) .
            html_writer::tag('p', $hint, ['class' => 'text-muted small']);
    };

    $apikeyhint = '';
    if (empty(get_config('block_accredible_wallet', 'apikey'))) {
        $inheritedkey = api_client::inherited_api_key();
        $apikeyhint = $inheritedkey === ''
            ? get_string('apikey_inherited_none', 'block_accredible_wallet')
            : get_string('apikey_inherited', 'block_accredible_wallet', s(substr($inheritedkey, -4)));
    }

    // A secret, so it is masked like a password, with a toggle to reveal it.
    $settings->add(new admin_setting_configpasswordunmask(
        'block_accredible_wallet/apikey',
        get_string('apikey', 'block_accredible_wallet'),
        $describe(get_string('apikey_desc', 'block_accredible_wallet'), $apikeyhint),
        ''
    ));

    $endpointhint = '';
    if (empty(get_config('block_accredible_wallet', 'endpoint'))) {
        $endpointhint = get_string('endpoint_inherited', 'block_accredible_wallet', s(api_client::inherited_endpoint()));
    }

    $settings->add(new admin_setting_configtext(
        'block_accredible_wallet/endpoint',
        get_string('endpoint', 'block_accredible_wallet'),
        $describe(get_string('endpoint_desc', 'block_accredible_wallet'), $endpointhint),
        '',
        api_client::ENDPOINT_PATTERN
    ));

    $settings->add(new admin_setting_configcheckbox(
        'block_accredible_wallet/embed',
        get_string('embed', 'block_accredible_wallet'),
        $describe(get_string('embed_desc', 'block_accredible_wallet'), get_string('embed_hint', 'block_accredible_wallet')),
        1
    ));
}
