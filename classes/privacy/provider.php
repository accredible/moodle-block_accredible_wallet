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
 * Privacy Subsystem implementation for block_accredible_wallet.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\provider as metadata_provider;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\core_userlist_provider;
use core_privacy\local\request\plugin\provider as plugin_provider;
use core_privacy\local\request\userlist;

/**
 * Privacy Subsystem implementation for block_accredible_wallet.
 *
 * The block stores no personal data in Moodle. Instance configuration holds only
 * display settings, and API failures are recorded as standard log events, which the
 * logstore plugins report themselves. The only personal data that leaves the site is
 * the user's email address, sent to Accredible to generate a wallet sign-in link.
 *
 * That external transfer is why this is not a null_provider: the metadata must
 * declare it. The request methods have nothing local to export or delete.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    core_userlist_provider,
    metadata_provider,
    plugin_provider {
    /**
     * Describe the personal data sent to Accredible.
     *
     * @param collection $collection The collection to add metadata to
     * @return collection The updated collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link('accredible', [
            'email' => 'privacy:metadata:accredible:email',
        ], 'privacy:metadata:accredible');

        return $collection;
    }

    /**
     * Get the contexts containing data for a user. The block stores none.
     *
     * @param int $userid The user to search
     * @return contextlist An empty contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    /**
     * Get the users with data in a context. The block stores none.
     *
     * @param userlist $userlist The userlist to populate
     */
    public static function get_users_in_context(userlist $userlist) {
    }

    /**
     * Export user data. The block stores none.
     *
     * @param approved_contextlist $contextlist The approved contexts to export
     */
    public static function export_user_data(approved_contextlist $contextlist) {
    }

    /**
     * Delete all user data in a context. The block stores none.
     *
     * @param \context $context The context to delete in
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
    }

    /**
     * Delete a user's data in the approved contexts. The block stores none.
     *
     * @param approved_contextlist $contextlist The approved contexts to delete in
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
    }

    /**
     * Delete data for several users in a context. The block stores none.
     *
     * @param approved_userlist $userlist The approved users to delete for
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
    }
}
