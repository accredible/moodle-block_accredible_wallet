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
 * Language strings for the accredible_wallet block.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accredible_wallet:addinstance'] = 'Add a new Accredible Wallet block';
$string['accredible_wallet:myaddinstance'] = 'Add a new Accredible Wallet block to the Dashboard';
$string['accredible_wallet:view'] = 'View Accredible Wallet block';
$string['apikey'] = 'API key';
$string['apikey_desc'] = 'The API key from your Accredible account, used to generate wallet links. Leave blank to use the key configured in the Accredible certificates & badges activity plugin (mod_accredible), if installed.';
$string['apikey_inherited'] = 'While this is blank, the block uses the API key from mod_accredible, ending in {$a}.';
$string['apikey_inherited_none'] = 'mod_accredible has no API key configured, so the block needs one here.';
$string['custombuttontext'] = 'Custom button text';
$string['custombuttontext_help'] = 'Leave blank to use the default button text. Enter custom text to override it for this block instance. Only applies when embed mode is disabled.';
$string['customiframeheight'] = 'Custom iframe height';
$string['customiframeheight_help'] = 'Set a custom height (in pixels) for the embedded iframe. Default is 600px, and the height must be between 200px and 3000px. Only applies when embed mode is enabled.';
$string['customtitle'] = 'Custom block title';
$string['customtitle_help'] = 'Leave blank to use the default block title. Enter a custom title to override it for this block instance.';
$string['embed'] = 'Embed mode';
$string['embed_desc'] = 'If enabled, the wallet will be displayed in an embedded iframe. If disabled, a "View Accredible Wallet" button is shown instead. The embedded wallet needs a wide area such as the Dashboard\'s main content. In narrow areas like a course\'s block drawer the wallet is cut off, so the button works better there.';
$string['endpoint'] = 'API endpoint';
$string['endpoint_desc'] = 'The base URL of the Accredible API. Leave blank to use the region (US or EU) configured in the Accredible certificates & badges activity plugin (mod_accredible), or the US endpoint if it is not installed.';
$string['endpoint_inherited'] = 'While this is blank, the block uses {$a}.';
$string['eventapirequestfailed'] = 'Accredible API request failed';
$string['iframeheightinvalid'] = 'Iframe height must be a whole number of pixels between {$a->min} and {$a->max}.';
$string['no_permission'] = 'You do not have permission to view this content.';
$string['notconfigured'] = 'Accredible Wallet is not configured. Set an API key in the block settings, or install and configure the Accredible certificates & badges activity plugin (mod_accredible). This message is only shown to site administrators.';
$string['nowallet'] = 'You do not have any credentials in your Accredible wallet yet.';
$string['pluginname'] = 'Accredible Wallet';
$string['privacy:metadata:accredible'] = 'To show a user their wallet, the block sends their email address to the Accredible API, which returns a single sign-on link to that user\'s Accredible wallet. This happens each time the user views the block.';
$string['privacy:metadata:accredible:email'] = 'The user\'s email address, used to find their credentials in Accredible.';
$string['showemptystate'] = 'Show a message when the user has no wallet';
$string['showemptystate_help'] = 'By default the block is hidden for users who have no Accredible wallet. Enable this to show a short message instead.';
$string['unavailable'] = 'The Accredible Wallet is temporarily unavailable. Please try again later.';
$string['view_accredible_wallet'] = 'View Accredible Wallet';
