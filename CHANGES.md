# Changelog

All notable changes to the Accredible Wallet block are listed here.

## 1.0.0 (2026-10-05)

First stable release, for the Moodle Plugins directory.

### Added

- Shows the user's Accredible credential wallet, either embedded in the block or as a button
  that opens it.
- Site settings for the Accredible API key, the API endpoint and the default display mode. When
  they are left blank, the API key and region come from the Accredible certificates & badges
  activity plugin (`mod_accredible`), if it is installed.
- Settings for each block instance: a custom title, the iframe height (200–3000px), the button text,
  and an optional message for users who have no wallet.
- Separate handling for each outcome:
  - When the block isn't configured, only site administrators see a notice.
  - Users with no wallet see nothing, unless the instance turns on the message for them.
  - When the API fails, viewers see a generic "temporarily unavailable" message.
- API failures are logged as `\block_accredible_wallet\event\api_request_failed` events.
- A Privacy API provider, which declares that the user's email address is sent to Accredible.
- Capabilities `block/accredible_wallet:addinstance`, `:myaddinstance` and `:view`.

### Security

- The block only shows a wallet link from the API if it is a well-formed `https` URL.

### Requirements

- Moodle 4.5 (LTS) to 5.3, with PostgreSQL, MySQL or MariaDB.
