# Changelog

All notable changes to the Accredible Wallet block are listed here.

## 1.0.0 (2026-12-08)

First stable release, for Moodle Marketplace.

### Added

- Shows the user's Accredible credential wallet, either embedded in the block or as a button
  that opens it.
- Site settings for the Accredible API key, the API endpoint and the default display mode. The
  key and endpoint can be left blank, and each blank one is taken from the Accredible
  certificates & badges activity plugin (`mod_accredible`) every time the block loads, so a
  changed key or region there reaches the block straight away. If you set an endpoint but leave
  the API key blank, the `mod_accredible` key is sent to that endpoint.
- Settings for each block instance: a custom title, the iframe height (200–3000px), the button text,
  and an optional message for users who have no wallet.
- Separate handling for each outcome:
  - When the block isn't configured, only site administrators see a notice.
  - Users with no wallet see nothing, unless the instance turns on the message for them.
  - When the API fails, viewers see a generic "temporarily unavailable" message. A 404 without
    an Accredible error body, such as a wrong endpoint or a proxy's error page, counts as a
    failure rather than as a user with no wallet.
- API failures are logged as `\block_accredible_wallet\event\api_request_failed` events.
- A Privacy API provider, which declares that the user's email address is sent to Accredible.
- Capabilities `block/accredible_wallet:addinstance`, `:myaddinstance` and `:view`.

### Security

- The block only shows a wallet link from the API if it is a well-formed `https` URL.
- The API endpoint setting only accepts `https` URLs, so the API key is never sent in clear text.

### Requirements

- Moodle 4.5 (LTS) to 5.3, with PostgreSQL, MySQL or MariaDB.
