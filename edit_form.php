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
 * Block instance configuration form.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/blocks/edit_form.php');

/**
 * Block instance configuration form class.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_accredible_wallet_edit_form extends block_edit_form {
    /**
     * Define the form.
     *
     * @param MoodleQuickForm $mform
     */
    protected function specific_definition($mform) {
        // Section header.
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        // Custom title.
        $mform->addElement('text', 'config_title', get_string('customtitle', 'block_accredible_wallet'));
        $mform->setType('config_title', PARAM_TEXT);
        $mform->addHelpButton('config_title', 'customtitle', 'block_accredible_wallet');
        $mform->setDefault('config_title', '');

        // Custom iframe height.
        $mform->addElement('text', 'config_iframeheight', get_string('customiframeheight', 'block_accredible_wallet'));
        $mform->setType('config_iframeheight', PARAM_INT);
        $mform->addHelpButton('config_iframeheight', 'customiframeheight', 'block_accredible_wallet');
        $mform->setDefault('config_iframeheight', 600);
        $mform->addRule(
            'config_iframeheight',
            get_string('iframeheightinvalid', 'block_accredible_wallet'),
            'numeric',
            null,
            'client',
        );

        // Custom button text.
        $mform->addElement('text', 'config_buttontext', get_string('custombuttontext', 'block_accredible_wallet'));
        $mform->setType('config_buttontext', PARAM_TEXT);
        $mform->addHelpButton('config_buttontext', 'custombuttontext', 'block_accredible_wallet');
        $mform->setDefault('config_buttontext', '');

        // Whether to tell users with no wallet, instead of hiding the block.
        $mform->addElement('advcheckbox', 'config_showemptystate', get_string('showemptystate', 'block_accredible_wallet'));
        $mform->setType('config_showemptystate', PARAM_BOOL);
        $mform->addHelpButton('config_showemptystate', 'showemptystate', 'block_accredible_wallet');
        $mform->setDefault('config_showemptystate', 0);
    }
}
